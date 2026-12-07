<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyegarkan tanggal data DEMO agar dashboard terlihat "hidup" pada hari presentasi.
 *
 * Data tiruan dari DemoPlayerSeeder dibuat relatif terhadap waktu seeding. Beberapa minggu kemudian,
 * kartu "7 hari" bisa menjadi 0. Perintah ini menggeser SEMUA tanggal milik akun demo (email *.test)
 * maju dengan selisih yang sama, sehingga pola aktivitas tetap utuh.
 *
 * Yang tidak tersentuh: pemain sungguhan (email selain .test), monster, dekorasi, dan pengumuman.
 *   - Akun tiruan (@student.teluquest.test) menentukan besar pergeseran: aktivitas terakhir mereka dibuat jadi "baru saja".
 *   - Akun login demo (rani/dimas/baru@teluquest.test) ikut digeser, tapi tidak pernah melewati waktu sekarang
 *     (tangkapan yang baru dimainkan saat latihan tetap di tanggal aslinya).
 */
class DemoRefresh extends Command
{
    protected $signature = 'demo:refresh
        {--dry-run : Tampilkan rencana tanpa mengubah data}
        {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Geser tanggal data pemain demo (*.test) supaya statistik dashboard terlihat baru';

    /** Tabel => [kolom pemilik, kolom-kolom tanggal]. */
    private const TABLES = [
        'users' => ['id', ['created_at', 'updated_at', 'last_active_at', 'suspended_at', 'email_verified_at']],
        'captures' => ['user_id', ['first_captured_at', 'last_captured_at', 'created_at', 'updated_at']],
        'capture_events' => ['user_id', ['captured_at', 'created_at', 'updated_at']],
        'photos' => ['user_id', ['taken_at', 'moderated_at', 'created_at', 'updated_at']],
        'achievement_user' => ['user_id', ['unlocked_at', 'created_at', 'updated_at']],
    ];

    public function handle(): int
    {
        $simulated = User::where('email', 'like', '%@student.teluquest.test')->pluck('id');
        $demo = User::where('email', 'like', '%.test')->pluck('id');
        if ($simulated->isEmpty()) {
            $this->warn('Tidak ada pemain demo (@student.teluquest.test). Jalankan: php artisan db:seed');

            return self::FAILURE;
        }

        $latest = collect([
            DB::table('capture_events')->whereIn('user_id', $simulated)->max('captured_at'),
            DB::table('users')->whereIn('id', $simulated)->max('last_active_at'),
        ])->filter()->map(fn ($v) => Carbon::parse($v))->max();

        if (! $latest) {
            $this->warn('Pemain demo belum punya aktivitas.');

            return self::FAILURE;
        }

        $now = now();
        // Aktivitas terakhir menjadi ~20 menit lalu
        $shift = (int) $latest->diffInSeconds($now->copy()->subMinutes(20), false);
        if ($shift < 3600) {
            $this->info('Data demo sudah baru (aktivitas terakhir '.$latest->diffForHumans().'). Tidak ada yang diubah.');

            return self::SUCCESS;
        }

        $days = round($shift / 86400, 1);
        $this->line("Aktivitas demo terakhir: {$latest->translatedFormat('j M Y H:i')} ({$latest->diffForHumans()})");
        $this->line("Semua tanggal milik {$demo->count()} akun demo akan digeser maju {$days} hari.");

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }
        if (! $this->option('force') && ! $this->confirm('Lanjutkan?', true)) {
            return self::FAILURE;
        }

        $simulatedSet = array_flip($simulated->all());
        $total = 0;

        DB::transaction(function () use ($demo, $simulatedSet, $shift, $now, &$total) {
            foreach (self::TABLES as $table => [$owner, $columns]) {
                $columns = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
                $key = Schema::hasColumn($table, 'id') ? 'id' : null;
                if (! $columns || ! $key) {
                    continue;
                }

                DB::table($table)->whereIn($owner, $demo)->orderBy($key)
                    ->chunk(500, function ($rows) use ($table, $owner, $columns, $key, $simulatedSet, $shift, $now, &$total) {
                        foreach ($rows as $row) {
                            $capAtNow = ! isset($simulatedSet[$row->{$owner}]);
                            $changes = [];
                            foreach ($columns as $col) {
                                if ($row->{$col} === null) {
                                    continue;
                                }
                                $old = Carbon::parse($row->{$col});
                                $new = $old->copy()->addSeconds($shift);
                                if ($capAtNow && $new->greaterThan($now)) {
                                    $new = $old->greaterThan($now) ? $old : $now->copy();
                                }
                                $changes[$col] = $new->format('Y-m-d H:i:s');
                            }
                            if ($changes) {
                                DB::table($table)->where($key, $row->{$key})->update($changes);
                                $total++;
                            }
                        }
                    });
            }
        });

        $this->info("Selesai: {$total} baris digeser. Dashboard sekarang menampilkan aktivitas demo terbaru.");

        return self::SUCCESS;
    }
}
