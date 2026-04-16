<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class PropertySale extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'sale_number',
        'property_listing_id',
        'seller_id',
        'buyer_id',
        'broker_id',
        'agreed_price',
        'commission_rate',
        'commission_amount',
        'seller_earnings',
        'promo_code',
        'cashback_rate',
        'cashback_amount',
        'cashback_credited_at',
        'payment_status',
        'payment_id',
        'notes',
        'completed_at',
    ];

    protected $casts = [
        'agreed_price' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'seller_earnings' => 'decimal:2',
        'cashback_rate' => 'decimal:2',
        'cashback_amount' => 'decimal:2',
        'cashback_credited_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(PropertyListing::class, 'property_listing_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'broker_id');
    }

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }

    // Business methods
    public function calculateCommission(): array
    {
        $commissionAmount = $this->agreed_price * ($this->commission_rate / 100);
        $sellerEarnings = $this->agreed_price - $commissionAmount;

        return [
            'commission_amount' => round($commissionAmount, 2),
            'seller_earnings' => round($sellerEarnings, 2),
        ];
    }

    public function calculateCashback(): float
    {
        return round($this->agreed_price * ($this->cashback_rate / 100), 2);
    }

    public function creditCashback(): void
    {
        if ($this->cashback_credited_at) {
            return; // Already credited
        }

        $buyer = $this->buyer;
        $buyer->wallet->credit(
            $this->cashback_amount,
            'property_cashback',
            "Property purchase cashback - {$this->sale_number}"
        );

        // Create Pearl Point for buyer
        $buyer->pearlPoint->earn(
            $this->cashback_amount * 10, // 10 points per LKR
            'property_purchase',
            "Property purchase - {$this->sale_number}"
        );

        $this->update([
            'cashback_credited_at' => now(),
        ]);
    }

    public function complete(): void
    {
        $this->update([
            'payment_status' => 'completed',
            'completed_at' => now(),
        ]);

        // Credit cashback to buyer
        $this->creditCashback();

        // Mark property as sold
        $this->property->update([
            'status' => 'sold',
            'is_active' => false,
        ]);
    }
}
