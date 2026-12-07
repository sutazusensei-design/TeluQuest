<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Monster;
use App\Models\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PhotoController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->input('status'), ['visible', 'hidden'], true) ? $request->input('status') : null;

        $photos = Photo::with(['user', 'monster'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->filled('monster'), fn ($q) => $q->where('monster_id', $request->integer('monster')))
            ->latest()->paginate(24)->withQueryString();

        return view('admin.photos.index', [
            'photos' => $photos,
            'status' => $status,
            'monsters' => Monster::withTrashed()->ordered()->get(['id', 'mascot_name']),
            'counts' => [
                'all' => Photo::count(),
                'visible' => Photo::where('status', 'visible')->count(),
                'hidden' => Photo::where('status', 'hidden')->count(),
            ],
        ]);
    }

    public function hide(Request $request, Photo $photo): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:200']]);
        $photo->update(['status' => 'hidden', 'moderation_note' => $data['note'] ?? null, 'moderated_at' => now()]);

        return back()->with('status', 'Foto disembunyikan dari aplikasi.');
    }

    public function unhide(Photo $photo): RedirectResponse
    {
        $photo->update(['status' => 'visible', 'moderation_note' => null, 'moderated_at' => now()]);

        return back()->with('status', 'Foto ditampilkan kembali.');
    }

    public function destroy(Photo $photo): RedirectResponse
    {
        Storage::disk('public')->delete(array_filter([$photo->path, $photo->thumb_path]));
        $photo->delete();

        return back()->with('status', 'Foto dihapus permanen.');
    }
}
