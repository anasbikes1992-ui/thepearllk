<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'subscription_type',
        'status',
        'amount',
        'interval',
        'starts_at',
        'ends_at',
        'cancelled_at',
        'cancellation_reason',
        'auto_renew',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'auto_renew' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SubscriptionTransaction::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where('ends_at', '>=', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('ends_at', '<', now());
    }

    public function scopeType($query, string $type)
    {
        return $query->where('subscription_type', $type);
    }

    // Business methods
    public function isActive(): bool
    {
        return $this->status === 'active' && $this->ends_at >= now();
    }

    public function needsRenewal(): bool
    {
        return $this->auto_renew 
            && $this->status === 'active' 
            && $this->ends_at <= now()->addDays(3);
    }

    public function renew(): void
    {
        $this->ends_at = match($this->interval) {
            'monthly' => $this->ends_at->addMonth(),
            'yearly' => $this->ends_at->addYear(),
            default => $this->ends_at,
        };
        $this->save();
    }

    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
            'auto_renew' => false,
        ]);
    }
}
