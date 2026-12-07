<x-layouts.admin title="Moderasi foto">
    <x-page-header title="Moderasi foto" subtitle="Foto AR yang diunggah pemain. Foto yang disembunyikan tidak lagi tampil di aplikasi pemiliknya." />

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (['' => ['Semua', $counts['all']], 'visible' => ['Tampil', $counts['visible']], 'hidden' => ['Disembunyikan', $counts['hidden']]] as $key => [$label, $n])
            <a href="{{ request()->fullUrlWithQuery(['status' => $key ?: null, 'page' => null]) }}"
               @class(['btn btn-sm', 'btn-dark' => ($status ?? '') === $key, 'btn-ghost bg-surface' => ($status ?? '') !== $key])>
                {{ $label }} <span class="tabular opacity-60">{{ $n }}</span>
            </a>
        @endforeach
        <form method="GET" class="ml-auto">
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="monster" class="input w-auto rounded-full" onchange="this.form.submit()">
                <option value="">Semua monster</option>
                @foreach ($monsters as $m)<option value="{{ $m->id }}" @selected(request('monster') == $m->id)>{{ $m->mascot_name }}</option>@endforeach
            </select>
        </form>
    </div>

    @if ($photos->isEmpty())
        <div class="card"><x-empty icon="image" title="Tidak ada foto" text="Foto yang diunggah pemain dari Galeri Foto aplikasi akan muncul di sini." /></div>
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6" x-data="{ view: null }">
            @foreach ($photos as $p)
                <div class="card group p-0">
                    <button type="button" class="relative block aspect-[3/4] w-full overflow-hidden rounded-t-3xl bg-surface-2" @click="view = @js(['url' => $p->url(), 'name' => $p->user->name, 'monster' => $p->monster?->mascot_name])">
                        <img src="{{ $p->thumbUrl() }}" alt="" loading="lazy" @class(['size-full object-cover transition group-hover:scale-[1.03]', 'opacity-40 grayscale' => $p->isHidden()])>
                        @if ($p->isHidden())
                            <span class="absolute top-3 left-3"><x-badge tone="dark"><x-icon name="eye-off" class="size-3" /> Disembunyikan</x-badge></span>
                        @endif
                    </button>
                    <div class="p-3">
                        <div class="flex items-center gap-2">
                            <x-avatar :user="$p->user" size="size-7" />
                            <a href="{{ route('admin.players.show', $p->user) }}" class="min-w-0 flex-1 truncate text-sm font-medium hover:underline">{{ $p->user->name }}</a>
                        </div>
                        <div class="mt-1.5 truncate text-xs text-ink-3">{{ $p->monster?->mascot_name ?? 'Tanpa maskot' }} · {{ ($p->taken_at ?? $p->created_at)->diffForHumans() }}</div>
                        @if ($p->moderation_note)<div class="mt-1 truncate text-xs text-danger">“{{ $p->moderation_note }}”</div>@endif
                        <div class="mt-3 flex gap-1.5">
                            @if ($p->isHidden())
                                <form method="POST" action="{{ route('admin.photos.unhide', $p) }}" class="flex-1">@csrf
                                    <button class="btn btn-outline btn-sm w-full"><x-icon name="eye" class="size-3.5" /> Tampilkan</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.photos.hide', $p) }}" class="relative flex-1" x-data="{ open: false }" @click.outside="open = false">
                                    @csrf
                                    <button type="button" class="btn btn-ghost btn-sm w-full border border-line" @click="open = !open">
                                        <x-icon name="eye-off" class="size-3.5" /> Sembunyikan
                                    </button>
                                    <div x-show="open" x-cloak x-transition.origin.bottom class="absolute bottom-full left-0 z-20 mb-2 w-64 rounded-2xl border border-line bg-surface p-3 shadow-[var(--shadow-pop)]">
                                        <label class="label text-xs">Catatan moderasi <span class="font-normal text-ink-3">(opsional)</span></label>
                                        <input name="note" maxlength="200" class="input py-2 text-xs" placeholder="mis. Tidak sesuai panduan">
                                        <button class="btn btn-dark btn-sm mt-2 w-full">Sembunyikan foto</button>
                                    </div>
                                </form>
                            @endif
                            <x-confirm-button :action="route('admin.photos.destroy', $p)" method="DELETE" class="btn-danger btn-sm px-2.5"
                                              title="Hapus foto permanen?" message="File foto dihapus dari server. Salinan di HP pemain tidak terpengaruh." confirm="Hapus">
                                <x-icon name="trash" class="size-3.5" />
                            </x-confirm-button>
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- Lightbox --}}
            <div x-show="view" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-night/85 p-6" @click="view = null" @keydown.escape.window="view = null">
                <figure class="max-h-full" @click.stop>
                    <img :src="view?.url" alt="" class="max-h-[80vh] rounded-2xl">
                    <figcaption class="mt-3 text-center text-sm text-white/80" x-text="view ? `${view.name}${view.monster ? ' · ' + view.monster : ''}` : ''"></figcaption>
                </figure>
            </div>
        </div>
        <div class="mt-5">{{ $photos->links() }}</div>
    @endif
</x-layouts.admin>
