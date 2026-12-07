@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}TeluQuest Admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" x-data="{ nav: false }">
@php
    $menu = [
        ['Ringkasan', 'admin.dashboard', 'dashboard', 'admin.dashboard'],
        ['Monster', 'admin.monsters.index', 'monster', 'admin.monsters.*'],
        ['Pemain', 'admin.players.index', 'users', 'admin.players.*'],
        ['Peta Sebaran', 'admin.heatmap', 'heatmap', 'admin.heatmap*'],
        ['Moderasi Foto', 'admin.photos.index', 'image', 'admin.photos.*'],
        ['Bingkai & Stiker', 'admin.decorations.index', 'sticker', 'admin.decorations.*'],
        ['Achievement', 'admin.achievements.index', 'trophy', 'admin.achievements.*'],
        ['Pengumuman', 'admin.announcements.index', 'megaphone', 'admin.announcements.*'],
    ];
@endphp

{{-- Sidebar --}}
<div x-show="nav" x-cloak class="fixed inset-0 z-30 bg-night/40 lg:hidden" @click="nav = false"></div>
<aside class="fixed inset-y-3 left-3 z-40 flex w-64 -translate-x-[110%] flex-col rounded-3xl bg-night p-4 text-white transition-transform lg:translate-x-0"
       :class="nav && 'translate-x-0'">
    <a href="{{ route('admin.dashboard') }}" class="mb-7 flex items-center gap-2.5 px-2 pt-1">
        <span class="grid size-9 place-items-center rounded-xl bg-lime text-night">
            <x-icon name="monster" class="size-5" />
        </span>
        <span class="text-lg font-semibold tracking-tight">Telu<span class="text-lime">Quest</span></span>
        <span class="ml-auto rounded-full border border-white/15 px-2 py-0.5 text-[10px] font-medium text-white/55">Admin</span>
    </a>

    <nav class="flex flex-1 flex-col gap-1">
        @foreach ($menu as [$label, $route, $icon, $pattern])
            <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($pattern)])>
                <x-icon :name="$icon" class="size-[18px]" />
                {{ $label }}
            </a>
        @endforeach

        <div class="mt-4 border-t border-white/10 pt-4">
            <a href="{{ url('/docs') }}" target="_blank" class="nav-link">
                <x-icon name="docs" class="size-[18px]" />
                Dokumentasi API
                <x-icon name="arrow-up-right" class="ml-auto size-3.5 opacity-60" />
            </a>
        </div>
    </nav>

    {{-- Kartu admin: gradien teal-hijau seperti kartu di referensi --}}
    <div class="relative mt-4 overflow-hidden rounded-2xl bg-grad-card p-4">
        <div class="text-[11px] tracking-wide text-white/70 uppercase">Masuk sebagai</div>
        <div class="mt-0.5 truncate font-semibold">{{ auth('admin')->user()->name }}</div>
        <div class="truncate text-xs text-white/70">{{ auth('admin')->user()->email }}</div>
        <form method="POST" action="{{ route('admin.logout') }}" class="mt-3">
            @csrf
            <button class="inline-flex items-center gap-1.5 rounded-full bg-night/35 px-3 py-1.5 text-xs font-medium hover:bg-night/55">
                <x-icon name="logout" class="size-3.5" /> Keluar
            </button>
        </form>
    </div>
</aside>

{{-- Konten --}}
<div class="lg:pl-[17.5rem]">
    <header class="sticky top-0 z-20 flex items-center gap-3 bg-canvas/85 px-4 py-3 backdrop-blur lg:hidden">
        <button class="btn btn-ghost -ml-2 px-2" @click="nav = true" aria-label="Buka menu"><x-icon name="menu" /></button>
        <span class="font-semibold">Telu<span class="text-leaf-deep">Quest</span> Admin</span>
    </header>

    <main class="mx-auto max-w-[1360px] px-4 pt-4 pb-16 sm:px-6 lg:px-8 lg:pt-8">
        @if (session('status'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4500)" x-transition.opacity
                 class="mb-5 flex items-center gap-3 rounded-2xl border border-leaf/30 bg-lime-wash px-4 py-3 text-sm text-forest">
                <span class="grid size-6 place-items-center rounded-full bg-lime text-night"><x-icon name="check" class="size-3.5" /></span>
                {{ session('status') }}
                <button class="ml-auto text-forest/60 hover:text-forest" @click="show = false"><x-icon name="x" class="size-4" /></button>
            </div>
        @endif
        @if ($errors->any() && ! isset($hideErrorBanner))
            <div class="mb-5 flex items-start gap-3 rounded-2xl border border-danger/25 bg-danger-soft px-4 py-3 text-sm text-danger">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />
                <div>Periksa kembali isian yang ditandai merah.</div>
            </div>
        @endif

        {{ $slot }}
    </main>
</div>

{{-- Dialog konfirmasi global --}}
<div x-data x-show="$store.confirm.open" x-cloak class="fixed inset-0 z-50 grid place-items-center p-4" @keydown.escape.window="$store.confirm.open = false">
    <div class="absolute inset-0 bg-night/45" x-show="$store.confirm.open" x-transition.opacity @click="$store.confirm.open = false"></div>
    <div class="relative w-full max-w-md rounded-3xl bg-surface p-6 shadow-[var(--shadow-pop)]" x-show="$store.confirm.open" x-transition.scale.95>
        <div class="mb-4 grid size-11 place-items-center rounded-2xl"
             :class="$store.confirm.tone === 'danger' ? 'bg-danger-soft text-danger' : 'bg-lime-soft text-forest'">
            <x-icon name="alert" class="size-5" />
        </div>
        <h3 class="text-lg font-semibold" x-text="$store.confirm.title"></h3>
        <p class="mt-1.5 text-sm text-ink-2" x-text="$store.confirm.message"></p>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" class="btn btn-ghost" @click="$store.confirm.open = false">Batal</button>
            <button type="button" class="btn" :class="$store.confirm.tone === 'danger' ? 'bg-danger text-white hover:bg-[#c23223]' : 'btn-primary'"
                    @click="$store.confirm.accept()" x-text="$store.confirm.confirmLabel"></button>
        </div>
    </div>
</div>
</body>
</html>
