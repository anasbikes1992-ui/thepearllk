<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class AuditService
{
    /**
     * Log a financial operation (wallet top-up, transfer, withdrawal, payment)
     */
    public static function logFinancial(
        string $action,
        User $user,
        float $amount,
        array $context = []
    ): void {
        Log::channel('audit')->info('FINANCIAL', [
            'action' => $action,
            'user_id' => $user->id,
            'user_email' => $user->email,
            'amount' => $amount,
            'currency' => 'LKR',
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now()->toIso8601String(),
            ...$context,
        ]);
    }

    /**
     * Log an admin action (user suspension, listing approval, payout processing)
     */
    public static function logAdmin(
        string $action,
        User $admin,
        string $targetType,
        string $targetId,
        array $context = []
    ): void {
        Log::channel('audit')->warning('ADMIN_ACTION', [
            'action' => $action,
            'admin_id' => $admin->id,
            'admin_email' => $admin->email,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip' => request()->ip(),
            'timestamp' => now()->toIso8601String(),
            ...$context,
        ]);
    }

    /**
     * Log a security event (login, failed login, password reset, KYC submission)
     */
    public static function logSecurity(
        string $event,
        ?User $user = null,
        array $context = []
    ): void {
        Log::channel('audit')->notice('SECURITY', [
            'event' => $event,
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now()->toIso8601String(),
            ...$context,
        ]);
    }

    /**
     * Log a booking lifecycle event
     */
    public static function logBooking(
        string $action,
        User $user,
        string $bookingId,
        array $context = []
    ): void {
        Log::channel('audit')->info('BOOKING', [
            'action' => $action,
            'user_id' => $user->id,
            'booking_id' => $bookingId,
            'ip' => request()->ip(),
            'timestamp' => now()->toIso8601String(),
            ...$context,
        ]);
    }
}
