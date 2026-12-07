<x-layouts.admin title="Peta sebaran">
    <x-page-header title="Peta sebaran" subtitle="Titik panas = lokasi pemain saat bertemu monster. Bantu melihat area kampus yang paling ramai dan yang jarang didatangi." />

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_320px]" x-data="heatmap(@js($config))">
        <div class="card relative overflow-hidden">
            <div x-ref="map" class="h-[620px] w-full"></div>
            <div class="pointer-events-none absolute top-4 left-14 z-[500] rounded-2xl bg-surface/95 px-4 py-2.5 text-sm shadow-[var(--shadow-card)]">
                <span class="font-semibold tabular" x-text="total.toLocaleString('id')"></span> <span class="text-ink-3">titik pertemuan</span>
                <span x-show="loading" class="ml-2 text-xs text-ink-3">memuat…</span>
            </div>
            <div class="absolute bottom-4 left-4 z-[500] flex items-center gap-2 rounded-full bg-surface/95 px-3 py-1.5 text-[11px] text-ink-2 shadow-[var(--shadow-card)]">
                Sepi <span class="h-2 w-28 rounded-full" style="background: linear-gradient(90deg, #0f5d6c, #3e9c2c, #b8f03c, #f4ff7a)"></span> Ramai
            </div>
        </div>

        <div class="space-y-4">
            <div class="card card-pad space-y-4">
                <div>
                    <label class="label">Monster</label>
                    <select x-model="monster" @change="load()" class="input">
                        <option value="">Semua monster</option>
                        @foreach ($monsters as $m)<option value="{{ $m->id }}">{{ $m->dexLabel() }} · {{ $m->mascot_name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Rentang waktu</label>
                    <div class="grid grid-cols-4 gap-1 rounded-full bg-surface-2 p-1">
                        @foreach (['7' => '7 hr', '30' => '30 hr', '90' => '90 hr', '0' => 'Semua'] as $v => $l)
                            <button type="button" class="rounded-full py-1.5 text-xs font-medium transition" :class="days === '{{ $v }}' ? 'bg-night text-white' : 'text-ink-2 hover:text-ink'" @click="days = '{{ $v }}'; load()">{{ $l }}</button>
                        @endforeach
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-ink-2">
                    <input type="checkbox" x-model="includeMock" @change="load()" class="size-4 accent-[#5cb81e]"> Sertakan tangkapan mode demo
                </label>
            </div>

            @php $max = max(1, $hours->max() ?? 1); @endphp
            <div class="card card-pad">
                <h2 class="font-semibold">Jam paling ramai</h2>
                <p class="mb-4 text-sm text-ink-3">Pertemuan per jam, 30 hari terakhir</p>
                <div class="flex h-28 items-end gap-[3px]">
                    @for ($h = 0; $h < 24; $h++)
                        @php $v = $hours[$h] ?? 0; @endphp
                        <div class="group relative flex-1">
                            <div class="rounded-t-[3px] {{ $v === $hours->max() && $v > 0 ? 'bg-leaf' : 'bg-lime/70' }}" style="height: {{ max(3, $v / $max * 100) }}px"></div>
                            <span class="pointer-events-none absolute -top-7 left-1/2 hidden -translate-x-1/2 rounded-md bg-night px-1.5 py-0.5 text-[10px] whitespace-nowrap text-white group-hover:block">{{ sprintf('%02d', $h) }}:00 · {{ $v }}</span>
                        </div>
                    @endfor
                </div>
                <div class="mt-1.5 flex justify-between text-[10px] text-ink-3 tabular"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
            </div>

            <div class="card card-pad">
                <h2 class="mb-3 font-semibold">Pertemuan per monster</h2>
                <ul class="space-y-2 text-sm">
                    @foreach ($monsters->sortByDesc('capture_events_count') as $m)
                        <li class="flex items-center gap-2.5">
                            <span class="size-2.5 rounded-full" style="background: {{ $m->color() }}"></span>
                            <span class="truncate">{{ $m->mascot_name }}</span>
                            <span class="ml-auto tabular text-ink-2">{{ $m->capture_events_count }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</x-layouts.admin>
