<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed
     *  - Admin awal + konten asli dari proyek Unity (monster, bingkai/stiker) + achievement & pengumuman contoh.
     *  - DemoPlayerSeeder: pemain & tangkapan tiruan untuk presentasi. Lewati dengan SEED_DEMO=false di .env.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            ContentSeeder::class,
            AchievementSeeder::class,
            AnnouncementSeeder::class,
            DemoTesterSeeder::class,
        ]);

        if (filter_var(env('SEED_DEMO', true), FILTER_VALIDATE_BOOLEAN)) {
            $this->call([DemoPlayerSeeder::class, PlayerAccountSeeder::class]);
        }
    }
}
