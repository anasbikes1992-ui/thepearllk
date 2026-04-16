<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function credit(
        User $user,
        float $amount,
        string $type,
        ?Model $reference = null,
        ?string $description = null
    ): WalletTransaction {
        return DB::transaction(function () use ($user, $amount, $type, $reference, $description) {
            $wallet = $user->wallet;
            
            if ($wallet->is_locked) {
                throw new \Exception('Wallet is locked');
            }
            
            $balanceBefore = $wallet->balance;
            $wallet->increment('balance', $amount);
            $balanceAfter = $wallet->fresh()->balance;
            
            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => $type,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'description' => $description,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference?->id,
            ]);
        });
    }

    public function debit(
        User $user,
        float $amount,
        string $type,
        ?Model $reference = null,
        ?string $description = null
    ): WalletTransaction {
        return DB::transaction(function () use ($user, $amount, $type, $reference, $description) {
            $wallet = $user->wallet;
            
            if ($wallet->is_locked) {
                throw new \Exception('Wallet is locked');
            }
            
            if ($wallet->balance < $amount) {
                throw new \Exception('Insufficient balance');
            }
            
            $balanceBefore = $wallet->balance;
            $wallet->decrement('balance', $amount);
            $balanceAfter = $wallet->fresh()->balance;
            
            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => $type,
                'amount' => -$amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'description' => $description,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference?->id,
            ]);
        });
    }

    public function transfer(
        User $sender,
        User $recipient,
        float $amount,
        ?string $description = null
    ): array {
        return DB::transaction(function () use ($sender, $recipient, $amount, $description) {
            $debit = $this->debit($sender, $amount, 'transfer_out', null, $description);
            $credit = $this->credit($recipient, $amount, 'transfer_in', null, $description);
            
            return ['debit' => $debit, 'credit' => $credit];
        });
    }

    public function getBalance(User $user): float
    {
        return $user->wallet->balance;
    }

    public function lockWallet(User $user): void
    {
        $user->wallet->update(['is_locked' => true]);
    }

    public function unlockWallet(User $user): void
    {
        $user->wallet->update(['is_locked' => false]);
    }
}
