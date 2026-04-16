<?php

namespace App\Services;

use App\Models\PropertySale;
use App\Models\Coupon;
use App\Models\User;
use App\Models\PearlPointTransaction;

class PromoCashbackService
{
    public function __construct(
        private WalletService $walletService
    ) {}

    /**
     * Apply promo code and calculate cashback for property sale
     * Property commission: 2%, Cashback: 0.5% (MANDATORY FEATURE)
     */
    public function processCashback(PropertySale $sale, ?string $promoCode = null): void
    {
        $commissionRate = config('business.property_commission_rate', 2); // 2% default
        $cashbackRate = config('business.property_cashback_rate', 0.5); // 0.5% default
        
        $commissionAmount = $sale->agreed_price * ($commissionRate / 100);
        $sellerEarnings = $sale->agreed_price - $commissionAmount;
        
        $cashbackAmount = 0;
        
        // Apply promo code if provided
        if ($promoCode) {
            $coupon = Coupon::where('code', $promoCode)
                ->where('is_active', true)
                ->where('starts_at', '<=', now())
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>=', now());
                })
                ->first();
            
            if ($coupon && $this->isApplicable($coupon, 'properties')) {
                // Additional cashback from promo
                if ($coupon->discount_type === 'cashback') {
                    $promoCashback = min(
                        $sale->agreed_price * ($coupon->discount_value / 100),
                        $coupon->max_discount ?? PHP_FLOAT_MAX
                    );
                    $cashbackAmount += $promoCashback;
                }
                
                // Track coupon usage
                $coupon->increment('times_used');
                $coupon->usage()->create([
                    'user_id' => $sale->buyer_id,
                    'usable_type' => PropertySale::class,
                    'usable_id' => $sale->id,
                    'discount_amount' => $promoCashback ?? 0,
                    'original_amount' => $sale->agreed_price,
                    'final_amount' => $sale->agreed_price,
                ]);
            }
        }
        
        // Base cashback (0.5%)
        $baseCashback = $sale->agreed_price * ($cashbackRate / 100);
        $cashbackAmount += $baseCashback;
        
        // Update sale record
        $sale->update([
            'commission_rate' => $commissionRate,
            'commission_amount' => $commissionAmount,
            'seller_earnings' => $sellerEarnings,
            'promo_code' => $promoCode,
            'cashback_rate' => $cashbackRate,
            'cashback_amount' => $cashbackAmount,
        ]);
        
        // Credit cashback to buyer's wallet
        if ($cashbackAmount > 0) {
            $this->walletService->credit(
                $sale->buyer,
                $cashbackAmount,
                'property_cashback',
                $sale
            );
            
            $sale->update(['cashback_credited_at' => now()]);
        }
        
        // Award Pearl Points (1 point per LKR 100 spent)
        $this->awardPearlPoints($sale->buyer, $sale->agreed_price);
    }

    private function isApplicable(Coupon $coupon, string $vertical): bool
    {
        if (!$coupon->applicable_verticals) {
            return true;
        }
        
        return in_array($vertical, $coupon->applicable_verticals);
    }

    private function awardPearlPoints(User $user, float $amount): void
    {
        $points = (int) floor($amount / 100); // 1 point per 100 LKR
        
        if ($points > 0) {
            $pearlPoint = $user->pearlPoints;
            $pearlPoint->increment('balance', $points);
            
            PearlPointTransaction::create([
                'pearl_point_id' => $pearlPoint->id,
                'type' => 'earned',
                'amount' => $points,
                'description' => 'Earned from property purchase',
                'reference_type' => PropertySale::class,
                'reference_id' => null,
            ]);
            
            // Update tier based on balance
            $this->updateTier($pearlPoint);
        }
    }

    private function updateTier($pearlPoint): void
    {
        $balance = $pearlPoint->balance;
        
        $tier = match(true) {
            $balance >= 10000 => 'platinum',
            $balance >= 5000 => 'gold',
            $balance >= 1000 => 'silver',
            default => 'bronze',
        };
        
        $pearlPoint->update(['tier' => $tier]);
    }
}
