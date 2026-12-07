@props(['user', 'size' => 'size-9'])
@if ($user->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="" referrerpolicy="no-referrer" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover ring-2 ring-surface"]) }}>
@else
    @php $hue = crc32($user->email) % 3; @endphp
    <span {{ $attributes->merge(['class' => "$size grid shrink-0 place-items-center rounded-full text-xs font-semibold ring-2 ring-surface ".['bg-lime text-ink', 'bg-teal text-white', 'bg-forest text-lime'][$hue]]) }}>{{ $user->initials() }}</span>
@endif
