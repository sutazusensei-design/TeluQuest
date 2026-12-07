<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Menjalankan Blender (mode background) untuk mengubah FBX -> GLB dan merender potret transparan.
 * Script: resources/blender/convert_fbx.py
 */
class ModelConverter
{
    /**
     * @return array{meshes:int, vertices:int, size_m:array, engine:string}
     */
    public function convert(string $fbxAbsPath, string $glbAbsPath, string $portraitAbsPath): array
    {
        if (! is_file($fbxAbsPath)) {
            throw new RuntimeException('File FBX tidak ditemukan.');
        }

        @mkdir(dirname($glbAbsPath), 0775, true);
        @mkdir(dirname($portraitAbsPath), 0775, true);

        $result = Process::timeout(config('geoar.blender_timeout'))->run([
            config('geoar.blender_path'),
            '--background',
            '--factory-startup',
            '--python', resource_path('blender/convert_fbx.py'),
            '--',
            $fbxAbsPath,
            $glbAbsPath,
            $portraitAbsPath,
            (string) config('geoar.portrait_size'),
        ]);

        $line = collect(preg_split('/\r?\n/', $result->output()))->first(fn ($l) => str_starts_with($l, 'GEOAR_RESULT '));
        $data = $line ? json_decode(substr($line, strlen('GEOAR_RESULT ')), true) : null;

        if (! $data) {
            $tail = trim(mb_substr($result->errorOutput() ?: $result->output(), -600));
            throw new RuntimeException('Blender tidak memberi hasil. Periksa BLENDER_PATH di .env. '.$tail);
        }

        if (! ($data['ok'] ?? false)) {
            throw new RuntimeException('Konversi gagal: '.($data['error'] ?? 'tidak diketahui'));
        }

        return $data;
    }
}
