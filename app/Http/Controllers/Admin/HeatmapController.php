<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CaptureEvent;
use App\Models\Monster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HeatmapController extends Controller
{
    public function index(): View
    {
        $monsters = Monster::active()->ordered()->withCount('captureEvents')->get();

        return view('admin.heatmap', [
            'monsters' => $monsters,
            'config' => [
                'url' => route('admin.heatmap.data'),
                'monsters' => $monsters->map(fn (Monster $m) => [
                    'id' => $m->id, 'lat' => $m->latitude, 'lng' => $m->longitude, 'color' => $m->color(),
                    'name' => $m->mascot_name, 'dex' => (string) $m->dex_number, 'count' => $m->capture_events_count,
                ]),
            ],
            'hours' => CaptureEvent::where('captured_at', '>=', now()->subDays(30))->get(['captured_at'])
                ->groupBy(fn ($e) => (int) $e->captured_at->format('G'))->map->count(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 30);
        $events = CaptureEvent::query()
            ->whereNotNull('latitude')
            ->when($days > 0, fn ($q) => $q->where('captured_at', '>=', now()->subDays($days)))
            ->when($request->filled('monster'), fn ($q) => $q->where('monster_id', $request->integer('monster')))
            ->when(! $request->boolean('mock'), fn ($q) => $q->where('via_mock', false))
            ->limit(20000)
            ->get(['latitude', 'longitude']);

        return response()->json([
            'total' => $events->count(),
            'points' => $events->map(fn ($e) => [$e->latitude, $e->longitude, 0.6])->values(),
        ]);
    }
}
