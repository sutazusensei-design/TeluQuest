@props(['label', 'value', 'icon' => null, 'note' => null, 'variant' => 'plain', 'trend' => null])
@php
    $base = match ($variant) {
        'lime' => 'bg-grad-lime text-ink border-transparent',
        'night' => 'bg-night text-white border-transparent',
        'card' => 'bg-grad-card text-white border-transparent',
        default => 'bg-surface',
    };
    $muted = in_array($variant, ['night', 'card']) ? 'text-white/65' : 'text-ink-2';
@endphp
<div {{ $attributes->merge(['class' => "relative overflow-hidden rounded-3xl border border-line/70 p-5 $base"]) }} style="box-shadow: var(--shadow-card)">
    <div class="flex items-center justify-between">
        <span class="text-sm font-medium {{ $muted }}">{{ $label }}</span>
        @if ($icon)
            <span @class([
                'grid size-9 place-items-center rounded-full',
                'bg-night/10' => $variant === 'lime',
                'bg-white/12' => in_array($variant, ['night', 'card']),
                'bg-lime-wash text-leaf-deep' => $variant === 'plain',
            ])><x-icon :name="$icon" class="size-[18px]" /></span>
        @endif
    </div>
    <div class="mt-3 text-[2.15rem] leading-none font-semibold tracking-tight tabular">{{ $value }}</div>
    @if ($note || $trend !== null)
        <div class="mt-2.5 flex items-center gap-2 text-xs {{ $muted }}">
            @if ($trend !== null)
                <span @class([
                    'rounded-full px-1.5 py-0.5 font-semibold tabular',
                    'bg-lime text-ink' => $trend >= 0 && $variant !== 'lime',
                    'bg-night text-lime' => $trend >= 0 && $variant === 'lime',
                    'bg-danger-soft text-danger' => $trend < 0,
                ])>{{ $trend >= 0 ? '+' : '' }}{{ $trend }}%</span>
            @endif
            {{ $note }}
        </div>
    @endif
</div>
