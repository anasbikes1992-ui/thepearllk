<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Location extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'type',
        'parent_id',
        'name',
        'slug',
        'code',
        'center',
        'bounds',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_id');
    }

    public function scopeType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeCountries($query)
    {
        return $query->where('type', 'country');
    }

    public function scopeProvinces($query)
    {
        return $query->where('type', 'province');
    }

    public function scopeCities($query)
    {
        return $query->where('type', 'city');
    }

    // PostGIS helpers
    public function setCenterAttribute($value)
    {
        if (is_array($value) && isset($value['lat'], $value['lng'])) {
            $this->attributes['center'] = DB::raw("ST_GeogFromText('POINT({$value['lng']} {$value['lat']})')");
        }
    }

    public function getCenterAttribute($value)
    {
        if ($value) {
            $coords = DB::selectOne("SELECT ST_Y(center::geometry) as lat, ST_X(center::geometry) as lng FROM locations WHERE id = ?", [$this->id]);
            return $coords ? ['lat' => $coords->lat, 'lng' => $coords->lng] : null;
        }
        return null;
    }
}
