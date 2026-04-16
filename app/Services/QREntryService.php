<?php

namespace App\Services;

use App\Models\EventTicket;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class QREntryService
{
    private const BOUNCE_BACK_MINUTES = 5;
    private const MAX_VENUE_DISTANCE_METERS = 500;

    public function __construct(
        private NotificationService $notificationService
    ) {}

    public function scanTicket(string $qrCode, float $scanLat, float $scanLng): array
    {
        try {
            // Decrypt and validate QR code
            $ticketData = $this->decryptQRCode($qrCode);

            // Find ticket
            $ticket = EventTicket::with(['event', 'user'])
                ->find($ticketData['ticket_id']);

            if (!$ticket) {
                return $this->error('Invalid ticket');
            }

            // Validate signature
            if (!$this->validateSignature($ticketData, $ticket)) {
                return $this->error('Ticket signature invalid - possible fraud');
            }

            // Check ticket status
            if ($ticket->status !== 'confirmed' || $ticket->payment_status !== 'paid') {
                return $this->error('Ticket not valid for entry');
            }

            // Check if event has ended
            if ($ticket->event->ends_at < now()) {
                return $this->error('Event has ended');
            }

            // Check if already scanned
            if ($ticket->scanned_at) {
                return $this->detectDuplicateScan($ticket);
            }

            // Verify location
            $locationCheck = $this->verifyLocation(
                $scanLat,
                $scanLng,
                $ticket->event->latitude,
                $ticket->event->longitude
            );

            if (!$locationCheck['valid']) {
                return $this->error($locationCheck['message'], [
                    'distance_meters' => $locationCheck['distance_meters'],
                ]);
            }

            // Record entry
            return $this->recordEntry($ticket, $scanLat, $scanLng);
        } catch (\Exception $e) {
            Log::error('QR scan failed', [
                'error' => $e->getMessage(),
                'scan_location' => [$scanLat, $scanLng],
            ]);

            return $this->error('Scan failed - please try again');
        }
    }

    public function recordEntry(EventTicket $ticket, float $lat, float $lng): array
    {
        return DB::transaction(function () use ($ticket, $lat, $lng) {
            // Update ticket
            $ticket->update([
                'scanned_at' => now(),
                'scanned_location' => DB::raw("ST_SetSRID(ST_MakePoint({$lng}, {$lat}), 4326)"),
                'status' => 'used',
            ]);

            // Log activity
            ActivityLog::create([
                'user_id' => $ticket->user_id,
                'activity_type' => 'ticket_scanned',
                'description' => "Ticket scanned for {$ticket->event->title}",
                'metadata' => [
                    'ticket_id' => $ticket->id,
                    'event_id' => $ticket->event_id,
                    'scan_location' => ['lat' => $lat, 'lng' => $lng],
                ],
            ]);

            // Increment event attendees count
            $ticket->event->increment('attendees_count');

            Log::info('Ticket scanned successfully', [
                'ticket_id' => $ticket->id,
                'event_id' => $ticket->event_id,
                'user_id' => $ticket->user_id,
            ]);

            // Send notification
            $this->notificationService->send(
                $ticket->user,
                'ticket_scanned',
                "Your ticket has been scanned for {$ticket->event->title}",
                [
                    'ticket_id' => $ticket->id,
                    'event_title' => $ticket->event->title,
                    'scanned_at' => $ticket->scanned_at->toDateTimeString(),
                ]
            );

            return $this->success('Entry recorded successfully', [
                'ticket_number' => $ticket->ticket_number,
                'event_title' => $ticket->event->title,
                'user_name' => $ticket->user->name,
                'scanned_at' => $ticket->scanned_at->toDateTimeString(),
            ]);
        });
    }

    public function preventBounceBack(EventTicket $ticket): bool
    {
        if (!$ticket->scanned_at) {
            return true; // Not scanned yet
        }

        $minutesSinceScan = now()->diffInMinutes($ticket->scanned_at);

        if ($minutesSinceScan < self::BOUNCE_BACK_MINUTES) {
            Log::warning('Bounce-back attempt detected', [
                'ticket_id' => $ticket->id,
                'minutes_since_scan' => $minutesSinceScan,
            ]);

            return false;
        }

        return true;
    }

    public function detectDuplicateScan(EventTicket $ticket): array
    {
        if ($this->preventBounceBack($ticket)) {
            return $this->error(
                "This ticket was already scanned at {$ticket->scanned_at->format('h:i A')}. Entry denied.",
                [
                    'scanned_at' => $ticket->scanned_at->toDateTimeString(),
                ]
            );
        }

        $minutesSinceScan = now()->diffInMinutes($ticket->scanned_at);

        return $this->error(
            "Entry recorded {$minutesSinceScan} minutes ago. Cannot re-enter within " . self::BOUNCE_BACK_MINUTES . " minutes.",
            [
                'scanned_at' => $ticket->scanned_at->toDateTimeString(),
                'minutes_since_scan' => $minutesSinceScan,
            ]
        );
    }

    public function verifyLocation(
        float $scanLat,
        float $scanLng,
        float $venueLat,
        float $venueLng
    ): array {
        // Calculate distance using Haversine formula
        $distance = $this->calculateDistance($scanLat, $scanLng, $venueLat, $venueLng);

        if ($distance > self::MAX_VENUE_DISTANCE_METERS) {
            Log::warning('Suspicious scan location', [
                'scan_location' => [$scanLat, $scanLng],
                'venue_location' => [$venueLat, $venueLng],
                'distance_meters' => $distance,
            ]);

            return [
                'valid' => false,
                'message' => 'Scan location too far from event venue',
                'distance_meters' => round($distance),
            ];
        }

        return [
            'valid' => true,
            'distance_meters' => round($distance),
        ];
    }

    public function generateExitQR(EventTicket $ticket): string
    {
        $payload = [
            'ticket_id' => $ticket->id,
            'type' => 'exit',
            'expires_at' => Carbon::now()->addMinutes(15)->timestamp,
            'signature' => $this->generateSignature([
                'ticket_id' => $ticket->id,
                'type' => 'exit',
            ]),
        ];

        return Crypt::encryptString(json_encode($payload));
    }

    private function decryptQRCode(string $qrCode): array
    {
        $decrypted = Crypt::decryptString($qrCode);
        return json_decode($decrypted, true);
    }

    private function validateSignature(array $data, EventTicket $ticket): bool
    {
        $expectedSignature = $this->generateSignature([
            'ticket_id' => $ticket->id,
            'user_id' => $ticket->user_id,
        ]);

        return hash_equals($expectedSignature, $data['signature']);
    }

    private function generateSignature(array $data): string
    {
        return hash_hmac('sha256', json_encode($data), config('app.key'));
    }

    private function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // meters

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    private function success(string $message, array $data = []): array
    {
        return [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function error(string $message, array $data = []): array
    {
        return [
            'success' => false,
            'message' => $message,
            'data' => $data,
        ];
    }
}
