<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class VehicleBooking extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'booking_number',
        'vehicle_listing_id',
        'customer_id',
        'owner_id',
        'pickup_datetime',
        'return_datetime',
        'rental_days',
        'with_driver',
        'assigned_driver_id',
        'pickup_address',
        'dropoff_address',
        'delivery_distance_km',
        'base_price',
        'driver_fee',
        'delivery_fee',
        'platform_fee',
        'provider_earnings',
        'refundable_deposit',
        'deposit_paid',
        'deposit_refunded',
        'deposit_refund_amount',
        'start_mileage',
        'end_mileage',
        'km_driven',
        'additional_km_charge',
        'pickup_inspection',
        'return_inspection',
        'damage_charges',
        'total_price',
        'payment_status',
        'payment_id',
        'status',
        'confirmed_at',
        'picked_up_at',
        'returned_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'pickup_datetime' => 'datetime',
        'return_datetime' => 'datetime',
        'rental_days' => 'integer',
        'with_driver' => 'boolean',
        'delivery_distance_km' => 'decimal:2',
        'base_price' => 'decimal:2',
        'driver_fee' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'provider_earnings' => 'decimal:2',
        'refundable_deposit' => 'decimal:2',
        'deposit_paid' => 'boolean',
        'deposit_refunded' => 'boolean',
        'deposit_refund_amount' => 'decimal:2',
        'start_mileage' => 'integer',
        'end_mileage' => 'integer',
        'km_driven' => 'integer',
        'additional_km_charge' => 'decimal:2',
        'pickup_inspection' => 'array',
        'return_inspection' => 'array',
        'damage_charges' => 'decimal:2',
        'total_price' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'returned_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(VehicleListing::class, 'vehicle_listing_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function assignedDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_driver_id');
    }

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'booking');
    }

    // Scopes
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', 'confirmed')
            ->where('pickup_datetime', '>=', now());
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['confirmed', 'picked_up']);
    }

    // Business methods
    public function confirm(): void
    {
        $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    public function pickUp(int $startMileage, array $inspectionData): void
    {
        $this->update([
            'status' => 'picked_up',
            'picked_up_at' => now(),
            'start_mileage' => $startMileage,
            'pickup_inspection' => $inspectionData,
        ]);
    }

    public function return(int $endMileage, array $inspectionData, float $damageCharges = 0): void
    {
        $listing = $this->listing;
        $kmDriven = $endMileage - $this->start_mileage;
        $kmLimit = $listing->mileage_limit_km_per_day * $this->rental_days;
        $excessKm = max(0, $kmDriven - $kmLimit);
        $additionalCharge = $excessKm * $listing->additional_km_charge;

        $this->update([
            'status' => 'returned',
            'returned_at' => now(),
            'end_mileage' => $endMileage,
            'km_driven' => $kmDriven,
            'return_inspection' => $inspectionData,
            'additional_km_charge' => $additionalCharge,
            'damage_charges' => $damageCharges,
        ]);
    }

    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);
    }

    public function refundDeposit(float $amount): void
    {
        $this->update([
            'deposit_refunded' => true,
            'deposit_refund_amount' => $amount,
        ]);
    }
}
