<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 3 akun khusus presentasi dengan "Demo Mode" (fitur tersembunyi dari akun biasa):
 * pilih monster mana pun lalu munculkan langsung di ruangan, tanpa harus berada di lokasi kampus.
 *
 * Kata sandi: DEMO_TESTER_PASSWORD (.env / Railway Variables). Seeder ini aman dijalankan berulang
 * (dijalankan setiap server start di Railway), sehingga mengganti variabel = mengganti sandi.
 */
class DemoTesterSeeder extends Seeder
{
    public const ACCOUNTS = [
        ['presenter1@teluquest.test', 'Presenter Demo 1'],
        ['presenter2@teluquest.test', 'Presenter Demo 2'],
        ['presenter3@teluquest.test', 'Presenter Demo 3'],
    ];

    public function run(): void
    {
        $password = env('DEMO_TESTER_PASSWORD', 'teluquest-demo');

        foreach (self::ACCOUNTS as [$email, $name]) {
            $user = User::firstOrNew(['email' => $email]);
            if (! $user->exists) {
                $user->name = $name;
                $user->status = 'active';
            }
            $user->password = $password;
            $user->forceFill(['is_demo_tester' => true])->save();
        }
    }
}
