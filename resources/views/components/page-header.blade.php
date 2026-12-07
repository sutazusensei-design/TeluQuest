@props(['title', 'subtitle' => null, 'eyebrow' => null, 'back' => null])
<div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-3 inline-flex items-center gap-1.5 text-sm text-ink-3 hover:text-ink">
                <x-icon name="arrow-left" class="size-4" /> Kembali
            </a>
        @endif
        @if ($eyebrow)
            <div class="eyebrow mb-3">{{ $eyebrow }}</div>
        @endif
        <h1 class="text-3xl font-semibold tracking-tight sm:text-[2.1rem]">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1.5 max-w-2xl text-ink-2">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
