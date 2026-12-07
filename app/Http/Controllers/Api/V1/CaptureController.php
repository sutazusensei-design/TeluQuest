<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AchievementResource;
use App\Http\Resources\CaptureResource;
use App\Models\Monster;
use App\Services\CaptureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Koleksi (Monster Dex)
 */
class CaptureController extends Controller
{
    /**
     * Koleksi saya
     *
     * Semua monster yang sudah pernah ditangkap pemain.
     *
     * @response 200 {"data":[{"monster_id":4,"poi_id":"poi_tult_fif_08","first_captured_at":"2026-12-07T10:15:00+07:00","last_captured_at":"2026-12-07T12:01:00+07:00","encounter_count":2}]}
     */
    public function index(Request $request): JsonResponse
    {
        $captures = $request->user()->captures()->with('monster')->orderBy('first_captured_at')->get();

        return response()->json(['data' => CaptureResource::collection($captures)]);
    }

    /**
     * Catat tangkapan
     *
     * Dipanggil saat monster muncul di Mode AR. Server memeriksa jarak pemain ke titik monster
     * (radius + akurasi GPS + toleransi). Kirim `client_id` unik per pertemuan agar kiriman ulang
     * (mis. setelah offline) tidak dihitung dua kali.
     *
     * @bodyParam poi_id string required ID POI monster (dari daftar monster). Example: poi_tult_fif_08
     * @bodyParam latitude number required Lintang pemain. Example: -6.968950
     * @bodyParam longitude number required Bujur pemain. Example: 107.628100
     * @bodyParam accuracy_m number Akurasi GPS (meter). Example: 8
     * @bodyParam via_mock boolean Tangkapan dari mode demo/simulasi. Example: false
     * @bodyParam captured_at string Waktu tangkap ISO-8601 (untuk sinkron offline). Example: 2026-12-07T10:15:00+07:00
     * @bodyParam client_id string ID unik pertemuan dari aplikasi. Example: 3f2a9c1e-9b7d-4c1a-a1f0-1d2e3f4a5b6c
     * @response 201 {"is_new":true,"distance_m":3.2,"capture":{"monster_id":4,"poi_id":"poi_tult_fif_08","first_captured_at":"2026-12-07T10:15:00+07:00","last_captured_at":"2026-12-07T10:15:00+07:00","encounter_count":1},"new_achievements":[{"code":"first_catch","name":"Langkah Pertama","description":"Tangkap monster pertamamu.","icon":"flag","color":"#7CC620","points":10,"requirement":"Tangkap 1 monster berbeda","unlocked":true,"unlocked_at":"2026-12-07T10:15:00+07:00"}]}
     * @response 422 {"message":"Terlalu jauh dari Kibo (240 m, maksimum 63 m).","errors":{"latitude":["Terlalu jauh dari Kibo (240 m, maksimum 63 m)."]}}
     */
    public function store(Request $request, CaptureService $service): JsonResponse
    {
        $data = $request->validate([
            'poi_id' => ['required', 'string'],
            'latitude' => ['required_unless:via_mock,true', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_unless:via_mock,true', 'nullable', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'via_mock' => ['nullable', 'boolean'],
            'captured_at' => ['nullable', 'date'],
            'client_id' => ['nullable', 'string', 'max:64'],
        ]);

        $monster = Monster::active()->where('poi_id', $data['poi_id'])->first();
        abort_unless($monster, 404, 'Monster tidak ditemukan atau sedang nonaktif.');

        $result = $service->record($request->user(), $monster, $data);
        $result['capture']->load('monster');

        return response()->json([
            'is_new' => $result['is_new'],
            'distance_m' => $result['distance_m'] !== null ? round($result['distance_m'], 1) : null,
            'capture' => new CaptureResource($result['capture']),
            'new_achievements' => AchievementResource::collection($result['achievements']->map(function ($a) {
                $a->unlocked_at = now();

                return $a;
            })),
        ], $result['is_new'] ? 201 : 200);
    }
}
