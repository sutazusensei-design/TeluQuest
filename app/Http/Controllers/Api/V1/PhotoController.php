<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AchievementResource;
use App\Http\Resources\PhotoResource;
use App\Models\Monster;
use App\Models\Photo;
use App\Services\AchievementEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * @group Foto AR
 *
 * Foto yang diambil pemain bersama maskot. Foto yang disembunyikan admin (moderasi) tidak ikut terkirim.
 */
class PhotoController extends Controller
{
    /**
     * Foto saya
     *
     * @response 200 {"data":[{"id":12,"client_id":"20261207_101500_123_ab12cd","poi_id":"poi_tult_fif_08","url":"http://localhost:8000/storage/photos/1/abc.jpg","thumb_url":"http://localhost:8000/storage/photos/1/abc_thumb.jpg","status":"visible","taken_at":"2026-12-07T10:15:00+07:00","created_at":"2026-12-07T10:16:00+07:00"}]}
     */
    public function index(Request $request): JsonResponse
    {
        $photos = $request->user()->photos()->where('status', 'visible')->with('monster')->latest('taken_at')->get();

        return response()->json(['data' => PhotoResource::collection($photos)]);
    }

    /**
     * Unggah foto
     *
     * Kirim sebagai `multipart/form-data`. Aplikasi sudah membuat thumbnail sendiri (±360 px),
     * jadi server tidak perlu mengolah gambar. `client_id` = ID foto di galeri aplikasi (unggah ulang aman).
     *
     * @bodyParam image file required Foto akhir (JPG/PNG, maks 8 MB).
     * @bodyParam thumbnail file Thumbnail (JPG/PNG, maks 1 MB).
     * @bodyParam client_id string required ID foto di aplikasi. Example: 20261207_101500_123_ab12cd
     * @bodyParam poi_id string Monster di foto. Example: poi_tult_fif_08
     * @bodyParam taken_at string Waktu foto diambil (ISO-8601). Example: 2026-12-07T10:15:00+07:00
     * @bodyParam width integer Lebar foto (px). Example: 1080
     * @bodyParam height integer Tinggi foto (px). Example: 2280
     * @response 201 {"data":{"id":12,"client_id":"20261207_101500_123_ab12cd","poi_id":"poi_tult_fif_08","url":"http://localhost:8000/storage/photos/1/abc.jpg","thumb_url":"http://localhost:8000/storage/photos/1/abc_thumb.jpg","status":"visible","taken_at":"2026-12-07T10:15:00+07:00","created_at":"2026-12-07T10:16:00+07:00"},"new_achievements":[]}
     */
    public function store(Request $request, AchievementEvaluator $achievements): JsonResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:8192'],
            'thumbnail' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:1024'],
            'client_id' => ['required', 'string', 'max:64'],
            'poi_id' => ['nullable', 'string'],
            'taken_at' => ['nullable', 'date'],
            'width' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'height' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $user = $request->user();
        $existing = $user->photos()->where('client_id', $data['client_id'])->first();
        if ($existing) {
            return response()->json(['data' => new PhotoResource($existing->load('monster')), 'new_achievements' => []]);
        }

        $dir = "photos/{$user->id}";
        $path = $request->file('image')->store($dir, 'public');
        $thumb = $request->hasFile('thumbnail') ? $request->file('thumbnail')->store($dir, 'public') : null;

        $photo = $user->photos()->create([
            'monster_id' => isset($data['poi_id']) ? Monster::withTrashed()->where('poi_id', $data['poi_id'])->value('id') : null,
            'client_id' => $data['client_id'],
            'path' => $path,
            'thumb_path' => $thumb,
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'size_bytes' => $request->file('image')->getSize(),
            'taken_at' => $data['taken_at'] ?? now(),
        ]);

        $unlocked = $achievements->evaluate($user)->map(function ($a) {
            $a->unlocked_at = now();

            return $a;
        });

        return response()->json([
            'data' => new PhotoResource($photo->load('monster')),
            'new_achievements' => AchievementResource::collection($unlocked),
        ], 201);
    }

    /**
     * Hapus foto saya
     *
     * @urlParam photo integer required ID foto. Example: 12
     * @response 200 {"message":"Foto dihapus."}
     */
    public function destroy(Request $request, Photo $photo): JsonResponse
    {
        abort_unless($photo->user_id === $request->user()->id, 404);
        Storage::disk('public')->delete(array_filter([$photo->path, $photo->thumb_path]));
        $photo->delete();

        return response()->json(['message' => 'Foto dihapus.']);
    }
}
