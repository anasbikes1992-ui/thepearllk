<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class VehicleListing extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'category_id',
        'make',
        'model',
        'year',
        'license_plate',
        'vehicle_type',
        'fuel_type',
        'transmission',
        'seats',
        'features',
        'price_per_day',
        'price_per_week',
        'price_per_month',
        'price_with_driver_per_day',
        'refundable_deposit',
        'mileage_limit_km_per_day',
        'additional_km_charge',
        'insurance_included',
        'monthly_listing_fee',
        'subscription_status',
        'subscription_paid_until',
        'pickup_location',
        'delivery_available',
        'delivery_fee_per_km',
        'photos',
        'cover_photo_url',
        'status',
        'is_active',
    ];

    protected $casts = [
        'year' => 'integer',
        'seats' => 'integer',
        'features' => 'array',
        'price_per_day' => 'decimal:2',
        'price_per_week' => 'decimal:2',
        'price_per_month' => 'decimal:2',
        'price_with_driver_per_day' => 'decimal:2',
        'refundable_deposit' => 'decimal:2',
        'mileage_limit_km_per_day' => 'integer',
        'additional_km_charge' => 'decimal:2',
        'insurance_included' => 'boolean',
        'monthly_listing_fee' => 'decimal:2',
        'subscription_paid_until' => 'date',
        'delivery_available' => 'boolean',
        'delivery_fee_per_km' => 'decimal:2',
        'photos' => 'array',
        'is_active' => 'boolean',
        'rating_average' => 'decimal:2',
        'reviews_count' => 'integer',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class);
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

    public function scopeSubscriptionActive($query)
    {
        return $query->where('subscription_status', 'active')
            ->where('subscription_paid_until', '>=', now()->toDateString());
    }

    public function scopeVehicleType($query, string $type)
    {
        return $query->where('vehicle_type', $type);
    }

    public function scopeNearby($query, float $lat, float $lng, float $radiusKm)
    {
        return $query->whereRaw(
            "ST_DWithin(pickup_location, ST_GeogFromText('POINT(? ?)'), ?)",
            [$lng, $lat, $radiusKm * 1000]
        );
    }

    public function scopeWithinBudget($query, string $period, float $minPrice = null, float $maxPrice = null)
    {
        $column = match($period) {
            'day' => 'price_per_day',
            'week' => 'price_per_week',
            'month' => 'price_per_month',
            default => 'price_per_day',
        };

        if ($minPrice) {
            $query->where($column, '>=', $minPrice);
        }
        if ($maxPrice) {
            $query->where($column, '<=', $maxPrice);
        }
        return $query;
    }

    // PostGIS helpers
    public function setPickupLocationAttribute($value)
    {
        if (is_array($value) && isset($value['lat'], $value['lng'])) {
            $this->attributes['pickup_location'] = DB::raw("ST_GeogFromText('POINT({$value['lng']} {$value['lat']})')");
        }
    }

    public function getPickupLocationAttribute($value)
    {
        if ($value) {
            $coords = DB::selectOne("SELECT ST_Y(pickup_location::geometry) as lat, ST_X(pickup_location::geometry) as lng FROM vehicle_listings WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    // Business methods
    public function isAvailable(\DateTime $pickupDate, \DateTime $returnDate): bool
    {
        return !$this->bookings()
            ->where('status', '!=', 'cancelled')
            ->where(function($query) use ($pickupDate, $returnDate) {
                $query->whereBetween('pickup_datetime', [$pickupDate, $returnDate])
                    ->orWhereBetween('return_datetime', [$pickupDate, $returnDate])
                    ->orWhere(function($q) use ($pickupDate, $returnDate) {
                        $q->where('pickup_datetime', '<=', $pickupDate)
                          ->where('return_datetime', '>=', $returnDate);
                    });
            })
            ->exists();
    }

    public function calculatePrice(int $days, bool $withDriver = false, float $deliveryDistance = 0): array
    {
        // Calculate rental period price (daily/weekly/monthly optimization)
        $weeks = floor($days / 7);
        $remainingDays = $days % 7;
        
        $basePrice = 0;
        if ($weeks > 0 && $this->price_per_week) {
            $basePrice += $weeks * $this->price_per_week;
        } else {
            $basePrice += $days * $this->price_per_day;
        }
        
        if ($remainingDays > 0) {
            $basePrice += $remainingDays * $this->price_per_day;
        }

        $driverFee = $withDriver ? ($days * $this->price_with_driver_per_day) : 0;
        $deliveryFee = $deliveryDistance > 0 && $this->delivery_available 
            ? ($deliveryDistance * $this->delivery_fee_per_km) 
            : 0;
        
        $total = $basePrice + $driverFee + $deliveryFee + $this->refundable_deposit;

        return [
            'base_price' => round($basePrice, 2),
            'driver_fee' => round($driverFee, 2),
            'delivery_fee' => round($deliveryFee, 2),
            'refundable_deposit' => round($this->refundable_deposit, 2),
            'total_price' => round($total, 2),
            'rental_days' => $days,
        ];
    }

    public function needsSubscriptionRenewal(): bool
    {
        return $this->subscription_status !== 'active' 
            || !$this->subscription_paid_until 
            || $this->subscription_paid_until < now()->toDateString();
    }
}
