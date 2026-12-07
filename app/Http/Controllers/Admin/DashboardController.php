<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Capture;
use App\Models\CaptureEvent;
use App\Models\Monster;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = now()->startOfDay();
        $weekAgo = now()->subDays(7);
        $twoWeeksAgo = now()->subDays(14);

        $players = User::count();
        $newThisWeek = User::where('created_at', '>=', $weekAgo)->count();
        $newPrevWeek = User::whereBetween('created_at', [$twoWeeksAgo, $weekAgo])->count();
        $active7 = User::where('last_active_at', '>=', $weekAgo)->count();
        $activeToday = User::where('last_active_at', '>=', $today)->count();
        $events7 = CaptureEvent::where('captured_at', '>=', $weekAgo)->count();
        $eventsPrev7 = CaptureEvent::whereBetween('captured_at', [$twoWeeksAgo, $weekAgo])->count();
        $monsterCount = Monster::active()->count();

        // Grafik 30 hari: pertemuan & pemain baru per hari
        $start = now()->subDays(29)->startOfDay();
        $eventsPerDay = CaptureEvent::where('captured_at', '>=', $start)
            ->selectRaw('DATE(captured_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
        $playersPerDay = User::where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
        $labels = $events = $newPlayers = [];
        for ($i = 0; $i < 30; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $labels[] = $day->translatedFormat('j M');
            $events[] = (int) ($eventsPerDay[$key] ?? 0);
            $newPlayers[] = (int) ($playersPerDay[$key] ?? 0);
        }

        // Peringkat monster berdasarkan jumlah pemain yang sudah menangkap
        $ranking = Monster::active()->ordered()->withCount('captures')->get()->sortByDesc('captures_count')->values();

        // Distribusi kelengkapan koleksi
        $perPlayer = Capture::select('user_id', DB::raw('COUNT(*) as n'))->groupBy('user_id')->pluck('n');
        $buckets = ['Belum mulai' => max(0, $players - $perPlayer->count()), '1–25%' => 0, '26–50%' => 0, '51–99%' => 0, 'Lengkap' => 0];
        foreach ($perPlayer as $n) {
            $pct = $monsterCount ? $n / $monsterCount * 100 : 0;
            $bucket = $pct >= 100 ? 'Lengkap' : ($pct > 50 ? '51–99%' : ($pct > 25 ? '26–50%' : '1–25%'));
            $buckets[$bucket]++;
        }

        return view('admin.dashboard', [
            'stats' => compact('players', 'newThisWeek', 'active7', 'activeToday', 'events7', 'monsterCount'),
            'trendPlayers' => $this->trend($newThisWeek, $newPrevWeek),
            'trendEvents' => $this->trend($events7, $eventsPrev7),
            'totalCaptures' => Capture::count(),
            'totalPhotos' => Photo::count(),
            'photos24h' => Photo::where('created_at', '>=', now()->subDay())->count(),
            'chart' => ['labels' => $labels, 'series' => [
                ['label' => 'Monster ditemui', 'data' => $events],
                ['label' => 'Pemain baru', 'data' => $newPlayers],
            ]],
            'ranking' => $ranking,
            'buckets' => $buckets,
            'recent' => CaptureEvent::with(['user', 'monster'])->latest('captured_at')->limit(7)->get(),
            'latestPhotos' => Photo::with(['user', 'monster'])->latest()->limit(6)->get(),
            'failedModels' => Monster::where('model_status', 'failed')->get(),
        ]);
    }

    private function trend(int $now, int $before): ?int
    {
        if ($before === 0) {
            return $now > 0 ? 100 : null;
        }

        return (int) round(($now - $before) / $before * 100);
    }
}
