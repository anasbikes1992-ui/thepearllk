<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebxPayService
{
    private string $apiUrl;
    private string $merchantId;
    private string $secretKey;

    public function __construct()
    {
        $this->apiUrl = (string) (config('services.webxpay.api_url') ?? '');
        $this->merchantId = (string) (config('services.webxpay.merchant_id') ?? '');
        $this->secretKey = (string) (config('services.webxpay.secret_key') ?? '');
    }

    public function initiatePayment(Payment $payment): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getAuthToken(),
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl . '/payments/initiate', [
                'merchant_id' => $this->merchantId,
                'transaction_id' => $payment->payment_number,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'description' => $this->getPaymentDescription($payment),
                'customer' => [
                    'name' => $payment->user->name,
                    'email' => $payment->user->email,
                    'phone' => $payment->user->phone,
                ],
                'return_url' => route('webxpay.callback'),
                'cancel_url' => route('webxpay.cancel'),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                $payment->update([
                    'status' => 'processing',
                    'gateway_transaction_id' => $data['transaction_id'],
                    'metadata' => array_merge($payment->metadata ?? [], [
                        'webxpay_session_id' => $data['session_id'],
                    ]),
                ]);

                return [
                    'success' => true,
                    'payment_url' => $data['payment_url'],
                    'transaction_id' => $data['transaction_id'],
                ];
            }

            throw new Exception('WebxPay API returned error: ' . $response->body());

        } catch (Exception $e) {
            Log::error('WebxPay payment initiation failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            $payment->markAsFailed($e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function verifyPayment(string $transactionId): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getAuthToken(),
            ])->get($this->apiUrl . '/payments/verify/' . $transactionId);

            if ($response->successful()) {
                return $response->json();
            }

            throw new Exception('Payment verification failed');

        } catch (Exception $e) {
            Log::error('WebxPay payment verification failed', [
                'transaction_id' => $transactionId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function handleCallback(array $data): bool
    {
        try {
            // Verify signature
            if (!$this->verifySignature($data)) {
                throw new Exception('Invalid signature');
            }

            $payment = Payment::where('payment_number', $data['transaction_id'])->firstOrFail();

            if ($data['status'] === 'completed') {
                $payment->markAsPaid($data['gateway_transaction_id'], $data);
                return true;
            }

            $payment->markAsFailed($data['failure_reason'] ?? 'Payment failed');
            return false;

        } catch (Exception $e) {
            Log::error('WebxPay callback handling failed', [
                'data' => $data,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function getAuthToken(): string
    {
        // Implementation would cache token and refresh when expired
        return base64_encode($this->merchantId . ':' . $this->secretKey);
    }

    private function verifySignature(array $data): bool
    {
        $signature = $data['signature'] ?? '';
        unset($data['signature']);

        $expectedSignature = hash_hmac('sha256', json_encode($data), $this->secretKey);

        return hash_equals($expectedSignature, $signature);
    }

    private function getPaymentDescription(Payment $payment): string
    {
        return match ($payment->payable_type) {
            'App\Models\Booking' => 'Booking Payment - ' . $payment->payable->booking_number,
            'App\Models\Subscription' => 'Subscription Payment',
            'App\Models\PearlPoint' => 'PearlPoints Purchase',
            default => 'Payment',
        };
    }
}
