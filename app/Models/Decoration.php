<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Bingkai & stiker untuk fitur hias foto di aplikasi. */
class Decoration extends Model
{
    protected $fillable = ['type', 'name', 'image_path', 'scale_mode', 'border_scale', 'default_size', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'border_scale' => 'float', 'default_size' => 'float'];
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path).'?v='.$this->updated_at?->timestamp;
    }
}
