<?php

namespace Database\Seeders;

use App\Models\Monster;
use App\Models\Photo;
use App\Models\User;
use App\Services\AchievementEvaluator;
use App\Services\CaptureService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data TIRUAN untuk presentasi dashboard: pemain dengan tangkapan & foto yang realistis
 * (lokasi di sekitar titik monster, jam kuliah, popularitas monster berbeda-beda).
 * Email memakai domain .test agar jelas bukan akun sungguhan.
 */
class DemoPlayerSeeder extends Seeder
{
    private const FIRST = ['Rani', 'Dimas', 'Aulia', 'Fajar', 'Nadia', 'Bima', 'Salsa', 'Rizky', 'Putri', 'Galih', 'Intan', 'Yoga', 'Citra', 'Hafiz', 'Laras',
        'Andre', 'Tiara', 'Fikri', 'Dewi', 'Arya', 'Nisa', 'Reza', 'Ayu', 'Kevin', 'Mega', 'Ilham', 'Sekar', 'Farhan', 'Vina', 'Rafi', 'Zahra', 'Bayu', 'Keisha', 'Naufal', 'Alya', 'Gilang'];
    private const LAST = ['Pratama', 'Putri', 'Saputra', 'Wulandari', 'Nugroho', 'Lestari', 'Ramadhan', 'Permata', 'Hidayat', 'Anggraini', 'Kusuma', 'Maharani', 'Siregar', 'Firmansyah'];

    public function run(): void
    {
        mt_srand(2026);
        $monsters = Monster::active()->ordered()->get();
        if ($monsters->isEmpty()) {
            return;
        }

        // Popularitas berbeda: lokasi ramai (perpustakaan, danau, TULT) lebih sering ditemukan
        $weights = $monsters->mapWithKeys(fn (Monster $m) => [$m->id => match (true) {
            str_contains($m->poi_id, 'open_library') => 9,
            str_contains($m->poi_id, 'situ') => 8,
            str_contains($m->poi_id, 'tult_fif') => 8,
            str_contains($m->poi_id, 'tult') => 6,
            str_contains($m->poi_id, 'feb') => 6,
            str_contains($m->poi_id, 'puti') => 3,
            default => 4,
        }]);

        $captures = app(CaptureService::class);
        $evaluator = app(AchievementEvaluator::class);
        $disk = Storage::disk('public');

        foreach (array_slice(self::FIRST, 0, 34) as $i => $first) {
            $name = $first.' '.self::LAST[$i % count(self::LAST)];
            $joined = now()->subDays(mt_rand(0, 44))->setTime(mt_rand(7, 21), mt_rand(0, 59));
            if ($joined->isFuture()) {
                $joined = now()->subHours(mt_rand(1, 6));
            }
            $user = User::updateOrCreate(['email' => Str::slug($name, '.').'@student.teluquest.test'], [
                'name' => $name,
                'google_id' => 'demo-'.Str::uuid(),
                'status' => 'active',
            ]);
            $user->forceFill(['created_at' => $joined])->save();

            // Jumlah monster: sebagian besar 1-6, sedikit yang lengkap
            $target = match (true) {
                $i < 3 => $monsters->count(),
                $i % 7 === 0 => 0,
                default => mt_rand(1, min(7, $monsters->count())),
            };
            $chosen = $this->weightedPick($monsters, $weights->all(), $target);

            $last = $joined->copy();
            foreach ($chosen as $m) {
                $visits = mt_rand(1, 3);
                for ($v = 0; $v < $visits; $v++) {
                    $at = $joined->copy()->addHours(mt_rand(1, max(2, (int) $joined->diffInHours(now()))));
                    $at->setTime($this->classHour(), mt_rand(0, 59));
                    if ($at->isFuture()) {
                        $at = now()->subMinutes(mt_rand(5, 300));
                    }
                    [$lat, $lng] = $this->jitter($m->latitude, $m->longitude, $m->trigger_radius_m * 0.8);
                    $captures->record($user, $m, [
                        'latitude' => $lat, 'longitude' => $lng, 'accuracy_m' => mt_rand(4, 18),
                        'via_mock' => mt_rand(1, 12) === 1, 'captured_at' => $at->toIso8601String(),
                        'client_id' => (string) Str::uuid(),
                    ], validateDistance: false);
                    if ($at->gt($last)) {
                        $last = $at->copy();
                    }
                }

                // Sebagian pemain berfoto dengan maskot (gambar contoh = potret monster)
                if ($m->portrait_path && mt_rand(1, 3) === 1) {
                    $path = "photos/{$user->id}/demo-{$m->poi_id}.png";
                    $disk->put($path, $disk->get($m->portrait_path));
                    Photo::updateOrCreate(['user_id' => $user->id, 'client_id' => 'demo-'.$m->poi_id], [
                        'monster_id' => $m->id, 'path' => $path, 'thumb_path' => $path, 'taken_at' => $last,
                        'status' => mt_rand(1, 15) === 1 ? 'hidden' : 'visible',
                    ]);
                }
            }

            $evaluator->evaluate($user);
            $user->forceFill(['last_active_at' => $chosen ? $last : $joined])->save();
        }

        // Dua contoh akun disuspend
        User::where('email', 'like', '%@student.teluquest.test')->orderByDesc('id')->limit(2)->get()
            ->each(fn (User $u, $k) => $u->forceFill([
                'status' => 'suspended', 'suspended_at' => now()->subDays($k + 1),
                'suspended_reason' => $k === 0 ? 'Terdeteksi memakai aplikasi pemalsu lokasi GPS' : 'Mengunggah foto tidak pantas berulang kali',
            ])->save());
    }

    private function weightedPick($monsters, array $weights, int $n): array
    {
        $pool = $monsters->keyBy('id')->all();
        $picked = [];
        while (count($picked) < $n && $pool) {
            $total = array_sum(array_intersect_key($weights, $pool));
            $r = mt_rand(1, $total);
            foreach ($pool as $id => $m) {
                $r -= $weights[$id];
                if ($r <= 0) {
                    $picked[] = $m;
                    unset($pool[$id]);
                    break;
                }
            }
        }

        return $picked;
    }

    /** Jam ramai: istirahat siang & sore. */
    private function classHour(): int
    {
        $hours = [7, 8, 9, 10, 11, 12, 12, 12, 13, 13, 14, 15, 15, 16, 16, 16, 17, 17, 18, 19];

        return $hours[array_rand($hours)];
    }

    private function jitter(float $lat, float $lng, float $meters): array
    {
        $r = $meters * sqrt(mt_rand() / mt_getrandmax());
        $t = mt_rand() / mt_getrandmax() * 2 * M_PI;

        return [$lat + ($r * cos($t)) / 111320, $lng + ($r * sin($t)) / (111320 * cos(deg2rad($lat)))];
    }
}
