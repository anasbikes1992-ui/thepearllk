<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrokerAuthorization extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'property_listing_id',
        'broker_id',
        'seller_id',
        'consent_letter_url',
        'indemnity_document_url',
        'authorized_at',
        'expires_at',
        'status',
        'verified_at',
        'verified_by',
        'rejection_reason',
    ];

    protected $casts = [
        'authorized_at' => 'datetime',
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(PropertyListing::class, 'property_listing_id');
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'broker_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Scopes
    public function scopeAuthorized($query)
    {
        return $query->where('status', 'authorized')
            ->where('expires_at', '>=', now());
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    // Business methods
    public function authorize(User $verifier): void
    {
        $this->update([
            'status' => 'authorized',
            'authorized_at' => now(),
            'expires_at' => now()->addMonths(6), // 6-month authorization
            'verified_at' => now(),
            'verified_by' => $verifier->id,
        ]);
    }

    public function reject(User $verifier, string $reason): void
    {
        $this->update([
            'status' => 'rejected',
            'verified_at' => now(),
            'verified_by' => $verifier->id,
            'rejection_reason' => $reason,
        ]);
    }

    public function isValid(): bool
    {
        return $this->status === 'authorized' && $this->expires_at >= now();
    }

    public function isExpired(): bool
    {
        return $this->expires_at < now();
    }
}
