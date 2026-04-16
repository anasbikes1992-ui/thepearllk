<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'code',
        'type',
        'value',
        'min_purchase',
        'max_discount',
        'usage_limit',
        'used_count',
        'applicable_to',
        'is_active',
        'starts_at',
        'expires_at',
        'created_by',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->whereRaw('(usage_limit IS NULL OR used_count < usage_limit)');
    }

    public function scopeApplicableTo($query, string $vertical)
    {
        return $query->where(function ($q) use ($vertical) {
            $q->where('applicable_to', 'all')
              ->orWhere('applicable_to', $vertical);
        });
    }

    // Business methods
    public function canBeUsed(User $user, string $vertical, float $amount): bool
    {
        // Check if coupon is active
        if (!$this->is_active) {
            return false;
        }

        // Check date validity
        if ($this->starts_at && $this->starts_at > now()) {
            return false;
        }

        if ($this->expires_at && $this->expires_at < now()) {
            return false;
        }

        // Check usage limit
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) {
            return false;
        }

        // Check applicable vertical
        if ($this->applicable_to !== 'all' && $this->applicable_to !== $vertical) {
            return false;
        }

        // Check minimum purchase
        if ($this->min_purchase && $amount < $this->min_purchase) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $amount): float
    {
        if ($this->type === 'percentage') {
            $discount = $amount * ($this->value / 100);
            
            if ($this->max_discount) {
                $discount = min($discount, $this->max_discount);
            }
            
            return round($discount, 2);
        }

        return $this->value;
    }

    public function incrementUsage(): void
    {
        $this->increment('used_count');
    }
}
