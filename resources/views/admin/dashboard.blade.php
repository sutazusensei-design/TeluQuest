<x-layouts.admin title="Ringkasan">
    <x-page-header title="Ringkasan" :subtitle="'Kondisi TeluQuest per '.now()->translatedFormat('l, j F Y')">
        <x-slot:actions>
            <a href="{{ route('admin.heatmap') }}" class="btn btn-outline"><x-icon name="heatmap" class="size-4" /> Peta sebaran</a>
            <a href="{{ route('admin.monsters.create') }}" class="btn btn-dark"><x-icon name="plus" class="size-4 text-lime" /> Monster baru</a>
        </x-slot:actions>
    </x-page-header>

    @foreach ($failedModels as $m)
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-2xl border border-danger/25 bg-danger-soft px-4 py-3 text-sm text-danger">
            <x-icon name="alert" class="size-4" />
            Konversi model <b>{{ $m->mascot_name }}</b> gagal.
            <a href="{{ route('admin.monsters.show', $m) }}" class="ml-auto font-semibold underline underline-offset-2">Lihat detail</a>
        </div>
    @endforeach

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat variant="lime" label="Total pemain" :value="number_format($stats['players'])" icon="users"
                :trend="$trendPlayers" :note="$stats['newThisWeek'].' baru minggu ini'" />
        <x-stat label="Pemain aktif · 7 hari" :value="number_format($stats['active7'])" icon="activity"
                :note="$stats['activeToday'].' pemain membuka aplikasi hari ini'" />
        <x-stat label="Monster ditemui · 7 hari" :value="number_format($stats['events7'])" icon="target"
                :trend="$trendEvents" note="dibanding 7 hari sebelumnya" />
        <x-stat variant="night" label="Kartu Dex terbuka" :value="number_format($totalCaptures)" icon="layers"
                :note="$stats['monsterCount'].' monster aktif · '.$totalPhotos.' foto'" />
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <div class="card card-pad xl:col-span-2" x-data="chart('line', @js($chart))">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold">Aktivitas 30 hari</h2>
                    <p class="text-sm text-ink-3">Monster ditemui & pemain baru per hari</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-ink-2">
                    <span class="flex items-center gap-1.5"><span class="h-1 w-4 rounded-full bg-leaf"></span>Monster ditemui</span>
                    <span class="flex items-center gap-1.5"><span class="h-0 w-4 border-t-2 border-dashed border-teal"></span>Pemain baru</span>
                </div>
            </div>
            <div class="h-72"><canvas x-ref="canvas"></canvas></div>
        </div>

        @php $bucketColors = ['#dfe1d8', '#e6fab4', '#b8f03c', '#5cb81e', '#0f5d6c']; @endphp
        <div class="card card-pad" x-data="chart('doughnut', @js(['labels' => array_keys($buckets), 'data' => array_values($buckets), 'colors' => $bucketColors]))">
            <h2 class="font-semibold">Kelengkapan koleksi</h2>
            <p class="text-sm text-ink-3">Sebaran pemain berdasarkan % Monster Dex</p>
            <div class="relative mx-auto mt-4 h-44 w-44">
                <canvas x-ref="canvas"></canvas>
                <div class="pointer-events-none absolute inset-0 grid place-items-center text-center">
                    <div>
                        <div class="text-2xl font-semibold tabular">{{ $buckets['Lengkap'] }}</div>
                        <div class="text-[11px] text-ink-3">koleksi lengkap</div>
                    </div>
                </div>
            </div>
            <ul class="mt-5 space-y-2 text-sm">
                @foreach ($buckets as $label => $n)
                    <li class="flex items-center gap-2.5">
                        <span class="size-2.5 rounded-full" style="background: {{ $bucketColors[$loop->index] }}"></span>
                        <span class="text-ink-2">{{ $label }}</span>
                        <span class="ml-auto font-medium tabular">{{ $n }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-2 [&>*]:min-w-0">
        <div class="card card-pad">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="font-semibold">Monster paling sering ditemukan</h2>
                    <p class="text-sm text-ink-3">% pemain yang sudah membuka kartunya</p>
                </div>
                <a href="{{ route('admin.monsters.index') }}" class="btn btn-ghost btn-sm">Semua <x-icon name="chevron-right" class="size-3.5" /></a>
            </div>
            <ul class="divide-y divide-line/70">
                @forelse ($ranking as $m)
                    @php $pct = $stats['players'] ? round($m->captures_count / $stats['players'] * 100) : 0; @endphp
                    <li class="flex items-center gap-3 py-2.5">
                        <span class="w-5 text-right text-xs text-ink-3 tabular">{{ $loop->iteration }}</span>
                        <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-xl" style="background: color-mix(in srgb, {{ $m->color() }} 22%, white)">
                            @if ($m->portraitUrl())<img src="{{ $m->portraitUrl() }}" alt="" class="size-9 object-contain">@endif
                        </span>
                        <a href="{{ route('admin.monsters.show', $m) }}" class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium hover:underline">{{ $m->mascot_name }}</div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-surface-2">
                                <div class="h-full rounded-full" style="width: {{ max(2, $pct) }}%; background: {{ $m->color() }}"></div>
                            </div>
                        </a>
                        <span class="w-20 text-right text-sm tabular"><b class="font-semibold">{{ $pct }}%</b> <span class="text-ink-3">· {{ $m->captures_count }}</span></span>
                    </li>
                @empty
                    <x-empty icon="monster" title="Belum ada monster" />
                @endforelse
            </ul>
            @if ($ranking->count() > 1 && $ranking->last()->captures_count < $ranking->first()->captures_count)
                <div class="mt-4 flex items-start gap-3 rounded-2xl bg-teal-soft px-4 py-3 text-sm text-teal">
                    <x-icon name="compass" class="mt-0.5 size-4 shrink-0" />
                    <span><b>{{ $ranking->last()->mascot_name }}</b> paling jarang ditemukan. Pertimbangkan pengumuman atau achievement untuk mengarahkan pemain ke {{ $ranking->last()->location_name }}.</span>
                </div>
            @endif
        </div>

        <div class="card card-pad">
            <div class="mb-4">
                <h2 class="font-semibold">Aktivitas terbaru</h2>
                <p class="text-sm text-ink-3">Pertemuan monster terakhir dari aplikasi</p>
            </div>
            <ul class="space-y-1">
                @forelse ($recent as $e)
                    <li class="flex items-center gap-3 rounded-2xl px-2 py-2 hover:bg-surface-2">
                        <x-avatar :user="$e->user" />
                        <div class="min-w-0 flex-1 text-sm">
                            <a href="{{ route('admin.players.show', $e->user) }}" class="font-medium hover:underline">{{ $e->user->name }}</a>
                            <span class="text-ink-2">bertemu</span>
                            <span class="font-medium" style="color: color-mix(in srgb, {{ $e->monster->color() }} 75%, black)">{{ $e->monster->mascot_name }}</span>
                            <div class="truncate text-xs text-ink-3">{{ $e->monster->location_name }}</div>
                        </div>
                        @if ($e->via_mock)<x-badge tone="warning">Demo</x-badge>@endif
                        <span class="shrink-0 text-xs text-ink-3">{{ $e->captured_at->diffForHumans(short: true) }}</span>
                    </li>
                @empty
                    <x-empty icon="activity" title="Belum ada aktivitas" text="Pertemuan monster dari aplikasi akan muncul di sini." />
                @endforelse
            </ul>
        </div>
    </div>

    <div class="card card-pad mt-4">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="font-semibold">Foto terbaru</h2>
                <p class="text-sm text-ink-3">{{ $photos24h }} foto diunggah dalam 24 jam terakhir</p>
            </div>
            <a href="{{ route('admin.photos.index') }}" class="btn btn-ghost btn-sm">Moderasi <x-icon name="chevron-right" class="size-3.5" /></a>
        </div>
        @if ($latestPhotos->isEmpty())
            <x-empty icon="image" title="Belum ada foto" />
        @else
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                @foreach ($latestPhotos as $p)
                    <a href="{{ route('admin.photos.index') }}" class="group relative aspect-[3/4] overflow-hidden rounded-2xl bg-surface-2">
                        <img src="{{ $p->thumbUrl() }}" alt="" class="size-full object-cover transition group-hover:scale-105" loading="lazy">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-night/75 to-transparent p-2 text-[11px] text-white">
                            <div class="truncate font-medium">{{ $p->user->name }}</div>
                        </div>
                        @if ($p->isHidden())<span class="absolute top-2 left-2"><x-badge tone="dark">Disembunyikan</x-badge></span>@endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.admin>
