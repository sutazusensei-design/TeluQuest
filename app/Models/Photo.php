<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    protected $fillable = [
        'user_id', 'monster_id', 'client_id', 'path', 'thumb_path', 'width', 'height', 'size_bytes',
        'status', 'moderation_note', 'moderated_at', 'taken_at',
    ];

    protected function casts(): array
    {
        return ['taken_at' => 'datetime', 'moderated_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monster(): BelongsTo
    {
        return $this->belongsTo(Monster::class)->withTrashed();
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk('public')->url($this->thumb_path ?: $this->path);
    }

    public function isHidden(): bool
    {
        return $this->status === 'hidden';
    }
}
