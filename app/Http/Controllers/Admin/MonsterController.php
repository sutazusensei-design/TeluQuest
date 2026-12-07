<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ConvertMonsterModel;
use App\Models\CaptureEvent;
use App\Models\Monster;
use App\Models\User;
use App\Services\ModelSourceStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Illuminate\View\View;

class MonsterController extends Controller
{
    public function index(Request $request): View
    {
        $query = Monster::query()->ordered()->withCount('captures')
            ->withSum('captures as encounters_sum', 'encounter_count');

        if ($term = $request->string('q')->trim()->value()) {
            $query->where(fn ($w) => $w->where('mascot_name', 'like', "%{$term}%")->orWhere('location_name', 'like', "%{$term}%"));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }
        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $monsters = $query->get();
        $filtered = $request->hasAny(['q', 'status', 'category']) && collect($request->only(['q', 'status', 'category']))->filter()->isNotEmpty();

        return view('admin.monsters.index', [
            'monsters' => $monsters,
            'filtered' => $filtered,
            'players' => max(1, User::count()),
            'categories' => Monster::distinct()->orderBy('category')->pluck('category'),
            'trashCount' => Monster::onlyTrashed()->count(),
            'mapPoints' => Monster::active()->ordered()->get()->map(fn (Monster $m) => [
                'lat' => $m->latitude, 'lng' => $m->longitude, 'radius' => $m->trigger_radius_m, 'color' => $m->color(),
                'name' => $m->mascot_name, 'location' => $m->location_name, 'dex' => (string) $m->dex_number,
            ]),
        ]);
    }

    public function create(): View
    {
        return view('admin.monsters.form', [
            'monster' => new Monster([
                'category' => 'Fakultas', 'card_color' => '#5CB81E', 'trigger_radius_m' => 15, 'exit_hysteresis_m' => 3,
                'latitude' => -6.9733, 'longitude' => 107.6308, 'fun_facts' => [''], 'is_active' => true,
            ]),
            'others' => $this->otherPoints(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        $monster = DB::transaction(function () use ($data) {
            $data['dex_number'] = (int) Monster::withTrashed()->max('dex_number') + 1;
            $data['poi_id'] = ($data['poi_id'] ?? null) ?: $this->makePoiId($data['location_name']);

            return Monster::create($data);
        });

        $this->handleUploads($request, $monster);

        return redirect()->route('admin.monsters.show', $monster)
            ->with('status', "{$monster->mascot_name} ditambahkan. Model 3D sedang dikonversi di latar belakang.");
    }

    public function show(Monster $monster): View
    {
        $players = User::count();
        $start = now()->subDays(29)->startOfDay();
        $perDay = CaptureEvent::where('monster_id', $monster->id)->where('captured_at', '>=', $start)
            ->selectRaw('DATE(captured_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
        $labels = $data = [];
        for ($i = 0; $i < 30; $i++) {
            $day = $start->copy()->addDays($i);
            $labels[] = $day->translatedFormat('j M');
            $data[] = (int) ($perDay[$day->toDateString()] ?? 0);
        }

        $captures = $monster->captures()->with('user')->orderBy('first_captured_at')->get();

        return view('admin.monsters.show', [
            'monster' => $monster,
            'stats' => [
                'players' => $captures->count(),
                'percent' => $players ? round($captures->count() / $players * 100) : 0,
                'encounters' => (int) $captures->sum('encounter_count'),
                'photos' => $monster->photos()->count(),
                'avgDistance' => $captures->whereNotNull('distance_m')->avg('distance_m'),
                'mock' => $captures->where('via_mock', true)->count(),
            ],
            'firstFinders' => $captures->take(5),
            'recent' => $monster->captureEvents()->with('user')->latest('captured_at')->limit(8)->get(),
            'chart' => ['labels' => $labels, 'series' => [['label' => 'Pertemuan', 'data' => $data]]],
        ]);
    }

    public function edit(Monster $monster): View
    {
        if (empty($monster->fun_facts)) {
            $monster->fun_facts = [''];
        }

        return view('admin.monsters.form', ['monster' => $monster, 'others' => $this->otherPoints($monster->id)]);
    }

    public function update(Request $request, Monster $monster): RedirectResponse
    {
        $data = $this->validated($request, $monster);
        unset($data['poi_id']); // ID POI tidak boleh berubah: dipakai aplikasi & data pemain
        $monster->update($data);

        if ($request->boolean('remove_custom_portrait') && $monster->portrait_is_custom) {
            $auto = "monsters/{$monster->id}/portrait-auto.png";
            $monster->forceFill([
                'portrait_is_custom' => false,
                'portrait_path' => Storage::disk('public')->exists($auto) ? $auto : null,
            ])->save();
        }

        $queued = $this->handleUploads($request, $monster);

        return redirect()->route('admin.monsters.show', $monster)
            ->with('status', 'Perubahan disimpan.'.($queued ? ' Model 3D baru sedang dikonversi.' : ''));
    }

    public function toggle(Monster $monster): RedirectResponse
    {
        $monster->update(['is_active' => ! $monster->is_active]);

        return back()->with('status', $monster->mascot_name.($monster->is_active ? ' diaktifkan.' : ' dinonaktifkan dan disembunyikan dari aplikasi.'));
    }

    public function destroy(Monster $monster): RedirectResponse
    {
        $monster->delete();

        return redirect()->route('admin.monsters.index')
            ->with('status', "{$monster->mascot_name} dipindahkan ke tempat sampah. Data tangkapan pemain tetap aman.");
    }

    public function trash(): View
    {
        return view('admin.monsters.trash', [
            'monsters' => Monster::onlyTrashed()->withCount('captures')->latest('deleted_at')->get(),
        ]);
    }

    public function restore(int $id): RedirectResponse
    {
        $monster = Monster::onlyTrashed()->findOrFail($id);
        $monster->restore();

        return redirect()->route('admin.monsters.trash')->with('status', "{$monster->mascot_name} dipulihkan.");
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $monster = Monster::onlyTrashed()->findOrFail($id);
        Storage::disk('public')->deleteDirectory("monsters/{$monster->id}");
        $name = $monster->mascot_name;
        $monster->forceDelete(); // tangkapan ikut terhapus (cascade)

        return redirect()->route('admin.monsters.trash')->with('status', "{$name} dihapus permanen beserta file dan data tangkapannya.");
    }

    public function reorder(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];
        DB::transaction(function () use ($ids) {
            foreach ($ids as $i => $id) {
                Monster::whereKey($id)->update(['dex_number' => $i + 1]);
            }
        });

        return response()->json(['ok' => true]);
    }

    public function reconvert(Monster $monster): RedirectResponse
    {
        abort_unless($monster->model_fbx_path, 404);
        $monster->forceFill(['model_status' => 'queued', 'model_error' => null])->save();
        ConvertMonsterModel::dispatch($monster->id);

        return back()->with('status', 'Konversi ulang dimasukkan ke antrean.');
    }

    public function modelStatus(Monster $monster): JsonResponse
    {
        return response()->json([
            'status' => $monster->model_status,
            'error' => $monster->model_error,
            'glb' => $monster->glbUrl(),
            'portrait' => $monster->portraitUrl(),
            'meta' => $monster->model_meta,
        ]);
    }

    // =====================================================================

    private function validated(Request $request, ?Monster $monster): array
    {
        $isCreate = $monster === null;
        $data = $request->validate([
            'poi_id' => [$isCreate ? 'nullable' : 'prohibited', 'regex:/^[a-z0-9_]+$/', 'max:60', Rule::unique('monsters', 'poi_id')],
            'mascot_name' => ['required', 'string', 'max:60'],
            'location_name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:40'],
            'card_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'greeting' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:2000'],
            'fun_facts' => ['nullable', 'array', 'max:10'],
            'fun_facts.*' => ['nullable', 'string', 'max:400'],
            'source_urls' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'trigger_radius_m' => ['required', 'numeric', 'between:3,200'],
            'exit_hysteresis_m' => ['required', 'numeric', 'between:1,30'],
            'is_active' => ['nullable', 'boolean'],
            'model_fbx' => [$isCreate ? 'required' : 'nullable', 'file', 'extensions:fbx,zip', 'max:'.(config('geoar.max_fbx_mb') * 1024)],
            'portrait' => ['nullable', 'image', 'mimes:png,webp,jpg,jpeg', 'max:4096'],
        ], [
            'model_fbx.required' => 'Unggah model 3D monster (.fbx, atau .zip berisi FBX + folder tekstur).',
            'model_fbx.extensions' => 'Model harus berformat .fbx atau .zip.',
            'poi_id.regex' => 'Gunakan huruf kecil, angka, dan garis bawah saja.',
        ], [
            'mascot_name' => 'nama maskot', 'location_name' => 'nama lokasi', 'trigger_radius_m' => 'radius deteksi',
        ]);

        $data['fun_facts'] = array_values(array_filter(array_map('trim', $data['fun_facts'] ?? []), 'strlen'));
        $data['source_urls'] = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $data['source_urls'] ?? '')), 'strlen'));
        $data['card_color'] = strtoupper($data['card_color']);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['model_fbx'], $data['portrait']);

        return $data;
    }

    /** Simpan FBX & potret kustom. Mengembalikan true bila konversi dijadwalkan. */
    private function handleUploads(Request $request, Monster $monster): bool
    {
        $disk = Storage::disk('public');
        $dir = "monsters/{$monster->id}";

        if ($request->hasFile('portrait')) {
            $path = $request->file('portrait')->storeAs($dir, 'portrait-custom.'.$request->file('portrait')->extension(), 'public');
            $monster->forceFill(['portrait_path' => $path, 'portrait_is_custom' => true])->save();
        }

        if (! $request->hasFile('model_fbx')) {
            return false;
        }

        $file = $request->file('model_fbx');
        try {
            $path = app(ModelSourceStore::class)->store($file, $monster->id);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['model_fbx' => $e->getMessage()]);
        }
        $monster->forceFill([
            'model_fbx_path' => $path,
            'model_original_name' => $file->getClientOriginalName(),
            'model_status' => 'queued',
            'model_error' => null,
        ])->save();
        ConvertMonsterModel::dispatch($monster->id);

        return true;
    }

    private function makePoiId(string $location): string
    {
        $base = 'poi_'.Str::limit(Str::slug($location, '_'), 40, '');
        $id = $base;
        $n = 2;
        while (Monster::withTrashed()->where('poi_id', $id)->exists()) {
            $id = $base.'_'.$n++;
        }

        return $id;
    }

    private function otherPoints(?int $exceptId = null): array
    {
        return Monster::active()->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->get()
            ->map(fn (Monster $m) => ['lat' => $m->latitude, 'lng' => $m->longitude, 'name' => $m->mascot_name, 'color' => $m->color()])
            ->all();
    }
}
