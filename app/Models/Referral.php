<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'referrer_id',
        'referee_id',
        'referral_code',
        'status',
        'reward_amount',
        'completed_at',
        'rewarded_at',
        'metadata',
    ];

    protected $casts = [
        'reward_amount' => 'decimal:2',
        'completed_at' => 'datetime',
        'rewarded_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referee_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeRewarded($query)
    {
        return $query->where('status', 'rewarded');
    }

    // Business methods
    public function complete(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function reward(): void
    {
        // Credit reward to referrer wallet
        $this->referrer->wallet->credit(
            $this->reward_amount,
            'referral_reward',
            "Referral reward for {$this->referee->name}"
        );

        $this->update([
            'status' => 'rewarded',
            'rewarded_at' => now(),
        ]);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed' || $this->status === 'rewarded';
    }
}
