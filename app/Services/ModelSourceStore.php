<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Menyimpan sumber model 3D monster ke storage/app/public/monsters/{id}/source/:
 *  - .fbx  -> disimpan apa adanya (tekstur harus tertanam di FBX)
 *  - .zip  -> diekstrak (FBX + folder tekstur), lalu FBX pertama dipakai sebagai model utama.
 * Ekstraksi ZIP aman: hanya ekstensi model/gambar, tanpa path traversal, dengan batas ukuran & jumlah file.
 */
class ModelSourceStore
{
    private const ALLOWED = ['fbx', 'png', 'jpg', 'jpeg', 'tga', 'tif', 'tiff', 'bmp', 'psd', 'exr', 'hdr', 'webp'];
    private const MAX_FILES = 200;
    private const MAX_TOTAL_BYTES = 250 * 1024 * 1024;

    /** @return string path FBX utama, relatif terhadap disk public */
    public function store(UploadedFile $file, int $monsterId): string
    {
        $disk = Storage::disk('public');
        $dir = "monsters/{$monsterId}/source";
        $disk->deleteDirectory($dir);
        $disk->makeDirectory($dir);

        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'fbx') {
            return $file->storeAs($dir, $this->safeName($file->getClientOriginalName()), 'public');
        }

        if ($ext !== 'zip') {
            throw new RuntimeException('Format tidak didukung. Gunakan .fbx atau .zip.');
        }

        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            throw new RuntimeException('File ZIP tidak bisa dibuka.');
        }

        $root = $disk->path($dir);
        $total = 0;
        $count = 0;
        $fbx = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = str_replace('\\', '/', $stat['name']);
            if (str_ends_with($name, '/') || str_starts_with(basename($name), '.') || str_contains($name, '__MACOSX')) {
                continue;
            }

            $entryExt = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (! in_array($entryExt, self::ALLOWED, true)) {
                continue;
            }

            // Cegah path traversal: buang ".." & path absolut, rapikan setiap segmen
            $segments = array_values(array_filter(explode('/', $name), fn ($s) => $s !== '' && $s !== '.' && $s !== '..'));
            $segments = array_map(fn ($s) => $this->safeName($s), $segments);
            if (! $segments) {
                continue;
            }
            $relative = implode('/', $segments);

            $total += $stat['size'];
            if (++$count > self::MAX_FILES || $total > self::MAX_TOTAL_BYTES) {
                $zip->close();
                throw new RuntimeException('Isi ZIP terlalu besar (maks. '.self::MAX_FILES.' file / 250 MB).');
            }

            $target = $root.'/'.$relative;
            @mkdir(dirname($target), 0775, true);
            $in = $zip->getStream($stat['name']);
            $out = fopen($target, 'wb');
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);

            if ($entryExt === 'fbx' && ($fbx === null || substr_count($relative, '/') < substr_count($fbx, '/'))) {
                $fbx = $relative; // pilih FBX yang paling dekat ke akar ZIP
            }
        }
        $zip->close();

        if (! $fbx) {
            $disk->deleteDirectory($dir);
            throw new RuntimeException('ZIP tidak berisi file .fbx.');
        }

        return "{$dir}/{$fbx}";
    }

    private function safeName(string $name): string
    {
        $name = preg_replace('/[^\w.\- ]+/u', '_', basename($name)) ?: 'file';

        return mb_substr($name, 0, 120);
    }
}
