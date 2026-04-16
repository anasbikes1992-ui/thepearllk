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

class ExperienceListing extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'experience_provider_id',
        'category_id',
        'title',
        'slug',
        'description',
        'experience_type',
        'duration_hours',
        'duration_days',
        'meeting_point_address',
        'meeting_point_location',
        'route_highlights',
        'price_per_person',
        'min_participants',
        'max_participants',
        'includes',
        'excludes',
        'requirements',
        'photos',
        'cover_photo_url',
        'available_days',
        'start_time',
        'blocked_dates',
        'languages',
        'status',
        'is_active',
    ];

    protected $casts = [
        'duration_hours' => 'integer',
        'duration_days' => 'integer',
        'route_highlights' => 'array',
        'price_per_person' => 'decimal:2',
        'min_participants' => 'integer',
        'max_participants' => 'integer',
        'includes' => 'array',
        'excludes' => 'array',
        'requirements' => 'array',
        'photos' => 'array',
        'available_days' => 'array',
        'blocked_dates' => 'array',
        'languages' => 'array',
        'is_active' => 'boolean',
        'rating_average' => 'decimal:2',
        'reviews_count' => 'integer',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ExperienceProvider::class, 'experience_provider_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ExperienceBooking::class);
    }

    public function availability(): HasMany
    {
        return $this->hasMany(ExperienceAvailability::class);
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

    public function scopeExperienceType($query, string $type)
    {
        return $query->where('experience_type', $type);
    }

    public function scopeAvailable($query, string $date)
    {
        $dayName = date('l', strtotime($date));
        
        return $query->whereJsonContains('available_days', $dayName)
            ->whereJsonDoesntContain('blocked_dates', $date);
    }

    // PostGIS helpers
    public function setMeetingPointLocationAttribute($value)
    {
        if (is_array($value) && isset($value['lat'], $value['lng'])) {
            $this->attributes['meeting_point_location'] = DB::raw("ST_GeogFromText('POINT({$value['lng']} {$value['lat']})')");
        }
    }

    public function getMeetingPointLocationAttribute($value)
    {
        if ($value) {
            $coords = DB::selectOne("SELECT ST_Y(meeting_point_location::geometry) as lat, ST_X(meeting_point_location::geometry) as lng FROM experience_listings WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    // Business methods
    public function isAvailable(string $date, int $participants): bool
    {
        // Check if date is blocked
        if (in_array($date, $this->blocked_dates ?? [])) {
            return false;
        }

        // Check day of week
        $dayName = date('l', strtotime($date));
        if (!in_array($dayName, $this->available_days ?? [])) {
            return false;
        }

        // Check availability slot
        $availability = $this->availability()
            ->where('date', $date)
            ->where('is_available', true)
            ->first();

        if (!$availability) {
            return false;
        }

        return $availability->available_spots >= $participants;
    }

    public function calculatePrice(int $participants): array
    {
        $basePrice = $this->price_per_person * $participants;
        $platformFee = $basePrice * 0.15; // 15% commission
        $providerEarnings = $basePrice - $platformFee;

        return [
            'participants' => $participants,
            'price_per_person' => (float) $this->price_per_person,
            'base_price' => round($basePrice, 2),
            'platform_fee' => round($platformFee, 2),
            'provider_earnings' => round($providerEarnings, 2),
            'total_price' => round($basePrice, 2),
        ];
    }
}
