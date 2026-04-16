<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Str;

class EventTicket extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'ticket_number',
        'qr_code',
        'event_listing_id',
        'event_ticket_type_id',
        'customer_id',
        'order_id',
        'attendee_name',
        'attendee_email',
        'attendee_phone',
        'price',
        'commission_amount',
        'organizer_earnings',
        'qr_code_url',
        'entry_scanned_at',
        'entry_scanned_by',
        'entry_scan_device_id',
        'exit_scanned_at',
        'exit_scanned_by',
        'exit_scan_device_id',
        'scan_count',
        'section',
        'row',
        'seat',
        'status',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'organizer_earnings' => 'decimal:2',
        'entry_scanned_at' => 'datetime',
        'exit_scanned_at' => 'datetime',
        'scan_count' => 'integer',
        'cancelled_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(EventListing::class, 'event_listing_id');
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(EventTicketType::class, 'event_ticket_type_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function entryScanLog(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entry_scanned_by');
    }

    public function exitScanLog(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exit_scanned_by');
    }

    public function scanLogs(): HasMany
    {
        return $this->hasMany(QrScanLog::class);
    }

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOrder($query, string $orderId)
    {
        return $query->where('order_id', $orderId);
    }

    // Business methods
    public function generateQrCode(): string
    {
        $this->qr_code = Str::uuid()->toString();
        $this->save();

        // In production, generate actual QR code image using a library
        // For now, return the UUID that will be encoded
        return $this->qr_code;
    }

    public function scanEntry(User $scanner, string $deviceId): array
    {
        if ($this->status !== 'active') {
            return ['success' => false, 'message' => 'Ticket is not active'];
        }

        if ($this->entry_scanned_at) {
            return ['success' => false, 'message' => 'Ticket already scanned for entry'];
        }

        $this->update([
            'entry_scanned_at' => now(),
            'entry_scanned_by' => $scanner->id,
            'entry_scan_device_id' => $deviceId,
            'scan_count' => $this->scan_count + 1,
        ]);

        // Log the scan
        QrScanLog::create([
            'event_ticket_id' => $this->id,
            'event_listing_id' => $this->event_listing_id,
            'scan_type' => 'entry',
            'scanned_by' => $scanner->id,
            'device_id' => $deviceId,
            'successful' => true,
            'scanned_at' => now(),
        ]);

        return ['success' => true, 'message' => 'Entry recorded successfully'];
    }

    public function scanExit(User $scanner, string $deviceId): array
    {
        if ($this->status !== 'active') {
            return ['success' => false, 'message' => 'Ticket is not active'];
        }

        if (!$this->entry_scanned_at) {
            return ['success' => false, 'message' => 'Ticket has not been scanned for entry yet'];
        }

        if ($this->exit_scanned_at) {
            return ['success' => false, 'message' => 'Ticket already scanned for exit'];
        }

        $this->update([
            'exit_scanned_at' => now(),
            'exit_scanned_by' => $scanner->id,
            'exit_scan_device_id' => $deviceId,
            'scan_count' => $this->scan_count + 1,
        ]);

        // Log the scan
        QrScanLog::create([
            'event_ticket_id' => $this->id,
            'event_listing_id' => $this->event_listing_id,
            'scan_type' => 'exit',
            'scanned_by' => $scanner->id,
            'device_id' => $deviceId,
            'successful' => true,
            'scanned_at' => now(),
        ]);

        return ['success' => true, 'message' => 'Exit recorded successfully'];
    }

    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        // Release ticket back to inventory
        $this->ticketType->releaseTickets(1);
    }
}
