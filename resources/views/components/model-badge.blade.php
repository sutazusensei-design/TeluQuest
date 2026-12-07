@props(['status'])
@switch($status)
    @case('ready') <x-badge tone="success"><x-icon name="cube" class="size-3" /> GLB siap</x-badge> @break
    @case('processing') <x-badge tone="teal"><span class="size-1.5 animate-pulse rounded-full bg-teal"></span> Dikonversi</x-badge> @break
    @case('queued') <x-badge tone="teal"><x-icon name="clock" class="size-3" /> Antre</x-badge> @break
    @case('failed') <x-badge tone="danger"><x-icon name="alert" class="size-3" /> Gagal</x-badge> @break
    @default <x-badge>Belum ada model</x-badge>
@endswitch
