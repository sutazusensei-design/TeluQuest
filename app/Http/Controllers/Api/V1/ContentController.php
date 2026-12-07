<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MonsterResource;
use App\Models\Announcement;
use App\Models\Decoration;
use App\Models\Monster;
use App\Services\ContentVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Konten Game
 *
 * Data yang diatur admin dari dashboard: monster, bingkai/stiker foto, dan pengumuman.
 */
class ContentController extends Controller
{
    /**
     * Versi konten
     *
     * Bandingkan dengan versi yang tersimpan di aplikasi. Jika berbeda, unduh ulang daftar monster & dekorasi.
     *
     * @unauthenticated
     * @response 200 {"version":1765090000}
     */
    public function version(): JsonResponse
    {
        return response()->json(['version' => ContentVersion::current()]);
    }

    /**
     * Daftar monster
     *
     * Semua monster aktif, urut nomor Dex. `model.url` = file GLB (muat dengan glTFast), null bila konversi belum selesai.
     *
     * @unauthenticated
     * @response 200 {"version":1765090000,"data":[{"id":4,"poi_id":"poi_tult_fif_08","dex_number":4,"mascot_name":"Kibo","location_name":"Fakultas Informatika (Gedung TULT)","category":"Fakultas","card_color":"#E36414","greeting":"Halo! Aku Kibo...","description":"Fakultas Informatika (FIF) ...","fun_facts":["Gedung TULT ..."],"latitude":-6.968946,"longitude":107.628098,"trigger_radius_m":40,"exit_hysteresis_m":5,"model":{"format":"glb","url":"http://localhost:8000/storage/monsters/4/model.glb?v=1765090000","size_bytes":515184,"updated_at":"2026-12-07T18:26:00+07:00"},"portrait_url":"http://localhost:8000/storage/monsters/4/portrait.png?v=1765090000","updated_at":"2026-12-07T18:26:00+07:00"}]}
     */
    public function monsters(): JsonResponse
    {
        return response()->json([
            'version' => ContentVersion::current(),
            'data' => MonsterResource::collection(Monster::active()->ordered()->get()),
        ]);
    }

    /**
     * Bingkai & stiker foto
     *
     * @unauthenticated
     * @response 200 {"frames":[{"id":1,"name":"Polaroid","image_url":"http://localhost:8000/storage/decorations/frame_polaroid.png","scale_mode":"sliced","border_scale":1}],"stickers":[{"id":4,"name":"Bintang","image_url":"http://localhost:8000/storage/decorations/sticker_bintang.png","default_size":260}]}
     */
    public function decorations(): JsonResponse
    {
        $items = Decoration::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        return response()->json([
            'frames' => $items->where('type', 'frame')->values()->map(fn ($d) => [
                'id' => $d->id, 'name' => $d->name, 'image_url' => $d->imageUrl(),
                'scale_mode' => $d->scale_mode, 'border_scale' => $d->border_scale,
            ]),
            'stickers' => $items->where('type', 'sticker')->values()->map(fn ($d) => [
                'id' => $d->id, 'name' => $d->name, 'image_url' => $d->imageUrl(), 'default_size' => $d->default_size,
            ]),
        ]);
    }

    /**
     * Pengumuman aktif
     *
     * Ditampilkan di Main Menu aplikasi. Yang disematkan (pinned) di urutan teratas.
     *
     * @unauthenticated
     * @response 200 {"data":[{"id":1,"title":"Event Dies Natalis","body":"Temukan maskot edisi khusus ...","kind":"event","image_url":null,"cta_label":"Lihat detail","cta_url":"https://telkomuniversity.ac.id","starts_at":"2026-12-01T00:00:00+07:00","ends_at":"2026-12-31T23:59:59+07:00","is_pinned":true}]}
     */
    public function announcements(): JsonResponse
    {
        $items = Announcement::live()->orderByDesc('is_pinned')->orderByDesc('starts_at')->orderByDesc('id')->get();

        return response()->json(['data' => $items->map(fn (Announcement $a) => [
            'id' => $a->id, 'title' => $a->title, 'body' => $a->body, 'kind' => $a->kind,
            'image_url' => $a->imageUrl(), 'cta_label' => $a->cta_label, 'cta_url' => $a->cta_url,
            'starts_at' => $a->starts_at?->toIso8601String(), 'ends_at' => $a->ends_at?->toIso8601String(),
            'is_pinned' => $a->is_pinned,
        ])]);
    }
}
