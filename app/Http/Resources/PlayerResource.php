<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class PlayerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->avatar_url,
            // true = akun presentasi: aplikasi menampilkan menu "Demo Mode"
            'is_demo' => (bool) $this->is_demo_tester,
            'created_at' => $this->created_at?->toIso8601String(),
            'stats' => [
                'monsters_captured' => $this->captures()->count(),
                'encounters' => (int) $this->captures()->sum('encounter_count'),
                'photos' => $this->photos()->count(),
                'achievements' => $this->achievements()->count(),
                'points' => (int) $this->achievements()->sum('points'),
            ],
        ];
    }
}
