<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class QrScanLog extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_ticket_id',
        'event_listing_id',
        'scan_type',
        'scanned_by',
        'device_id',
        'scan_location',
        'successful',
        'error_message',
        'scanned_at',
    ];

    protected $casts = [
        'successful' => 'boolean',
        'scanned_at' => 'datetime',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(EventTicket::class, 'event_ticket_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(EventListing::class, 'event_listing_id');
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }

    // Scopes
    public function scopeSuccessful($query)
    {
        return $query->where('successful', true);
    }

    public function scopeScanType($query, string $type)
    {
        return $query->where('scan_type', $type);
    }

    // PostGIS helpers
    public function setScanLocationAttribute($value)
    {
        if (is_array($value) && isset($value['lat'], $value['lng'])) {
            $this->attributes['scan_location'] = DB::raw("ST_GeogFromText('POINT({$value['lng']} {$value['lat']})')");
        }
    }

    public function getScanLocationAttribute($value)
    {
        if ($value) {
            $coords = DB::selectOne("SELECT ST_Y(scan_location::geometry) as lat, ST_X(scan_location::geometry) as lng FROM qr_scan_logs WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }
}
