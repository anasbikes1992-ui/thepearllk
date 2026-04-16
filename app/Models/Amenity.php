<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Amenity extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'vertical',
        'name',
        'slug',
        'description',
        'icon',
        'order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    public function scopeVertical($query, string $vertical)
    {
        return $query->where('vertical', $vertical);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
