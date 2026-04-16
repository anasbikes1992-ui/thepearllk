<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaysBooking extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'booking_number',
        'stays_listing_id',
        'customer_id',
        'owner_id',
        'check_in',
        'check_out',
        'guests_adults',
        'guests_children',
        'nights',
        'base_price',
        'vat_amount',
        'tourism_tax',
        'service_charge',
        'total_price',
        'platform_fee',
        'provider_earnings',
        'airport_transfer_included',
        'special_requests',
        'payment_status',
        'payment_id',
        'status',
        'confirmed_at',
        'checked_in_at',
        'checked_out_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'check_in' => 'date',
        'check_out' => 'date',
        'guests_adults' => 'integer',
        'guests_children' => 'integer',
        'nights' => 'integer',
        'base_price' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'tourism_tax' => 'decimal:2',
        'service_charge' => 'decimal:2',
        'total_price' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'provider_earnings' => 'decimal:2',
        'airport_transfer_included' => 'boolean',
        'confirmed_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(StaysListing::class, 'stays_listing_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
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
            ->where('check_in', '>=', now());
    }

    public function scopePast($query)
    {
        return $query->where('status', 'checked_out')
            ->where('check_out', '<', now());
    }

    // Business methods
    public function confirm(): void
    {
        $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    public function checkIn(): void
    {
        $this->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);
    }

    public function checkOut(): void
    {
        $this->update([
            'status' => 'checked_out',
            'checked_out_at' => now(),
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
}
