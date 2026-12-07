<?php

namespace App\Jobs;

use App\Models\Monster;
use App\Services\ModelConverter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Antrian konversi FBX -> GLB (+ potret) untuk satu monster. */
class ConvertMonsterModel implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 600;

    public function __construct(public int $monsterId)
    {
    }

    public function handle(ModelConverter $converter): void
    {
        $monster = Monster::withTrashed()->find($this->monsterId);
        if (! $monster || ! $monster->model_fbx_path) {
            return;
        }

        $monster->forceFill(['model_status' => 'processing', 'model_error' => null])->save();

        $disk = Storage::disk('public');
        $dir = "monsters/{$monster->id}";
        $glbRel = "{$dir}/model.glb";
        $portraitRel = $monster->portrait_is_custom ? "{$dir}/portrait-auto.png" : "{$dir}/portrait.png";

        try {
            $meta = $converter->convert($disk->path($monster->model_fbx_path), $disk->path($glbRel), $disk->path($portraitRel));

            $monster->forceFill([
                'model_glb_path' => $glbRel,
                'model_glb_size' => $disk->size($glbRel),
                'model_status' => 'ready',
                'model_meta' => $meta,
                'model_converted_at' => now(),
                'portrait_path' => $monster->portrait_is_custom ? $monster->portrait_path : $portraitRel,
            ])->save();
        } catch (Throwable $e) {
            $monster->forceFill(['model_status' => 'failed', 'model_error' => mb_substr($e->getMessage(), 0, 1000)])->save();
        }
    }
}
