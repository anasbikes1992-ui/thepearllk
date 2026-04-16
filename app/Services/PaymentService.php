<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private WebxPayService $webxPayService,
        private WalletService $walletService,
        private NotificationService $notificationService
    ) {}

    public function createPayment(User $payer, array $data): Payment
    {
        return Payment::create([
            'payment_number' => 'PAY-' . strtoupper(Str::random(12)),
            'payer_id' => $payer->id,
            'payee_id' => $data['payee_id'] ?? null,
            'payable_type' => $data['payable_type'],
            'payable_id' => $data['payable_id'],
            'amount' => $data['amount'],
            'currency' => $data['currency'] ?? 'LKR',
            'payment_method' => $data['payment_method'] ?? 'webxpay_card',
            'gateway' => 'webxpay',
            'status' => 'pending',
            'metadata' => $data['metadata'] ?? null,
        ]);
    }

    public function processPayment(Payment $payment, string $paymentMethod): array
    {
        $payment->update(['status' => 'processing']);
        
        try {
            if ($paymentMethod === 'wallet') {
                return $this->processWalletPayment($payment);
            }
            
            // WebxPay integration
            $response = $this->webxPayService->charge([
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'payment_method' => $paymentMethod,
                'reference' => $payment->payment_number,
                'metadata' => [
                    'payment_id' => $payment->id,
                    'payer_id' => $payment->payer_id,
                ],
            ]);
            
            if ($response['status'] === 'success') {
                $payment->update([
                    'status' => 'completed',
                    'gateway_transaction_id' => $response['transaction_id'],
                    'gateway_response' => $response,
                    'completed_at' => now(),
                ]);
                
                $this->notificationService->notifyPaymentSuccess($payment);
                
                return ['success' => true, 'payment' => $payment];
            }
            
            throw new \Exception($response['message'] ?? 'Payment failed');
            
        } catch (\Exception $e) {
            $payment->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
            
            $this->notificationService->notifyPaymentFailed($payment);
            
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function processWalletPayment(Payment $payment): array
    {
        try {
            $this->walletService->debit(
                $payment->payer,
                $payment->amount,
                'payment',
                $payment->payable,
                "Payment for {$payment->payment_number}"
            );
            
            $payment->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
            
            $this->notificationService->notifyPaymentSuccess($payment);
            
            return ['success' => true, 'payment' => $payment];
        } catch (\Exception $e) {
            $payment->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
            
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function refundPayment(Payment $payment, float $amount, string $reason): void
    {
        if ($payment->status !== 'completed') {
            throw new \Exception('Can only refund completed payments');
        }
        
        $refund = $payment->refunds()->create([
            'refund_number' => 'REF-' . strtoupper(Str::random(12)),
            'amount' => $amount,
            'currency' => $payment->currency,
            'reason' => $reason,
            'status' => 'processing',
        ]);
        
        try {
            if ($payment->payment_method === 'wallet') {
                // Credit back to wallet
                $this->walletService->credit(
                    $payment->payer,
                    $amount,
                    'refund',
                    $payment,
                    "Refund for {$payment->payment_number}"
                );
            } else {
                // WebxPay refund
                $response = $this->webxPayService->refund([
                    'transaction_id' => $payment->gateway_transaction_id,
                    'amount' => $amount,
                    'reason' => $reason,
                ]);
                
                $refund->update(['gateway_refund_id' => $response['refund_id']]);
            }
            
            $refund->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
            
            $payment->update(['status' => 'refunded']);
            
            $this->notificationService->notifyRefundProcessed($refund);
            
        } catch (\Exception $e) {
            $refund->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }
}
