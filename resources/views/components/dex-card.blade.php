{{-- Kartu Dex mini seperti di aplikasi. $locked = siluet. --}}
@props(['monster', 'locked' => false, 'meta' => null])
@php $c = $locked ? '#C9CCC0' : $monster->color(); @endphp
<div {{ $attributes->merge(['class' => 'relative rounded-[1.35rem] p-[5px]']) }} style="background: {{ $c }}">
    <div class="relative flex h-full flex-col rounded-[1.05rem] px-3 pt-2.5 pb-3" style="background: color-mix(in srgb, {{ $c }} 16%, white)">
        <div class="flex items-center justify-between gap-1 text-[11px] font-semibold" style="color: color-mix(in srgb, {{ $c }} 60%, black)">
            <span class="tabular">{{ $monster->dexLabel() }}</span>
            <span class="max-w-[62%] truncate rounded-full px-2 py-0.5 text-[9px] tracking-wide text-white uppercase" style="background: {{ $locked ? '#a9ada2' : $c }}">{{ $locked ? 'Terkunci' : $monster->category }}</span>
        </div>
        <div class="dex-portrait relative mx-auto my-1.5 grid aspect-square w-full place-items-center rounded-full" style="background-color: color-mix(in srgb, {{ $c }} 30%, white)">
            @if ($monster->portraitUrl())
                <img src="{{ $monster->portraitUrl() }}" alt="" class="w-[92%] object-contain" @if ($locked) style="filter: brightness(0); opacity: .78" @endif loading="lazy">
            @else
                <x-icon name="monster" class="size-10 text-ink/25" />
            @endif
        </div>
        <div class="truncate text-center text-sm font-semibold">{{ $locked ? '???' : $monster->mascot_name }}</div>
        @if ($meta)
            <div class="mt-0.5 truncate text-center text-[11px] text-ink-3">{{ $meta }}</div>
        @endif
    </div>
</div>
