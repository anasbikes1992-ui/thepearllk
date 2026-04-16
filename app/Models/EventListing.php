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

class EventListing extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'organizer_id',
        'category_id',
        'location_id',
        'title',
        'slug',
        'description',
        'event_type',
        'starts_at',
        'ends_at',
        'venue_name',
        'venue_address',
        'venue_location',
        'venue_capacity',
        'venue_sections',
        'total_capacity',
        'commission_rate',
        'photos',
        'cover_photo_url',
        'status',
        'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'venue_capacity' => 'integer',
        'venue_sections' => 'array',
        'total_capacity' => 'integer',
        'commission_rate' => 'decimal:2',
        'photos' => 'array',
        'is_active' => 'boolean',
        'rating_average' => 'decimal:2',
        'reviews_count' => 'integer',
    ];

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function ticketTypes(): HasMany
    {
        return $this->hasMany(EventTicketType::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class);
    }

    public function qrScanLogs(): HasMany
    {
        return $this->hasMany(QrScanLog::class);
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

    public function scopeUpcoming($query)
    {
        return $query->where('starts_at', '>=', now());
    }

    public function scopeEventType($query, string $type)
    {
        return $query->where('event_type', $type);
    }

    // PostGIS helpers
    public function setVenueLocationAttribute($value)
    {
        if (is_array($value) && isset($value['lat'], $value['lng'])) {
            $this->attributes['venue_location'] = DB::raw("ST_GeogFromText('POINT({$value['lng']} {$value['lat']})')");
        }
    }

    public function getVenueLocationAttribute($value)
    {
        if ($value) {
            $coords = DB::selectOne("SELECT ST_Y(venue_location::geometry) as lat, ST_X(venue_location::geometry) as lng FROM event_listings WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    // Business methods
    public function getAvailableTickets(): int
    {
        return $this->ticketTypes()->sum('quantity_available');
    }

    public function getTotalSold(): int
    {
        return $this->tickets()->where('status', '!=', 'cancelled')->count();
    }

    public function getTotalRevenue(): float
    {
        return $this->tickets()->where('status', '!=', 'cancelled')->sum('price');
    }

    public function getOrganizerEarnings(): float
    {
        return $this->tickets()->where('status', '!=', 'cancelled')->sum('organizer_earnings');
    }
}
