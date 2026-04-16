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

class PropertyListing extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'seller_id',
        'category_id',
        'location_id',
        'title',
        'slug',
        'description',
        'property_type',
        'listing_type',
        'location',
        'address',
        'bedrooms',
        'bathrooms',
        'land_size',
        'land_size_unit',
        'built_area',
        'built_area_unit',
        'price',
        'commission_rate',
        'cashback_rate',
        'deed_photo_url',
        'clear_title',
        'encumbrance_certificate_verified',
        'photos',
        'cover_photo_url',
        'features',
        'status',
        'is_active',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'land_size' => 'decimal:2',
        'built_area' => 'decimal:2',
        'price' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'cashback_rate' => 'decimal:2',
        'clear_title' => 'boolean',
        'encumbrance_certificate_verified' => 'boolean',
        'photos' => 'array',
        'features' => 'array',
        'is_active' => 'boolean',
        'verified_at' => 'datetime',
        'rating_average' => 'decimal:2',
        'reviews_count' => 'integer',
        'views_count' => 'integer',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PropertyDocument::class);
    }

    public function brokerAuthorizations(): HasMany
    {
        return $this->hasMany(BrokerAuthorization::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(PropertySale::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(PropertyInquiry::class);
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

    public function scopeVerified($query)
    {
        return $query->whereNotNull('verified_at');
    }

    public function scopePropertyType($query, string $type)
    {
        return $query->where('property_type', $type);
    }

    public function scopeListingType($query, string $type)
    {
        return $query->where('listing_type', $type);
    }

    public function scopeWithinBudget($query, float $minPrice = null, float $maxPrice = null)
    {
        if ($minPrice) {
            $query->where('price', '>=', $minPrice);
        }
        if ($maxPrice) {
            $query->where('price', '<=', $maxPrice);
        }
        return $query;
    }

    public function scopeNearby($query, float $lat, float $lng, float $radiusKm)
    {
        return $query->whereRaw(
            "ST_DWithin(location, ST_GeogFromText('POINT(? ?)'), ?)",
            [$lng, $lat, $radiusKm * 1000]
        );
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
            $coords = DB::selectOne("SELECT ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng FROM property_listings WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    // Business methods
    public function verify(User $verifier): void
    {
        $this->update([
            'status' => 'verified',
            'verified_at' => now(),
            'verified_by' => $verifier->id,
        ]);
    }

    public function calculateCommission(float $salePrice = null): array
    {
        $price = $salePrice ?? $this->price;
        $commissionAmount = $price * ($this->commission_rate / 100);
        $sellerEarnings = $price - $commissionAmount;

        return [
            'sale_price' => round($price, 2),
            'commission_rate' => $this->commission_rate,
            'commission_amount' => round($commissionAmount, 2),
            'seller_earnings' => round($sellerEarnings, 2),
        ];
    }

    public function calculateCashback(float $salePrice = null): float
    {
        $price = $salePrice ?? $this->price;
        return round($price * ($this->cashback_rate / 100), 2);
    }

    public function hasValidBrokerAuthorization(User $broker): bool
    {
        return $this->brokerAuthorizations()
            ->where('broker_id', $broker->id)
            ->where('status', 'authorized')
            ->where('expires_at', '>=', now())
            ->exists();
    }
}
