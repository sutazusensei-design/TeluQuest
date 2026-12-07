<?php

namespace Database\Seeders;

use App\Models\Announcement;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        Announcement::updateOrCreate(['title' => 'Selamat datang di TeluQuest'], [
            'body' => 'Jelajahi kampus Telkom University, temukan 10 maskot di setiap gedung, dan lengkapi Monster Dex-mu. Jangan lupa foto bareng maskotnya!',
            'kind' => 'info', 'is_pinned' => true, 'is_active' => true, 'starts_at' => now()->subDays(30),
        ]);
        Announcement::updateOrCreate(['title' => 'Minggu Eksplorasi TULT'], [
            'body' => 'Selama minggu ini, temui Kibo, Volta, dan Gerigi di Gedung TULT untuk membuka achievement Trio TULT.',
            'kind' => 'event', 'is_pinned' => false, 'is_active' => true,
            'starts_at' => now()->subDays(2), 'ends_at' => now()->addDays(5),
            'cta_label' => 'Lihat lokasi', 'cta_url' => 'https://telkomuniversity.ac.id',
        ]);
        Announcement::updateOrCreate(['title' => 'Maskot baru segera hadir'], [
            'body' => 'Maskot edisi Dies Natalis akan muncul di Convention Hall. Nantikan tanggalnya!',
            'kind' => 'update', 'is_active' => true, 'starts_at' => now()->addDays(10),
        ]);
    }
}
