<?php

namespace Database\Seeders;

use App\Models\Monster;
use App\Models\User;
use App\Services\CaptureService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Akun uji untuk login di aplikasi Unity (email + kata sandi).
 * Semua memakai kata sandi yang sama: PLAYER_DEMO_PASSWORD (default "teluquest123").
 */
class PlayerAccountSeeder extends Seeder
{
    public const ACCOUNTS = [
        // email, nama, jumlah monster yang sudah ditangkap
        ['rani@teluquest.test', 'Rani Pratama', 7],
        ['dimas@teluquest.test', 'Dimas Saputra', 3],
        ['baru@teluquest.test', 'Pemain Baru', 0],
    ];

    public function run(): void
    {
        $password = env('PLAYER_DEMO_PASSWORD', 'teluquest123');
        $monsters = Monster::active()->ordered()->get();
        $captures = app(CaptureService::class);

        foreach (self::ACCOUNTS as [$email, $name, $count]) {
            $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'status' => 'active']);
            $user->forceFill(['password' => $password, 'created_at' => now()->subDays(12)])->save();

            if ($user->captures()->exists()) {
                continue;
            }

            foreach ($monsters->take($count) as $i => $m) {
                $captures->record($user, $m, [
                    'latitude' => $m->latitude, 'longitude' => $m->longitude, 'accuracy_m' => 6,
                    'captured_at' => now()->subDays(10 - $i)->setTime(10 + $i % 6, 15)->toIso8601String(),
                    'client_id' => (string) Str::uuid(),
                ], validateDistance: false);
            }
        }

        // Akun demo tiruan lainnya juga bisa dipakai login dengan kata sandi yang sama
        User::where('email', 'like', '%@student.teluquest.test')->whereNull('password')
            ->each(fn (User $u) => $u->forceFill(['password' => $password])->save());
    }
}
