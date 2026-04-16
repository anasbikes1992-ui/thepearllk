<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TaxiSurgeZone extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'zone',
        'multiplier',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'multiplier' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeActiveNow($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')
                  ->orWhere(function ($q) {
                      $q->where('starts_at', '<=', now())
                        ->where('ends_at', '>=', now());
                  });
            });
    }

    // PostGIS helpers - zone is POLYGON
    public function setZoneAttribute($value)
    {
        if (is_array($value) && count($value) > 0) {
            // Expecting array of [lat, lng] coordinates
            // Convert to WKT POLYGON format
            $points = array_map(function ($point) {
                return "{$point['lng']} {$point['lat']}";
            }, $value);
            
            // Close the polygon (first point = last point)
            if ($points[0] !== end($points)) {
                $points[] = $points[0];
            }
            
            $wkt = 'POLYGON((' . implode(', ', $points) . '))';
            $this->attributes['zone'] = DB::raw("ST_GeogFromText('{$wkt}')");
        }
    }

    public function getZoneAttribute($value)
    {
        if ($value) {
            // Returns array of coordinates [[lat, lng], ...]
            $result = DB::selectOne(
                "SELECT ST_AsText(zone::geometry) as wkt FROM taxi_surge_zones WHERE id = ?",
                [$this->id]
            );
            
            if ($result && $result->wkt) {
                // Parse WKT POLYGON to array
                preg_match('/POLYGON\(\((.*)\)\)/', $result->wkt, $matches);
                if (isset($matches[1])) {
                    $points = explode(',', $matches[1]);
                    return array_map(function ($point) {
                        [$lng, $lat] = explode(' ', trim($point));
                        return ['lat' => (float) $lat, 'lng' => (float) $lng];
                    }, $points);
                }
            }
        }
        return null;
    }

    // Business methods
    public function containsPoint(float $lat, float $lng): bool
    {
        $result = DB::selectOne(
            "SELECT ST_Contains(zone::geometry, ST_Point(?, ?)::geometry) as contains FROM taxi_surge_zones WHERE id = ?",
            [$lng, $lat, $this->id]
        );

        return $result ? (bool) $result->contains : false;
    }

    public function isActiveAt(\DateTime $dateTime): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if (!$this->starts_at || !$this->ends_at) {
            return true; // Always active if no time restriction
        }

        return $dateTime >= $this->starts_at && $dateTime <= $this->ends_at;
    }
}
