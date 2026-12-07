<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Achievement extends Model
{
    /** Jenis syarat yang didukung + label untuk dashboard. */
    public const RULES = [
        'total_captures' => 'Tangkap sejumlah monster berbeda',
        'monster_set' => 'Tangkap semua monster tertentu',
        'category_complete' => 'Lengkapi satu kategori',
        'photo_count' => 'Unggah sejumlah foto',
        'total_encounters' => 'Total pertemuan (termasuk berulang)',
    ];

    public const ICONS = ['trophy', 'medal', 'star', 'flag', 'compass', 'camera', 'map', 'crown', 'bolt', 'heart', 'book', 'target'];

    protected $fillable = ['code', 'name', 'description', 'icon', 'color', 'rule_type', 'rule_params', 'points', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['rule_params' => 'array', 'is_active' => 'boolean'];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('unlocked_at');
    }

    /** Ringkasan syarat dalam bahasa manusia, mis. "Tangkap 5 monster berbeda". */
    public function ruleSummary(): string
    {
        $p = $this->rule_params ?? [];

        return match ($this->rule_type) {
            'total_captures' => 'Tangkap '.($p['count'] ?? 0).' monster berbeda',
            'photo_count' => 'Unggah '.($p['count'] ?? 0).' foto',
            'total_encounters' => 'Bertemu monster '.($p['count'] ?? 0).' kali',
            'category_complete' => 'Lengkapi kategori '.($p['category'] ?? '-'),
            'monster_set' => 'Tangkap '.count($p['monster_ids'] ?? []).' monster tertentu',
            default => $this->rule_type,
        };
    }
}
