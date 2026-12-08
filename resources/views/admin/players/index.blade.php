<x-layouts.admin title="Pemain">
    <x-page-header title="Pemain" subtitle="Akun pemain aplikasi (Google atau email & kata sandi), beserta progres koleksinya.">
        <x-slot:actions>
            <a href="{{ route('admin.players.export', request()->query()) }}" class="btn btn-outline"><x-icon name="download" class="size-4" /> Ekspor CSV</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (['' => ['Semua', $counts['all']], 'active' => ['Aktif', $counts['active']], 'suspended' => ['Disuspend', $counts['suspended']]] as $key => [$label, $n])
            <a href="{{ request()->fullUrlWithQuery(['status' => $key ?: null, 'page' => null]) }}"
               @class(['btn btn-sm', 'btn-dark' => request('status', '') === $key, 'btn-ghost bg-surface' => request('status', '') !== $key])>
                {{ $label }} <span class="tabular opacity-60">{{ $n }}</span>
            </a>
        @endforeach
        <form method="GET" class="ml-auto flex flex-wrap gap-2">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-ink-3" />
                <input name="q" value="{{ request('q') }}" placeholder="Cari nama / email" class="input w-64 rounded-full pl-10">
            </div>
            <select name="sort" class="input w-auto rounded-full" onchange="this.form.submit()">
                @foreach (['recent' => 'Terakhir aktif', 'newest' => 'Terbaru daftar', 'captures' => 'Monster terbanyak', 'photos' => 'Foto terbanyak', 'name' => 'Nama A–Z'] as $k => $v)
                    <option value="{{ $k }}" @selected($sort === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($players->isEmpty())
            <x-empty icon="users" title="Tidak ada pemain" text="Pemain akan muncul setelah login Google di aplikasi." />
        @else
            <div class="overflow-x-auto">
                <table class="table-clean min-w-[760px]">
                    <thead>
                    <tr><th>Pemain</th><th>Koleksi</th><th class="text-right">Pertemuan</th><th class="text-right">Foto</th><th class="text-right">Achievement</th><th>Terakhir aktif</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($players as $p)
                        @php $pct = min(100, round($p->captures_count / $monsterTotal * 100)); @endphp
                        <tr class="cursor-pointer" onclick="window.location='{{ route('admin.players.show', $p) }}'">
                            <td>
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$p" />
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 font-medium">
                                            {{ $p->name }}
                                            @if ($p->isSuspended())<x-badge tone="danger">Disuspend</x-badge>@endif
                                            @if ($p->is_demo_tester)<x-badge tone="lime">Demo Mode</x-badge>@endif
                                        </div>
                                        <div class="truncate text-xs text-ink-3">{{ $p->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="w-52">
                                <div class="flex items-center gap-3">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-surface-2">
                                        <div @class(['h-full rounded-full', 'bg-grad-lime' => $pct < 100, 'bg-grad-card' => $pct >= 100]) style="width: {{ max(2, $pct) }}%"></div>
                                    </div>
                                    <span class="w-12 text-right text-xs tabular"><b class="font-semibold">{{ $p->captures_count }}</b><span class="text-ink-3">/{{ $monsterTotal }}</span></span>
                                </div>
                            </td>
                            <td class="text-right tabular">{{ (int) $p->encounters_sum }}</td>
                            <td class="text-right tabular">{{ $p->photos_count }}</td>
                            <td class="text-right tabular">{{ $p->achievements_count }}</td>
                            <td class="text-ink-2">{{ $p->last_active_at?->diffForHumans() ?? '–' }}</td>
                            <td class="text-right"><x-icon name="chevron-right" class="inline size-4 text-ink-3" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-4">{{ $players->links() }}</div>
</x-layouts.admin>
