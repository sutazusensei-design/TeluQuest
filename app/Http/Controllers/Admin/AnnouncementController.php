<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', [
            'announcements' => Announcement::orderByDesc('is_pinned')->latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.form', ['announcement' => new Announcement(['kind' => 'info', 'is_active' => true, 'starts_at' => now()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('announcements', 'public');
        }
        Announcement::create($data);

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman dibuat.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.form', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            Storage::disk('public')->delete((string) $announcement->image_path);
            $data['image_path'] = $request->file('image')->store('announcements', 'public');
        } elseif ($request->boolean('remove_image')) {
            Storage::disk('public')->delete((string) $announcement->image_path);
            $data['image_path'] = null;
        }
        $announcement->update($data);

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diperbarui.');
    }

    public function toggle(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        return back()->with('status', $announcement->is_active ? 'Pengumuman diaktifkan.' : 'Pengumuman dinonaktifkan.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Storage::disk('public')->delete((string) $announcement->image_path);
        $announcement->delete();

        return back()->with('status', 'Pengumuman dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:1000'],
            'kind' => ['required', Rule::in(array_keys(Announcement::KINDS))],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'cta_label' => ['nullable', 'required_with:cta_url', 'string', 'max:30'],
            'cta_url' => ['nullable', 'url', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_pinned' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], ['ends_at.after' => 'Waktu selesai harus setelah waktu mulai.', 'cta_label.required_with' => 'Isi teks tombol untuk tautan.']);

        $data['is_pinned'] = $request->boolean('is_pinned');
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image']);

        return $data;
    }
}
