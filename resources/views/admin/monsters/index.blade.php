<x-layouts.admin title="Monster">
    <x-page-header title="Monster" subtitle="Maskot yang bisa ditemukan pemain di sekitar kampus. Urutan daftar = nomor kartu di Monster Dex.">
        <x-slot:actions>
            <a href="{{ route('admin.monsters.trash') }}" class="btn btn-ghost">
                <x-icon name="trash" class="size-4" /> Tempat sampah
                @if ($trashCount)<span class="rounded-full bg-night px-1.5 text-[11px] text-white tabular">{{ $trashCount }}</span>@endif
            </a>
            <a href="{{ route('admin.monsters.create') }}" class="btn btn-dark"><x-icon name="plus" class="size-4 text-lime" /> Monster baru</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden" x-data="monsterMap(@js($mapPoints))">
        <div x-ref="map" class="h-72 w-full"></div>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap items-center gap-2">
        <div class="relative min-w-60 flex-1 sm:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-ink-3" />
            <input name="q" value="{{ request('q') }}" placeholder="Cari nama maskot / lokasi" class="input rounded-full pl-10">
        </div>
        <select name="category" class="input w-auto rounded-full" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)<option @selected(request('category') === $c)>{{ $c }}</option>@endforeach
        </select>
        <select name="status" class="input w-auto rounded-full" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        @if ($filtered)<a href="{{ route('admin.monsters.index') }}" class="btn btn-ghost btn-sm">Reset filter</a>@endif
    </form>

    <div class="card mt-4 overflow-hidden" x-data="sortableList('{{ route('admin.monsters.reorder') }}')">
        <div class="flex items-center justify-between border-b border-line px-5 py-3 text-xs text-ink-3">
            <span>{{ $monsters->count() }} monster{{ $filtered ? ' (terfilter)' : '' }}</span>
            @unless ($filtered)
                <span class="flex items-center gap-1.5">
                    <span x-show="saving" x-cloak>Menyimpan urutan…</span>
                    <span x-show="saved" x-cloak class="text-leaf-deep">Urutan Dex disimpan</span>
                    <span x-show="!saving && !saved"><x-icon name="grip" class="inline size-3.5" /> Seret untuk mengubah nomor Dex</span>
                </span>
            @endunless
        </div>

        @if ($monsters->isEmpty())
            <x-empty icon="monster" title="{{ $filtered ? 'Tidak ada monster yang cocok' : 'Belum ada monster' }}" text="Tambahkan maskot pertama beserta model 3D-nya.">
                <a href="{{ route('admin.monsters.create') }}" class="btn btn-primary">Tambah monster</a>
            </x-empty>
        @else
            <ul x-ref="list" class="divide-y divide-line/70">
                @foreach ($monsters as $m)
                    @php $pct = round($m->captures_count / $players * 100); @endphp
                    <li data-id="{{ $m->id }}" class="group grid grid-cols-[auto_auto_1fr_auto] items-center gap-x-4 gap-y-2 px-5 py-3 hover:bg-surface-2/60 md:grid-cols-[auto_auto_minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
                        <button type="button" data-handle class="cursor-grab text-ink-3 hover:text-ink active:cursor-grabbing {{ $filtered ? 'invisible' : '' }}" aria-label="Seret">
                            <x-icon name="grip" class="size-4" />
                        </button>
                        <div class="relative grid size-14 place-items-center rounded-2xl" style="background: color-mix(in srgb, {{ $m->color() }} 20%, white)">
                            @if ($m->portraitUrl())
                                <img src="{{ $m->portraitUrl() }}" alt="" class="size-12 object-contain" loading="lazy" @unless ($m->is_active) style="filter: grayscale(1); opacity:.5" @endunless>
                            @else
                                <x-icon name="monster" class="size-6 text-ink/30" />
                            @endif
                        </div>
                        <a href="{{ route('admin.monsters.show', $m) }}" class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span data-dex class="text-xs font-medium text-ink-3 tabular">{{ $m->dexLabel() }}</span>
                                <span class="truncate font-semibold group-hover:underline">{{ $m->mascot_name }}</span>
                                @unless ($m->is_active)<x-badge>Nonaktif</x-badge>@endunless
                            </div>
                            <div class="truncate text-sm text-ink-3">{{ $m->location_name }}</div>
                        </a>
                        <div class="hidden flex-wrap items-center gap-1.5 md:flex">
                            <x-badge><span class="size-2 rounded-full" style="background: {{ $m->color() }}"></span>{{ $m->category }}</x-badge>
                            <x-model-badge :status="$m->model_status" />
                        </div>
                        <div class="hidden md:block">
                            <div class="flex items-baseline justify-between text-xs">
                                <span class="text-ink-3">Ditemukan</span>
                                <span class="tabular"><b class="font-semibold">{{ $m->captures_count }}</b> <span class="text-ink-3">pemain · {{ $pct }}%</span></span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-surface-2">
                                <div class="h-full rounded-full bg-leaf" style="width: {{ max(1, $pct) }}%"></div>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('admin.monsters.edit', $m) }}" class="btn btn-ghost btn-sm px-2.5" title="Ubah"><x-icon name="pencil" class="size-4" /></a>
                            <a href="{{ route('admin.monsters.show', $m) }}" class="btn btn-ghost btn-sm px-2.5" title="Detail"><x-icon name="chevron-right" class="size-4" /></a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.admin>
