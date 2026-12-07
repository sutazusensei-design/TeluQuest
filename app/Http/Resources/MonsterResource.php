<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Monster */
class MonsterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'poi_id' => $this->poi_id,
            'dex_number' => $this->dex_number,
            'mascot_name' => $this->mascot_name,
            'location_name' => $this->location_name,
            'category' => $this->category,
            'card_color' => $this->color(),
            'greeting' => $this->greeting,
            'description' => $this->description,
            'fun_facts' => $this->fun_facts ?? [],
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'trigger_radius_m' => $this->trigger_radius_m,
            'exit_hysteresis_m' => $this->exit_hysteresis_m,
            'model' => $this->isModelReady() ? [
                'format' => 'glb',
                'url' => $this->glbUrl(),
                'size_bytes' => $this->model_glb_size,
                'updated_at' => $this->model_converted_at?->toIso8601String(),
            ] : null,
            'portrait_url' => $this->portraitUrl(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
