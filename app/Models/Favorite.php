<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Favorite extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'favoritable_id',
        'favoritable_type',
        'user_id',
    ];

    public function favoritable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeType($query, string $type)
    {
        return $query->where('favoritable_type', $type);
    }

    // Static methods
    public static function toggle(User $user, $model): bool
    {
        $favorite = static::where([
            'user_id' => $user->id,
            'favoritable_id' => $model->id,
            'favoritable_type' => get_class($model),
        ])->first();

        if ($favorite) {
            $favorite->delete();
            return false; // Unfavorited
        }

        static::create([
            'user_id' => $user->id,
            'favoritable_id' => $model->id,
            'favoritable_type' => get_class($model),
        ]);

        return true; // Favorited
    }
}
