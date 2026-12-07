<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Achievement */
class AchievementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'color' => $this->color,
            'points' => $this->points,
            'requirement' => $this->ruleSummary(),
            'unlocked' => $this->pivot !== null || isset($this->unlocked_at),
            'unlocked_at' => ($this->pivot->unlocked_at ?? $this->unlocked_at ?? null)
                ? \Illuminate\Support\Carbon::parse($this->pivot->unlocked_at ?? $this->unlocked_at)->toIso8601String() : null,
        ];
    }
}
