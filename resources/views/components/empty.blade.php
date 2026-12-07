@props(['icon' => 'monster', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-14 text-center']) }}>
    <div class="mb-4 grid size-14 place-items-center rounded-2xl bg-lime-wash text-leaf-deep">
        <x-icon :name="$icon" class="size-6" />
    </div>
    <div class="font-semibold">{{ $title }}</div>
    @if ($text)
        <p class="mt-1 max-w-sm text-sm text-ink-3">{{ $text }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
