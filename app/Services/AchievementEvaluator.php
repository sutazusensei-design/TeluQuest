<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Monster;
use App\Models\User;
use Illuminate\Support\Collection;

/** Memeriksa & membuka achievement pemain setelah tangkapan / unggah foto. */
class AchievementEvaluator
{
    /** @return Collection<int, Achievement> achievement yang BARU terbuka */
    public function evaluate(User $user): Collection
    {
        $owned = $user->achievements()->pluck('achievements.id')->all();
        $candidates = Achievement::where('is_active', true)->whereNotIn('id', $owned)->get();
        if ($candidates->isEmpty()) {
            return collect();
        }

        $capturedIds = $user->captures()->pluck('monster_id')->all();
        $stats = [
            'captures' => count($capturedIds),
            'encounters' => (int) $user->captures()->sum('encounter_count'),
            'photos' => $user->photos()->count(),
        ];

        $unlocked = $candidates->filter(fn (Achievement $a) => $this->isMet($a, $capturedIds, $stats));
        foreach ($unlocked as $a) {
            $user->achievements()->attach($a->id, ['unlocked_at' => now()]);
        }

        return $unlocked->values();
    }

    public function isMet(Achievement $a, array $capturedIds, array $stats): bool
    {
        $p = $a->rule_params ?? [];

        return match ($a->rule_type) {
            'total_captures' => $stats['captures'] >= max(1, (int) ($p['count'] ?? 1)),
            'total_encounters' => $stats['encounters'] >= max(1, (int) ($p['count'] ?? 1)),
            'photo_count' => $stats['photos'] >= max(1, (int) ($p['count'] ?? 1)),
            'monster_set' => ! empty($p['monster_ids']) && empty(array_diff($p['monster_ids'], $capturedIds)),
            'category_complete' => $this->categoryComplete($p['category'] ?? null, $capturedIds),
            default => false,
        };
    }

    private function categoryComplete(?string $category, array $capturedIds): bool
    {
        if (! $category) {
            return false;
        }
        $ids = Monster::active()->where('category', $category)->pluck('id')->all();

        return ! empty($ids) && empty(array_diff($ids, $capturedIds));
    }
}
