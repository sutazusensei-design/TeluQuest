<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Capture;
use App\Models\Monster;
use App\Models\User;
use App\Services\AchievementEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AchievementController extends Controller
{
    public function index(): View
    {
        return view('admin.achievements.index', [
            'achievements' => Achievement::withCount('users')->orderBy('sort_order')->orderBy('id')->get(),
            'players' => max(1, User::count()),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Achievement([
            'icon' => 'trophy', 'color' => '#5CB81E', 'rule_type' => 'total_captures', 'rule_params' => ['count' => 3], 'points' => 10, 'is_active' => true,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = $this->makeCode($data['name']);
        $data['sort_order'] = (int) Achievement::max('sort_order') + 1;
        $achievement = Achievement::create($data);
        $awarded = $this->backfill($achievement);

        return redirect()->route('admin.achievements.index')
            ->with('status', "Achievement “{$achievement->name}” dibuat".($awarded ? " dan langsung diberikan ke {$awarded} pemain yang sudah memenuhi syarat." : '.'));
    }

    public function edit(Achievement $achievement): View
    {
        return $this->form($achievement);
    }

    public function update(Request $request, Achievement $achievement): RedirectResponse
    {
        $achievement->update($this->validated($request));
        $awarded = $this->backfill($achievement);

        return redirect()->route('admin.achievements.index')
            ->with('status', 'Perubahan disimpan'.($awarded ? ", {$awarded} pemain baru memenuhi syarat." : '.'));
    }

    public function destroy(Achievement $achievement): RedirectResponse
    {
        $achievement->delete();

        return back()->with('status', "Achievement “{$achievement->name}” dihapus.");
    }

    private function form(Achievement $achievement): View
    {
        return view('admin.achievements.form', [
            'achievement' => $achievement,
            'monsters' => Monster::active()->ordered()->get(),
            'categories' => Monster::active()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:200'],
            'icon' => ['required', Rule::in(Achievement::ICONS)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'rule_type' => ['required', Rule::in(array_keys(Achievement::RULES))],
            'count' => ['required_if:rule_type,total_captures,photo_count,total_encounters', 'nullable', 'integer', 'min:1', 'max:1000'],
            'monster_ids' => ['required_if:rule_type,monster_set', 'nullable', 'array', 'min:2'],
            'monster_ids.*' => ['integer', 'exists:monsters,id'],
            'category' => ['required_if:rule_type,category_complete', 'nullable', 'string'],
            'points' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'count.required_if' => 'Isi jumlah yang harus dicapai.',
            'monster_ids.required_if' => 'Pilih minimal 2 monster.',
            'monster_ids.min' => 'Pilih minimal 2 monster.',
            'category.required_if' => 'Pilih kategori.',
        ]);

        $params = match ($data['rule_type']) {
            'monster_set' => ['monster_ids' => array_map('intval', $data['monster_ids'] ?? [])],
            'category_complete' => ['category' => $data['category']],
            default => ['count' => (int) $data['count']],
        };

        return [
            'name' => $data['name'], 'description' => $data['description'], 'icon' => $data['icon'],
            'color' => strtoupper($data['color']), 'rule_type' => $data['rule_type'], 'rule_params' => $params,
            'points' => $data['points'], 'is_active' => $request->boolean('is_active'),
        ];
    }

    /** Pemain yang sudah memenuhi syarat langsung mendapat achievement baru/berubah. */
    private function backfill(Achievement $achievement): int
    {
        if (! $achievement->is_active) {
            return 0;
        }

        $evaluator = app(AchievementEvaluator::class);
        $owned = $achievement->users()->pluck('users.id')->all();
        $count = 0;
        User::whereNotIn('id', $owned)->whereHas('captures')->orWhereHas('photos')->each(function (User $u) use ($achievement, $evaluator, &$count, $owned) {
            if (in_array($u->id, $owned, true)) {
                return;
            }
            $ids = Capture::where('user_id', $u->id)->pluck('monster_id')->all();
            $stats = ['captures' => count($ids), 'encounters' => (int) Capture::where('user_id', $u->id)->sum('encounter_count'), 'photos' => $u->photos()->count()];
            if ($evaluator->isMet($achievement, $ids, $stats)) {
                $u->achievements()->attach($achievement->id, ['unlocked_at' => now()]);
                $count++;
            }
        });

        return $count;
    }

    private function makeCode(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'achievement';
        $code = $base;
        $n = 2;
        while (Achievement::where('code', $code)->exists()) {
            $code = $base.'_'.$n++;
        }

        return $code;
    }
}
