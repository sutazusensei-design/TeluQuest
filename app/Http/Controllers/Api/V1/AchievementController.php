<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AchievementResource;
use App\Models\Achievement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Achievement
 */
class AchievementController extends Controller
{
    /**
     * Daftar achievement
     *
     * Semua achievement aktif beserta status terbuka/terkunci untuk pemain ini.
     *
     * @response 200 {"points":30,"data":[{"code":"first_catch","name":"Langkah Pertama","description":"Tangkap monster pertamamu.","icon":"flag","color":"#7CC620","points":10,"requirement":"Tangkap 1 monster berbeda","unlocked":true,"unlocked_at":"2026-12-07T10:15:00+07:00"}]}
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $owned = $user->achievements()->get()->keyBy('id');
        $all = Achievement::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(function (Achievement $a) use ($owned) {
                $a->unlocked_at = $owned->has($a->id) ? $owned[$a->id]->pivot->unlocked_at : null;
                if (! $owned->has($a->id)) {
                    unset($a->unlocked_at);
                }

                return $a;
            });

        return response()->json([
            'points' => (int) $owned->sum('points'),
            'data' => AchievementResource::collection($all),
        ]);
    }
}
