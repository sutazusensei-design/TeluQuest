<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Monster extends Model
{
    use SoftDeletes;

    public const CATEGORIES = ['Fakultas', 'Landmark', 'Perpustakaan', 'Layanan', 'Asrama', 'Olahraga', 'Event'];

    protected $fillable = [
        'poi_id', 'dex_number', 'mascot_name', 'location_name', 'category', 'card_color', 'greeting', 'description',
        'fun_facts', 'source_urls', 'latitude', 'longitude', 'trigger_radius_m', 'exit_hysteresis_m',
        'model_fbx_path', 'model_original_name', 'model_glb_path', 'model_glb_size', 'model_status', 'model_error',
        'model_meta', 'model_converted_at', 'portrait_path', 'portrait_is_custom', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fun_facts' => 'array',
            'source_urls' => 'array',
            'model_meta' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'trigger_radius_m' => 'float',
            'exit_hysteresis_m' => 'float',
            'is_active' => 'boolean',
            'portrait_is_custom' => 'boolean',
            'model_converted_at' => 'datetime',
        ];
    }

    public function captures(): HasMany
    {
        return $this->hasMany(Capture::class);
    }

    public function captureEvents(): HasMany
    {
        return $this->hasMany(CaptureEvent::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('dex_number')->orderBy('id');
    }

    public function dexLabel(): string
    {
        return '#'.str_pad((string) $this->dex_number, 3, '0', STR_PAD_LEFT);
    }

    public function color(): string
    {
        return $this->card_color ?: '#7CC620';
    }

    public function portraitUrl(): ?string
    {
        return $this->portrait_path ? Storage::disk('public')->url($this->portrait_path).'?v='.$this->updated_at?->timestamp : null;
    }

    public function glbUrl(): ?string
    {
        return $this->model_glb_path ? Storage::disk('public')->url($this->model_glb_path).'?v='.$this->model_converted_at?->timestamp : null;
    }

    public function isModelReady(): bool
    {
        return $this->model_status === 'ready' && $this->model_glb_path;
    }
}
