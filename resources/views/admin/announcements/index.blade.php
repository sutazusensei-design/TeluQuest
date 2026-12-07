@php
    $stateBadge = ['live' => ['success', 'Tayang'], 'scheduled' => ['teal', 'Terjadwal'], 'ended' => ['neutral', 'Berakhir'], 'off' => ['neutral', 'Nonaktif']];
    $kindTone = ['info' => 'neutral', 'event' => 'lime', 'update' => 'teal', 'warning' => 'warning'];
@endphp
<x-layouts.admin title="Pengumuman">
    <x-page-header title="Pengumuman" subtitle="Pesan yang tampil di Main Menu aplikasi sesuai jadwal. Pengumuman yang disematkan tampil paling atas.">
        <x-slot:actions>
            <a href="{{ route('admin.announcements.create') }}" class="btn btn-dark"><x-icon name="plus" class="size-4 text-lime" /> Pengumuman baru</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        @if ($announcements->isEmpty())
            <x-empty icon="megaphone" title="Belum ada pengumuman" text="Umumkan event kampus, pembaruan monster, atau info penting untuk pemain.">
                <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary">Buat pengumuman</a>
            </x-empty>
        @else
            <ul class="divide-y divide-line/70">
                @foreach ($announcements as $a)
                    @php [$tone, $label] = $stateBadge[$a->state()]; @endphp
                    <li class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center">
                        @if ($a->imageUrl())
                            <img src="{{ $a->imageUrl() }}" alt="" class="h-16 w-24 shrink-0 rounded-xl object-cover">
                        @else
                            <span class="grid h-16 w-24 shrink-0 place-items-center rounded-xl bg-grad-card text-white/80"><x-icon name="megaphone" class="size-6" /></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($a->is_pinned)<x-icon name="pinned" class="size-4 text-leaf-deep" />@endif
                                <a href="{{ route('admin.announcements.edit', $a) }}" class="font-semibold hover:underline">{{ $a->title }}</a>
                                <x-badge :tone="$tone">{{ $label }}</x-badge>
                                <x-badge :tone="$kindTone[$a->kind] ?? 'neutral'">{{ \App\Models\Announcement::KINDS[$a->kind] ?? $a->kind }}</x-badge>
                            </div>
                            <p class="mt-0.5 line-clamp-1 text-sm text-ink-2">{{ $a->body }}</p>
                            <div class="mt-1 flex items-center gap-1.5 text-xs text-ink-3">
                                <x-icon name="calendar" class="size-3.5" />
                                {{ $a->starts_at?->translatedFormat('j M Y, H:i') ?? 'Langsung' }} — {{ $a->ends_at?->translatedFormat('j M Y, H:i') ?? 'tanpa batas' }}
                            </div>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <form method="POST" action="{{ route('admin.announcements.toggle', $a) }}">@csrf
                                <button class="btn btn-ghost btn-sm">{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <a href="{{ route('admin.announcements.edit', $a) }}" class="btn btn-ghost btn-sm px-2.5" title="Ubah"><x-icon name="pencil" class="size-4" /></a>
                            <x-confirm-button :action="route('admin.announcements.destroy', $a)" method="DELETE" class="btn-ghost btn-sm px-2.5 text-danger"
                                              title="Hapus pengumuman?" :message="'“'.$a->title.'” akan dihapus.'" confirm="Hapus">
                                <x-icon name="trash" class="size-4" />
                            </x-confirm-button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.admin>
