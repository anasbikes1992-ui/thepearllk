<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;

class TaxiRide extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'ride_number',
        'customer_id',
        'taxi_driver_id',
        'pickup_location',
        'pickup_address',
        'dropoff_location',
        'dropoff_address',
        'route_polyline',
        'estimated_distance_km',
        'estimated_duration_minutes',
        'actual_distance_km',
        'actual_duration_minutes',
        'base_fare',
        'distance_fare',
        'time_fare',
        'surge_multiplier',
        'estimated_price',
        'final_price',
        'platform_fee',
        'driver_earnings',
        'passengers',
        'payment_method',
        'payment_status',
        'payment_id',
        'status',
        'requested_at',
        'accepted_at',
        'driver_arrived_at',
        'picked_up_at',
        'started_at',
        'completed_at',
        'cancelled_at',
        'cancellation_reason',
        'cancelled_by',
    ];

    protected $casts = [
        'route_polyline' => 'array',
        'estimated_distance_km' => 'decimal:2',
        'estimated_duration_minutes' => 'integer',
        'actual_distance_km' => 'decimal:2',
        'actual_duration_minutes' => 'integer',
        'base_fare' => 'decimal:2',
        'distance_fare' => 'decimal:2',
        'time_fare' => 'decimal:2',
        'surge_multiplier' => 'decimal:2',
        'estimated_price' => 'decimal:2',
        'final_price' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'driver_earnings' => 'decimal:2',
        'passengers' => 'integer',
        'requested_at' => 'datetime',
        'accepted_at' => 'datetime',
        'driver_arrived_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(TaxiDriver::class, 'taxi_driver_id');
    }

    public function locationHistory(): HasMany
    {
        return $this->hasMany(TaxiDriverLocation::class);
    }

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    // Scopes
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['requested', 'accepted', 'driver_arrived', 'picked_up', 'started']);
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
            $coords = DB::selectOne("SELECT ST_Y(pickup_location::geometry) as lat, ST_X(pickup_location::geometry) as lng FROM taxi_rides WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    public function setDropoffLocationAttribute($value)
    {
        if (is_array($value) && isset($value['lat'], $value['lng'])) {
            $this->attributes['dropoff_location'] = DB::raw("ST_GeogFromText('POINT({$value['lng']} {$value['lat']})')");
        }
    }

    public function getDropoffLocationAttribute($value)
    {
        if ($value) {
            $coords = DB::selectOne("SELECT ST_Y(dropoff_location::geometry) as lat, ST_X(dropoff_location::geometry) as lng FROM taxi_rides WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }

    // Business methods
    public function calculateFare(float $distanceKm, int $durationMinutes, float $surgeMultiplier = 1.0): array
    {
        $baseFare = config('taxi.base_fare', 200); // LKR 200
        $perKmRate = config('taxi.per_km_rate', 100); // LKR 100/km
        $perMinuteRate = config('taxi.per_minute_rate', 5); // LKR 5/min

        $distanceFare = $distanceKm * $perKmRate;
        $timeFare = $durationMinutes * $perMinuteRate;
        $subtotal = $baseFare + $distanceFare + $timeFare;
        $finalPrice = $subtotal * $surgeMultiplier;

        $platformFeePercentage = config('taxi.platform_fee_percentage', 15);
        $platformFee = $finalPrice * ($platformFeePercentage / 100);
        $driverEarnings = $finalPrice - $platformFee;

        return [
            'base_fare' => round($baseFare, 2),
            'distance_fare' => round($distanceFare, 2),
            'time_fare' => round($timeFare, 2),
            'surge_multiplier' => $surgeMultiplier,
            'final_price' => round($finalPrice, 2),
            'platform_fee' => round($platformFee, 2),
            'driver_earnings' => round($driverEarnings, 2),
        ];
    }

    public function accept(TaxiDriver $driver): void
    {
        $this->update([
            'taxi_driver_id' => $driver->id,
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);
    }

    public function driverArrived(): void
    {
        $this->update([
            'status' => 'driver_arrived',
            'driver_arrived_at' => now(),
        ]);
    }

    public function pickUp(): void
    {
        $this->update([
            'status' => 'picked_up',
            'picked_up_at' => now(),
        ]);
    }

    public function start(): void
    {
        $this->update([
            'status' => 'started',
            'started_at' => now(),
        ]);
    }

    public function complete(float $actualDistanceKm, int $actualDurationMinutes): void
    {
        $fareDetails = $this->calculateFare($actualDistanceKm, $actualDurationMinutes, $this->surge_multiplier);

        $this->update([
            'status' => 'completed',
            'actual_distance_km' => $actualDistanceKm,
            'actual_duration_minutes' => $actualDurationMinutes,
            'final_price' => $fareDetails['final_price'],
            'platform_fee' => $fareDetails['platform_fee'],
            'driver_earnings' => $fareDetails['driver_earnings'],
            'completed_at' => now(),
        ]);
    }

    public function cancel(string $reason = null, string $cancelledBy = 'customer'): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_by' => $cancelledBy,
            'cancelled_at' => now(),
        ]);
    }
}
