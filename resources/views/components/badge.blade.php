@props(['tone' => 'neutral'])
@php
    $cls = match ($tone) {
        'success' => 'border-leaf/30 bg-lime-wash text-forest',
        'lime' => 'border-transparent bg-lime text-ink',
        'teal' => 'border-teal/20 bg-teal-soft text-teal',
        'danger' => 'border-danger/20 bg-danger-soft text-danger',
        'warning' => 'border-amber/30 bg-amber-soft text-[#8a5c00]',
        'dark' => 'border-transparent bg-night text-white',
        default => 'border-line bg-surface-2 text-ink-2',
    };
@endphp
<span {{ $attributes->merge(['class' => "chip $cls"]) }}>{{ $slot }}</span>
