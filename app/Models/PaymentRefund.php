<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentRefund extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'payment_id',
        'refund_number',
        'amount',
        'reason',
        'status',
        'gateway_refund_id',
        'processed_at',
        'processed_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeProcessed($query)
    {
        return $query->where('status', 'processed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    // Business methods
    public function process(User $processor, string $gatewayRefundId): void
    {
        $this->update([
            'status' => 'processed',
            'gateway_refund_id' => $gatewayRefundId,
            'processed_at' => now(),
            'processed_by' => $processor->id,
        ]);

        $this->payment->update(['status' => 'refunded']);
    }

    public function markAsFailed(string $reason): void
    {
        $this->update([
            'status' => 'failed',
            'reason' => $reason,
        ]);
    }
}
