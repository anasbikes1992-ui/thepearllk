<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class StaysListing extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'category_id',
        'location_id',
        'title',
        'slug',
        'description',
        'property_type',
        'bedrooms',
        'bathrooms',
        'beds',
        'max_guests',
        'price_per_night',
        'vat_rate',
        'tourism_tax_rate',
        'service_charge_percentage',
        'location',
        'airport_transfer_available',
        'airport_transfer_price',
        'blocked_dates',
        'check_in_from',
        'check_in_to',
        'check_out_before',
        'house_rules',
        'cancellation_policy',
        'is_instant_book',
        'minimum_nights',
        'photos',
        'cover_photo_url',
        'status',
        'is_active',
    ];

    protected $casts = [
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'beds' => 'integer',
        'max_guests' => 'integer',
        'price_per_night' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'tourism_tax_rate' => 'decimal:2',
        'service_charge_percentage' => 'decimal:2',
        'airport_transfer_available' => 'boolean',
        'airport_transfer_price' => 'decimal:2',
        'blocked_dates' => 'array',
        'photos' => 'array',
        'is_instant_book' => 'boolean',
        'minimum_nights' => 'integer',
        'is_active' => 'boolean',
        'rating_average' => 'decimal:2',
        'reviews_count' => 'integer',
        'views_count' => 'integer',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'stays_amenities');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(StaysBooking::class);
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function favorites(): MorphMany
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('status', 'active');
    }

    public function scopePropertyType($query, string $type)
    {
        return $query->where('property_type', $type);
    }

    public function scopeNearby($query, float $lat, float $lng, float $radiusKm)
    {
        return $query->whereRaw(
            "ST_DWithin(location, ST_GeogFromText('POINT(? ?)'), ?)",
            [$lng, $lat, $radiusKm * 1000]
        );
    }

    public function scopeWithinBudget($query, float $minPrice = null, float $maxPrice = null)
    {
        if ($minPrice) {
            $query->where('price_per_night', '>=', $minPrice);
        }
        if ($maxPrice) {
            $query->where('price_per_night', '<=', $maxPrice);
        }
        return $query;
    }

    // Accessors
    public function getTotalPriceWithTaxesAttribute(): float
    {
        $base = $this->price_per_night;
        $vat = $base * ($this->vat_rate / 100);
        $tax = $base * ($this->tourism_tax_rate / 100);
        return round($base + $vat + $tax, 2);
    }

    // PostGIS helpers
    public function setLocationAttribute($value)
    {
        if (is_array($value) && isset($value['lat'], $value['lng'])) {
            $this->attributes['location'] = DB::raw("ST_GeogFromText('POINT({$value['lng']} {$value['lat']})')");
        }
    }

    public function getLocationAttribute($value)
    {
        if ($value) {
            $coords = DB::selectOne("SELECT ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng FROM stays_listings WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    // Business methods
    public function isAvailable(\DateTime $checkIn, \DateTime $checkOut): bool
    {
        // Check blocked dates
        $blockedDates = $this->blocked_dates ?? [];
        $period = new \DatePeriod($checkIn, new \DateInterval('P1D'), $checkOut);
        
        foreach ($period as $date) {
            if (in_array($date->format('Y-m-d'), $blockedDates)) {
                return false;
            }
        }

        // Check existing bookings
        return !$this->bookings()
            ->where('status', '!=', 'cancelled')
            ->where(function($query) use ($checkIn, $checkOut) {
                $query->whereBetween('check_in', [$checkIn, $checkOut])
                    ->orWhereBetween('check_out', [$checkIn, $checkOut])
                    ->orWhere(function($q) use ($checkIn, $checkOut) {
                        $q->where('check_in', '<=', $checkIn)
                          ->where('check_out', '>=', $checkOut);
                    });
            })
            ->exists();
    }

    public function calculatePrice(int $nights, bool $includeAirportTransfer = false): array
    {
        $basePrice = $this->price_per_night * $nights;
        $vat = $basePrice * ($this->vat_rate / 100);
        $tourismTax = $basePrice * ($this->tourism_tax_rate / 100);
        $serviceCharge = $this->service_charge_percentage 
            ? $basePrice * ($this->service_charge_percentage / 100) 
            : 0;
        $airportTransfer = $includeAirportTransfer && $this->airport_transfer_available 
            ? $this->airport_transfer_price 
            : 0;
        
        $total = $basePrice + $vat + $tourismTax + $serviceCharge + $airportTransfer;

        return [
            'base_price' => round($basePrice, 2),
            'vat_amount' => round($vat, 2),
            'tourism_tax' => round($tourismTax, 2),
            'service_charge' => round($serviceCharge, 2),
            'airport_transfer' => round($airportTransfer, 2),
            'total_price' => round($total, 2),
        ];
    }
}
