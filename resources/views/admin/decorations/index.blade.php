<x-layouts.admin title="Bingkai & stiker">
    <x-page-header title="Bingkai & stiker" subtitle="Hiasan untuk fitur foto AR. Perubahan langsung terunduh aplikasi saat dibuka berikutnya, tanpa build ulang." />

    @foreach (['frame' => ['Bingkai', $frames, 'PNG transparan di bagian tengah. Mode “Sliced” menjaga tebal tepi di semua rasio layar.'], 'sticker' => ['Stiker', $stickers, 'PNG transparan, idealnya persegi 256–512 px.']] as $type => [$label, $items, $help])
        <section class="mb-8">
            <div class="mb-3 flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold">{{ $label }} <span class="text-ink-3 tabular">{{ $items->count() }}</span></h2>
                    <p class="text-sm text-ink-3">{{ $help }}</p>
                </div>
                <a href="{{ route('admin.decorations.create', ['type' => $type]) }}" class="btn btn-dark btn-sm"><x-icon name="plus" class="size-3.5 text-lime" /> Tambah {{ strtolower($label) }}</a>
            </div>
            @if ($items->isEmpty())
                <div class="card"><x-empty icon="sticker" :title="'Belum ada '.strtolower($label)" /></div>
            @else
                <div x-data="sortableList('{{ route('admin.decorations.reorder') }}')">
                    <div x-ref="list" class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                        @foreach ($items as $d)
                            <div data-id="{{ $d->id }}" @class(['card group relative p-3', 'opacity-55' => ! $d->is_active])>
                                <button type="button" data-handle class="absolute top-2.5 left-2.5 z-10 cursor-grab rounded-lg bg-surface/90 p-1 text-ink-3 opacity-0 transition group-hover:opacity-100" aria-label="Seret">
                                    <x-icon name="grip" class="size-4" />
                                </button>
                                <div class="checker grid aspect-square place-items-center rounded-2xl p-3">
                                    <img src="{{ $d->imageUrl() }}" alt="{{ $d->name }}" class="max-h-full max-w-full object-contain" loading="lazy">
                                </div>
                                <div class="mt-2.5 flex items-center justify-between gap-1">
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-medium">{{ $d->name }}</div>
                                        <div class="text-[11px] text-ink-3">{{ $type === 'frame' ? ucfirst($d->scale_mode) : (int) $d->default_size.' px' }}{{ $d->is_active ? '' : ' · tersembunyi' }}</div>
                                    </div>
                                    <div class="flex shrink-0">
                                        <form method="POST" action="{{ route('admin.decorations.toggle', $d) }}">@csrf
                                            <button class="btn btn-ghost btn-sm px-2" title="{{ $d->is_active ? 'Sembunyikan' : 'Tampilkan' }}"><x-icon :name="$d->is_active ? 'eye' : 'eye-off'" class="size-4" /></button>
                                        </form>
                                        <a href="{{ route('admin.decorations.edit', $d) }}" class="btn btn-ghost btn-sm px-2" title="Ubah"><x-icon name="pencil" class="size-4" /></a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-ink-3"><span x-show="!saved">Seret kartu untuk mengubah urutan di aplikasi.</span><span x-show="saved" x-cloak class="text-leaf-deep">Urutan disimpan.</span></p>
                </div>
            @endif
        </section>
    @endforeach
</x-layouts.admin>
