<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Setiap pertemuan dengan monster (riwayat untuk heatmap & grafik). */
class CaptureEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'monster_id', 'latitude', 'longitude', 'via_mock', 'captured_at', 'client_id'];

    protected function casts(): array
    {
        return ['captured_at' => 'datetime', 'via_mock' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];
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
