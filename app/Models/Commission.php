<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Commission extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'vertical',
        'commission_type',
        'rate',
        'min_amount',
        'max_amount',
        'is_active',
        'effective_from',
        'effective_until',
        'created_by',
    ];

    protected $casts = [
        'rate' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'effective_from' => 'datetime',
        'effective_until' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('effective_from', '<=', now())
            ->where(function ($q) {
                $q->whereNull('effective_until')
                  ->orWhere('effective_until', '>=', now());
            });
    }

    public function scopeVertical($query, string $vertical)
    {
        return $query->where('vertical', $vertical);
    }

    // Business methods
    public function calculateCommission(float $amount): float
    {
        if ($this->commission_type === 'percentage') {
            $commission = $amount * ($this->rate / 100);
        } else {
            $commission = $this->rate;
        }

        // Apply min/max caps if set
        if ($this->min_amount) {
            $commission = max($commission, $this->min_amount);
        }

        if ($this->max_amount) {
            $commission = min($commission, $this->max_amount);
        }

        return round($commission, 2);
    }
}
