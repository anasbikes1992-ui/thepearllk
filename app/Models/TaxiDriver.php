<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class TaxiDriver extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'license_number',
        'license_expiry',
        'license_photo_url',
        'vehicle_make',
        'vehicle_model',
        'vehicle_year',
        'vehicle_plate',
        'vehicle_color',
        'vehicle_photo_url',
        'status',
        'online_status',
        'current_location',
        'current_heading',
        'location_updated_at',
        'current_ride_id',
        'completed_rides',
        'rating_average',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'license_expiry' => 'date',
        'vehicle_year' => 'integer',
        'current_heading' => 'decimal:2',
        'location_updated_at' => 'datetime',
        'completed_rides' => 'integer',
        'rating_average' => 'decimal:2',
        'verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rides(): HasMany
    {
        return $this->hasMany(TaxiRide::class);
    }

    public function locationHistory(): HasMany
    {
        return $this->hasMany(TaxiDriverLocation::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOnline($query)
    {
        return $query->where('online_status', 'online')
            ->where('status', 'active');
    }

    public function scopeAvailable($query)
    {
        return $query->where('online_status', 'online')
            ->where('status', 'active')
            ->whereNull('current_ride_id');
    }

    public function scopeNearby($query, float $lat, float $lng, float $radiusKm)
    {
        return $query->whereRaw(
            "ST_DWithin(current_location, ST_GeogFromText('POINT(? ?)'), ?)",
            [$lng, $lat, $radiusKm * 1000]
        );
    }

    // PostGIS helpers
    public function setCurrentLocationAttribute($value)
    {
        if (is_array($value) && isset($value['lat'], $value['lng'])) {
            $this->attributes['current_location'] = DB::raw("ST_GeogFromText('POINT({$value['lng']} {$value['lat']})')");
        }
    }

    public function getCurrentLocationAttribute($value)
    {
        if ($value) {
            $coords = DB::selectOne("SELECT ST_Y(current_location::geometry) as lat, ST_X(current_location::geometry) as lng FROM taxi_drivers WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    // Business methods
    public function goOnline(): void
    {
        $this->update(['online_status' => 'online']);
    }

    public function goOffline(): void
    {
        $this->update(['online_status' => 'offline']);
    }

    public function updateLocation(float $lat, float $lng, float $heading = null, float $speed = null): void
    {
        $this->update([
            'current_location' => ['lat' => $lat, 'lng' => $lng],
            'current_heading' => $heading,
            'location_updated_at' => now(),
        ]);

        // Record location history
        if ($this->current_ride_id) {
            TaxiDriverLocation::create([
                'taxi_driver_id' => $this->id,
                'taxi_ride_id' => $this->current_ride_id,
                'location' => ['lat' => $lat, 'lng' => $lng],
                'heading' => $heading,
                'speed' => $speed,
                'recorded_at' => now(),
            ]);
        }
    }

    public function assignRide(TaxiRide $ride): void
    {
        $this->update([
            'current_ride_id' => $ride->id,
            'online_status' => 'busy',
        ]);
    }

    public function completeRide(): void
    {
        $this->update([
            'current_ride_id' => null,
            'online_status' => 'online',
            'completed_rides' => $this->completed_rides + 1,
        ]);
    }
}
