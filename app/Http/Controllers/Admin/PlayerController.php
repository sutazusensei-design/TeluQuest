<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Monster;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlayerController extends Controller
{
    private const SORTS = [
        'recent' => ['last_active_at', 'desc'],
        'newest' => ['created_at', 'desc'],
        'captures' => ['captures_count', 'desc'],
        'photos' => ['photos_count', 'desc'],
        'name' => ['name', 'asc'],
    ];

    public function index(Request $request): View
    {
        $sort = array_key_exists($request->input('sort'), self::SORTS) ? $request->input('sort') : 'recent';
        [$col, $dir] = self::SORTS[$sort];

        $players = $this->query($request)
            ->orderBy($col, $dir)->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('admin.players.index', [
            'players' => $players,
            'sort' => $sort,
            'monsterTotal' => max(1, Monster::active()->count()),
            'counts' => [
                'all' => User::count(),
                'active' => User::where('status', 'active')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
            ],
        ]);
    }

    public function show(User $player): View
    {
        $player->loadCount(['captures', 'photos', 'achievements']);
        $captures = $player->captures()->with('monster')->get()->keyBy('monster_id');

        return view('admin.players.show', [
            'player' => $player,
            'monsters' => Monster::active()->ordered()->get(),
            'captures' => $captures,
            'encounters' => (int) $captures->sum('encounter_count'),
            'points' => (int) $player->achievements()->sum('points'),
            'achievements' => Achievement::orderBy('sort_order')->get(),
            'unlocked' => $player->achievements()->get()->keyBy('id'),
            'timeline' => $player->captureEvents()->with('monster')->latest('captured_at')->limit(15)->get(),
            'photos' => $player->photos()->with('monster')->latest()->limit(12)->get(),
            'mapPoints' => $captures->filter(fn ($c) => $c->latitude)->map(fn ($c) => [
                'lat' => $c->latitude, 'lng' => $c->longitude, 'radius' => 4, 'color' => $c->monster->color(),
                'name' => $c->monster->mascot_name, 'location' => $c->first_captured_at->translatedFormat('j M Y, H:i'),
                'dex' => (string) $c->monster->dex_number,
            ])->values(),
        ]);
    }

    public function suspend(Request $request, User $player): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']], [], ['reason' => 'alasan']);
        $player->forceFill(['status' => 'suspended', 'suspended_reason' => $data['reason'], 'suspended_at' => now()])->save();
        $player->tokens()->delete(); // keluar paksa dari aplikasi

        return back()->with('status', "Akun {$player->name} disuspend.");
    }

    public function unsuspend(User $player): RedirectResponse
    {
        $player->forceFill(['status' => 'active', 'suspended_reason' => null, 'suspended_at' => null])->save();

        return back()->with('status', "Akun {$player->name} aktif kembali.");
    }

    public function resetCollection(User $player): RedirectResponse
    {
        DB::transaction(function () use ($player) {
            $player->captures()->delete();
            $player->captureEvents()->delete();
            $player->achievements()->detach();
        });

        return back()->with('status', "Koleksi & achievement {$player->name} dikosongkan.");
    }

    public function destroy(User $player): RedirectResponse
    {
        Storage::disk('public')->deleteDirectory("photos/{$player->id}");
        $name = $player->name;
        $player->tokens()->delete();
        $player->delete(); // tangkapan, foto, achievement ikut terhapus (cascade)

        return redirect()->route('admin.players.index')->with('status', "Akun {$name} beserta seluruh datanya dihapus.");
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->query($request)->orderBy('id')->get();
        $total = max(1, Monster::active()->count());

        return response()->streamDownload(function () use ($rows, $total) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['ID', 'Nama', 'Email', 'Status', 'Monster', 'Kelengkapan (%)', 'Pertemuan', 'Foto', 'Achievement', 'Daftar', 'Terakhir aktif']);
            foreach ($rows as $u) {
                fputcsv($out, [
                    $u->id, $u->name, $u->email, $u->status, $u->captures_count, round($u->captures_count / $total * 100),
                    (int) $u->encounters_sum, $u->photos_count, $u->achievements_count,
                    $u->created_at?->format('Y-m-d H:i'), $u->last_active_at?->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        }, 'pemain-teluquest-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request)
    {
        return User::query()
            ->search($request->string('q')->trim()->value())
            ->when(in_array($request->input('status'), ['active', 'suspended'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->withCount(['captures', 'photos', 'achievements'])
            ->withSum('captures as encounters_sum', 'encounter_count');
    }
}
