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

class SmeListing extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'location_id',
        'business_name',
        'slug',
        'description',
        'location',
        'address',
        'phone',
        'email',
        'website',
        'logo_url',
        'cover_photo_url',
        'photos',
        'business_hours',
        'is_premium',
        'premium_paid_until',
        'status',
        'is_active',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'photos' => 'array',
        'business_hours' => 'array',
        'is_premium' => 'boolean',
        'premium_paid_until' => 'date',
        'is_active' => 'boolean',
        'verified_at' => 'datetime',
        'rating_average' => 'decimal:2',
        'reviews_count' => 'integer',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SmeCategory::class, 'category_id');
    }

    public function locationCity(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(SmeProduct::class);
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(SmeOperatingHour::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(SmeInquiry::class);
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

    public function scopePremium($query)
    {
        return $query->where('is_premium', true)
            ->where('premium_paid_until', '>=', now()->toDateString());
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('verified_at');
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
            $coords = DB::selectOne("SELECT ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng FROM sme_listings WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    // Business methods
    public function needsPremiumRenewal(): bool
    {
        return $this->is_premium && (!$this->premium_paid_until || $this->premium_paid_until < now()->toDateString());
    }

    public function verify(User $verifier): void
    {
        $this->update([
            'status' => 'active',
            'verified_at' => now(),
            'verified_by' => $verifier->id,
        ]);
    }
}
