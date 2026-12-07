<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * URL file publik (model GLB, potret, foto) mengikuti alamat yang dipakai klien.
 * Contoh: HP mengakses http://192.168.1.10:8000 -> URL model juga memakai 192.168.1.10,
 * bukan APP_URL (127.0.0.1) yang tidak bisa dijangkau HP.
 */
class UseRequestHostForFiles
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['filesystems.disks.public.url' => $request->getSchemeAndHttpHost().'/storage']);
        Storage::forgetDisk('public');

        return $next($request);
    }
}
