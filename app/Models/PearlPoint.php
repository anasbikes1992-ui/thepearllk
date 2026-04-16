<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PearlPoint extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'balance',
        'lifetime_earned',
        'lifetime_redeemed',
        'tier',
    ];

    protected $casts = [
        'balance' => 'integer',
        'lifetime_earned' => 'integer',
        'lifetime_redeemed' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PearlPointTransaction::class);
    }

    // Business methods
    public function earn(int $points, string $type, string $description, $reference = null): PearlPointTransaction
    {
        $balanceBefore = $this->balance;
        $this->balance += $points;
        $this->lifetime_earned += $points;
        $this->updateTier();
        $this->save();

        return $this->transactions()->create([
            'user_id' => $this->user_id,
            'type' => $type,
            'points' => $points,
            'balance_before' => $balanceBefore,
            'balance_after' => $this->balance,
            'description' => $description,
            'reference_type' => $reference ? get_class($reference) : null,
            'reference_id' => $reference?->id,
        ]);
    }

    public function redeem(int $points, string $description, $reference = null): PearlPointTransaction
    {
        if ($this->balance < $points) {
            throw new \Exception('Insufficient points');
        }

        $balanceBefore = $this->balance;
        $this->balance -= $points;
        $this->lifetime_redeemed += $points;
        $this->save();

        return $this->transactions()->create([
            'user_id' => $this->user_id,
            'type' => 'redeemed',
            'points' => -$points,
            'balance_before' => $balanceBefore,
            'balance_after' => $this->balance,
            'description' => $description,
            'reference_type' => $reference ? get_class($reference) : null,
            'reference_id' => $reference?->id,
        ]);
    }

    protected function updateTier(): void
    {
        $this->tier = match (true) {
            $this->lifetime_earned >= 100000 => 'platinum',
            $this->lifetime_earned >= 50000 => 'gold',
            $this->lifetime_earned >= 10000 => 'silver',
            default => 'bronze',
        };
    }
}
