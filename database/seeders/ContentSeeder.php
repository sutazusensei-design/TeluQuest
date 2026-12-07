<?php

namespace Database\Seeders;

use App\Jobs\ConvertMonsterModel;
use App\Models\Decoration;
use App\Models\Monster;
use App\Services\ModelSourceStore;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Konten asli dari proyek Unity (diekspor ke database/seeders/data):
 * 10 monster + FBX + potret, serta bingkai & stiker foto.
 * Bila data/glb/{poi_id}.glb ada, model langsung siap; jika tidak, FBX masuk antrean konversi
 * -> jalankan `php artisan queue:work` (atau `composer dev`).
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $data = __DIR__.'/data';
        $disk = Storage::disk('public');

        foreach (json_decode(file_get_contents("{$data}/monsters.json"), true) as $i => $m) {
            $monster = Monster::updateOrCreate(['poi_id' => $m['poi_id']], [
                'dex_number' => $i + 1,
                'mascot_name' => $m['mascot_name'],
                'location_name' => $m['location_name'],
                'category' => $m['category'] ?: 'Fakultas',
                'card_color' => $m['card_color'],
                'greeting' => $m['greeting'],
                'description' => $m['description'],
                'fun_facts' => $m['fun_facts'],
                'source_urls' => $m['source_urls'],
                'latitude' => $m['latitude'],
                'longitude' => $m['longitude'],
                'trigger_radius_m' => $m['trigger_radius_m'],
                'exit_hysteresis_m' => $m['exit_hysteresis_m'],
                'is_active' => true,
            ]);

            $dir = "monsters/{$monster->id}";
            if ($m['portrait_file'] && is_file("{$data}/portraits/{$m['portrait_file']}")) {
                $disk->put("{$dir}/portrait.png", file_get_contents("{$data}/portraits/{$m['portrait_file']}"));
                $monster->portrait_path = "{$dir}/portrait.png";
            }
            if ($m['model_file'] && is_file("{$data}/models/{$m['model_file']}")) {
                // ZIP berisi FBX + folder Textures, diproses sama seperti unggahan dari dashboard
                $upload = new UploadedFile("{$data}/models/{$m['model_file']}", $m['model_file'], null, null, true);
                $monster->fill([
                    'model_fbx_path' => app(ModelSourceStore::class)->store($upload, $monster->id),
                    'model_original_name' => $m['fbx_source'],
                    'model_status' => 'queued',
                ]);
            }
            // GLB hasil konversi yang sudah ikut di repo: langsung siap, tanpa Blender (server deploy lebih ringan)
            $glb = "{$data}/glb/{$m['poi_id']}.glb";
            if ($monster->model_status === 'queued' && is_file($glb)) {
                $disk->put("{$dir}/model.glb", file_get_contents($glb));
                $monster->fill([
                    'model_glb_path' => "{$dir}/model.glb",
                    'model_glb_size' => filesize($glb),
                    'model_status' => 'ready',
                    'model_converted_at' => now(),
                ]);
            }
            $monster->save();

            if ($monster->model_status === 'queued') {
                ConvertMonsterModel::dispatch($monster->id);
            }
        }

        foreach (json_decode(file_get_contents("{$data}/decorations.json"), true) as $i => $d) {
            $path = "decorations/{$d['file']}";
            $disk->put($path, file_get_contents("{$data}/decorations/{$d['file']}"));
            Decoration::updateOrCreate(['type' => $d['type'], 'name' => $d['name']], [
                'image_path' => $path,
                'scale_mode' => $d['scale_mode'],
                'border_scale' => $d['border_scale'],
                'default_size' => $d['default_size'],
                'sort_order' => $i + 1,
                'is_active' => true,
            ]);
        }
    }
}
