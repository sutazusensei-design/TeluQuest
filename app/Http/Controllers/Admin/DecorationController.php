<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Decoration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DecorationController extends Controller
{
    public function index(): View
    {
        $all = Decoration::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.decorations.index', [
            'frames' => $all->where('type', 'frame')->values(),
            'stickers' => $all->where('type', 'sticker')->values(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.decorations.form', ['decoration' => new Decoration([
            'type' => $request->input('type') === 'frame' ? 'frame' : 'sticker',
            'scale_mode' => 'sliced', 'border_scale' => 1, 'default_size' => 260, 'is_active' => true,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $data['sort_order'] = (int) Decoration::where('type', $data['type'])->max('sort_order') + 1;
        $data['image_path'] = $request->file('image')->store('decorations', 'public');
        Decoration::create($data);

        return redirect()->route('admin.decorations.index')->with('status', ($data['type'] === 'frame' ? 'Bingkai' : 'Stiker').' ditambahkan.');
    }

    public function edit(Decoration $decoration): View
    {
        return view('admin.decorations.form', compact('decoration'));
    }

    public function update(Request $request, Decoration $decoration): RedirectResponse
    {
        $data = $this->validated($request, false);
        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($decoration->image_path);
            $data['image_path'] = $request->file('image')->store('decorations', 'public');
        }
        $decoration->update($data);

        return redirect()->route('admin.decorations.index')->with('status', 'Perubahan disimpan.');
    }

    public function toggle(Decoration $decoration): RedirectResponse
    {
        $decoration->update(['is_active' => ! $decoration->is_active]);

        return back()->with('status', $decoration->name.($decoration->is_active ? ' ditampilkan di aplikasi.' : ' disembunyikan.'));
    }

    public function destroy(Decoration $decoration): RedirectResponse
    {
        Storage::disk('public')->delete($decoration->image_path);
        $decoration->delete();

        return back()->with('status', "{$decoration->name} dihapus.");
    }

    public function reorder(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];
        DB::transaction(fn () => collect($ids)->each(fn ($id, $i) => Decoration::whereKey($id)->update(['sort_order' => $i + 1])));

        return response()->json(['ok' => true]);
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['frame', 'sticker'])],
            'name' => ['required', 'string', 'max:40'],
            'image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'scale_mode' => ['nullable', Rule::in(['sliced', 'stretched'])],
            'border_scale' => ['nullable', 'numeric', 'between:0.25,4'],
            'default_size' => ['nullable', 'numeric', 'between:60,900'],
            'is_active' => ['nullable', 'boolean'],
        ], ['image.mimes' => 'Gunakan gambar PNG, JPG, atau WebP.']);

        $data['is_active'] = $request->boolean('is_active');
        $data['scale_mode'] ??= 'sliced';
        $data['border_scale'] ??= 1;
        $data['default_size'] ??= 260;
        unset($data['image']);

        return $data;
    }
}
