<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\WalletService;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        private WalletService $walletService
    ) {}

    public function show(Request $request)
    {
        $wallet = $request->user()->wallet()
            ->with(['transactions' => function ($q) {
                $q->latest()->limit(50);
            }])
            ->first();

        return response()->json($wallet);
    }

    public function topUp(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100|max:100000',
            'payment_method' => 'required|in:card,bank_transfer',
        ]);

        // Process payment via WebxPay
        $paymentService = app(\App\Services\PaymentService::class);
        $payment = $paymentService->createPayment($request->user(), [
            'payable_type' => 'App\Models\Wallet',
            'payable_id' => $request->user()->wallet->id,
            'amount' => $validated['amount'],
        ]);

        $result = $paymentService->processPayment($payment, $validated['payment_method']);

        if ($result['success']) {
            $this->walletService->credit(
                $request->user(),
                $validated['amount'],
                'top_up',
                null,
                'Wallet top-up'
            );

            return response()->json([
                'message' => 'Wallet topped up successfully',
                'balance' => $request->user()->wallet->fresh()->balance,
            ]);
        }

        return response()->json([
            'message' => 'Top-up failed',
            'error' => $result['error'],
        ], 400);
    }

    public function withdraw(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1000|max:500000',
            'bank_account_id' => 'required|exists:bank_accounts,id',
        ]);

        $user = $request->user();

        // Check balance
        if ($user->wallet->balance < $validated['amount']) {
            return response()->json([
                'message' => 'Insufficient balance',
            ], 400);
        }

        // Create payout request
        $payout = $user->payouts()->create([
            'payout_number' => 'OUT-' . strtoupper(\Str::random(12)),
            'amount' => $validated['amount'],
            'currency' => 'LKR',
            'bank_account_id' => $validated['bank_account_id'],
            'status' => 'pending',
        ]);

        // Deduct from wallet
        $this->walletService->debit(
            $user,
            $validated['amount'],
            'withdrawal',
            $payout,
            'Withdrawal to bank'
        );

        return response()->json([
            'message' => 'Withdrawal request submitted',
            'payout' => $payout,
        ], 201);
    }

    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:100|max:100000',
            'description' => 'nullable|string|max:200',
        ]);

        $recipient = \App\Models\User::findOrFail($validated['recipient_id']);

        // Prevent transfer to self or suspended accounts
        if ($recipient->id === $request->user()->id) {
            return response()->json(['message' => 'Cannot transfer to yourself'], 400);
        }
        if ($recipient->status === 'suspended' || $recipient->status === 'banned') {
            return response()->json(['message' => 'Recipient account is not active'], 400);
        }

        $this->walletService->transfer(
            $request->user(),
            $recipient,
            $validated['amount'],
            $validated['description'] ?? null
        );

        return response()->json([
            'message' => 'Transfer successful',
            'balance' => $request->user()->wallet->fresh()->balance,
        ]);
    }
}
