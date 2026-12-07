<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Monster;
use Illuminate\Database\Seeder;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        $tult = Monster::where('poi_id', 'like', 'poi_tult_%')->pluck('id')->all();

        $items = [
            ['first_catch', 'Langkah Pertama', 'Temui maskot pertamamu di kampus.', 'flag', '#B8F03C', 'total_captures', ['count' => 1], 10],
            ['explorer_5', 'Penjelajah Kampus', 'Temukan 5 maskot berbeda.', 'compass', '#5CB81E', 'total_captures', ['count' => 5], 25],
            ['trio_tult', 'Trio TULT', 'Temui ketiga maskot di Gedung TULT.', 'layers', '#E36414', 'monster_set', ['monster_ids' => $tult], 30],
            ['all_faculties', 'Anak Semua Fakultas', 'Lengkapi semua maskot kategori Fakultas.', 'book', '#3FA7D6', 'category_complete', ['category' => 'Fakultas'], 40],
            ['collector', 'Kolektor Sejati', 'Lengkapi seluruh Monster Dex.', 'crown', '#F9C80E', 'total_captures', ['count' => max(1, Monster::count())], 100],
            ['photographer', 'Fotografer AR', 'Unggah 5 foto bersama maskot.', 'camera', '#F15BB5', 'photo_count', ['count' => 5], 20],
            ['regular', 'Pengunjung Setia', 'Bertemu maskot 20 kali.', 'heart', '#E5383B', 'total_encounters', ['count' => 20], 30],
        ];

        foreach ($items as $i => [$code, $name, $desc, $icon, $color, $rule, $params, $points]) {
            if ($rule === 'monster_set' && count($params['monster_ids']) < 2) {
                continue;
            }
            Achievement::updateOrCreate(['code' => $code], [
                'name' => $name, 'description' => $desc, 'icon' => $icon, 'color' => $color,
                'rule_type' => $rule, 'rule_params' => $params, 'points' => $points, 'is_active' => true, 'sort_order' => $i + 1,
            ]);
        }
    }
}
