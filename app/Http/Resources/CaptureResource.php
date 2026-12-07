<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Capture */
class CaptureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'monster_id' => $this->monster_id,
            'poi_id' => $this->monster?->poi_id,
            'first_captured_at' => $this->first_captured_at?->toIso8601String(),
            'last_captured_at' => $this->last_captured_at?->toIso8601String(),
            'encounter_count' => $this->encounter_count,
        ];
    }
}
