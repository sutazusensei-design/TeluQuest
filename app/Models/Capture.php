<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu monster di koleksi satu pemain (kartu Dex yang sudah terbuka). */
class Capture extends Model
{
    protected $fillable = [
        'user_id', 'monster_id', 'first_captured_at', 'last_captured_at', 'encounter_count',
        'latitude', 'longitude', 'accuracy_m', 'distance_m', 'via_mock',
    ];

    protected function casts(): array
    {
        return [
            'first_captured_at' => 'datetime',
            'last_captured_at' => 'datetime',
            'via_mock' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monster(): BelongsTo
    {
        return $this->belongsTo(Monster::class)->withTrashed();
    }
}
