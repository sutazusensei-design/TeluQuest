<?php

namespace App\Services;

use App\Models\Capture;
use App\Models\CaptureEvent;
use App\Models\Monster;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Mencatat tangkapan dari aplikasi: validasi jarak, idempoten via client_id, lalu evaluasi achievement. */
class CaptureService
{
    public function __construct(private AchievementEvaluator $achievements)
    {
    }

    /**
     * @return array{capture: Capture, is_new: bool, distance_m: float|null, achievements: \Illuminate\Support\Collection}
     */
    public function record(User $user, Monster $monster, array $data, bool $validateDistance = true): array
    {
        $lat = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $lon = isset($data['longitude']) ? (float) $data['longitude'] : null;
        $accuracy = isset($data['accuracy_m']) ? (float) $data['accuracy_m'] : null;
        $viaMock = (bool) ($data['via_mock'] ?? false);
        $at = isset($data['captured_at']) ? Carbon::parse($data['captured_at'])->setTimezone(config('app.timezone')) : now();
        if ($at->isFuture()) {
            $at = now(); // jam HP pemain bisa maju; jangan simpan waktu di masa depan
        }
        $clientId = $data['client_id'] ?? null;

        // Tangkapan simulasi (Demo Mode) hanya untuk akun presentasi, kecuali diizinkan global lewat ACCEPT_MOCK_CAPTURES
        if ($viaMock && ! $user->is_demo_tester && ! config('geoar.accept_mock_captures')) {
            throw ValidationException::withMessages(['via_mock' => 'Tangkapan dari mode simulasi hanya untuk akun demo.']);
        }

        $distance = ($lat !== null && $lon !== null) ? Geo::distance($lat, $lon, $monster->latitude, $monster->longitude) : null;
        if ($validateDistance && ! $viaMock) {
            if ($distance === null) {
                throw ValidationException::withMessages(['latitude' => 'Lokasi pemain wajib dikirim.']);
            }
            $allowed = $monster->trigger_radius_m
                + min((float) ($accuracy ?? 0), config('geoar.capture_max_accuracy_bonus_m'))
                + config('geoar.capture_tolerance_m');
            if ($distance > $allowed) {
                throw ValidationException::withMessages([
                    'latitude' => sprintf('Terlalu jauh dari %s (%.0f m, maksimum %.0f m).', $monster->mascot_name, $distance, $allowed),
                ]);
            }
        }

        return DB::transaction(function () use ($user, $monster, $lat, $lon, $accuracy, $viaMock, $at, $clientId, $distance) {
            // Kiriman ulang (aplikasi offline lalu sinkron lagi) -> tidak dihitung dua kali
            if ($clientId && CaptureEvent::where('user_id', $user->id)->where('client_id', $clientId)->exists()) {
                $capture = Capture::where('user_id', $user->id)->where('monster_id', $monster->id)->firstOrFail();

                return ['capture' => $capture, 'is_new' => false, 'distance_m' => $distance, 'achievements' => collect()];
            }

            CaptureEvent::create([
                'user_id' => $user->id, 'monster_id' => $monster->id, 'latitude' => $lat, 'longitude' => $lon,
                'via_mock' => $viaMock, 'captured_at' => $at, 'client_id' => $clientId,
            ]);

            $capture = Capture::where('user_id', $user->id)->where('monster_id', $monster->id)->lockForUpdate()->first();
            $isNew = ! $capture;
            if ($isNew) {
                $capture = Capture::create([
                    'user_id' => $user->id, 'monster_id' => $monster->id, 'first_captured_at' => $at, 'last_captured_at' => $at,
                    'encounter_count' => 1, 'latitude' => $lat, 'longitude' => $lon, 'accuracy_m' => $accuracy,
                    'distance_m' => $distance, 'via_mock' => $viaMock,
                ]);
            } else {
                $capture->encounter_count++;
                if ($at->gt($capture->last_captured_at)) {
                    $capture->last_captured_at = $at;
                }
                if ($at->lt($capture->first_captured_at)) {
                    $capture->first_captured_at = $at;
                }
                $capture->save();
            }

            $user->forceFill(['last_active_at' => now()])->save();

            return [
                'capture' => $capture,
                'is_new' => $isNew,
                'distance_m' => $distance,
                'achievements' => $this->achievements->evaluate($user),
            ];
        });
    }
}
