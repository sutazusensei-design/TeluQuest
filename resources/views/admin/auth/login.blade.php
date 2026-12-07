<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · TeluQuest Admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
    {{-- Panel kiri: pernyataan produk + kartu gradien --}}
    <section class="relative hidden overflow-hidden bg-night p-10 text-white lg:flex lg:flex-col">
        <div class="bg-grad-glow pointer-events-none absolute inset-0"></div>
        <div class="relative flex items-center gap-2.5">
            <span class="grid size-9 place-items-center rounded-xl bg-lime text-night"><x-icon name="monster" class="size-5" /></span>
            <span class="text-lg font-semibold">Telu<span class="text-lime">Quest</span></span>
        </div>

        <div class="relative mt-auto max-w-lg">
            <div class="eyebrow mb-5 bg-white/10">Dashboard pengelola</div>
            <h1 class="text-[2.6rem] leading-[1.08] font-semibold tracking-tight">
                Atur maskot kampus, <span class="text-lime">pantau pemain</span>, dan jaga konten tetap rapi.
            </h1>
            <p class="mt-4 text-white/60">Semua perubahan di sini langsung dipakai aplikasi AR TeluQuest tanpa perlu build ulang.</p>
        </div>

        {{-- Kartu bergaya "kartu bank" seperti referensi --}}
        <div class="relative mt-12 mb-4 h-56">
            <div class="absolute top-6 left-0 w-80 rotate-[-6deg] rounded-3xl bg-grad-card p-6 shadow-2xl">
                <div class="text-xs text-white/70">Monster aktif</div>
                <div class="mt-1 text-4xl font-semibold tabular">{{ \App\Models\Monster::active()->count() }}</div>
                <div class="mt-10 flex items-end justify-between text-xs text-white/75">
                    <span>Telkom University · Bandung</span><x-icon name="pin" class="size-4" />
                </div>
            </div>
            <div class="absolute top-0 left-56 w-72 rotate-[4deg] rounded-3xl bg-grad-lime p-6 text-ink shadow-2xl">
                <div class="text-xs text-ink/60">Pemain terdaftar</div>
                <div class="mt-1 text-4xl font-semibold tabular">{{ \App\Models\User::count() }}</div>
                <div class="mt-10 flex items-end justify-between text-xs text-ink/70">
                    <span>Akun aplikasi</span><x-icon name="users" class="size-4" />
                </div>
            </div>
        </div>
    </section>

    {{-- Form --}}
    <section class="flex items-center justify-center p-6 sm:p-10">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex items-center gap-2.5 lg:hidden">
                <span class="grid size-9 place-items-center rounded-xl bg-night text-lime"><x-icon name="monster" class="size-5" /></span>
                <span class="text-lg font-semibold">Telu<span class="text-leaf-deep">Quest</span></span>
            </div>
            <h2 class="text-2xl font-semibold tracking-tight">Masuk ke dashboard</h2>
            <p class="mt-1 text-sm text-ink-2">Khusus pengelola. Pemain masuk lewat aplikasi TeluQuest.</p>

            <form method="POST" action="{{ route('admin.login.attempt') }}" class="mt-8 space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           @class(['input', 'input-invalid' => $errors->has('email')])>
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div x-data="{ show: false }">
                    <label class="label" for="password">Kata sandi</label>
                    <div class="relative">
                        <input id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password" class="input pr-11">
                        <button type="button" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-ink-3 hover:text-ink" @click="show = !show" :aria-label="show ? 'Sembunyikan' : 'Tampilkan'">
                            <x-icon name="eye" class="size-4" x-show="!show" />
                            <x-icon name="eye-off" class="size-4" x-show="show" x-cloak />
                        </button>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-ink-2">
                    <input type="checkbox" name="remember" class="size-4 rounded accent-[#5cb81e]"> Ingat saya
                </label>
                <button class="btn btn-dark w-full py-3">Masuk <x-icon name="arrow-up-right" class="size-4 text-lime" /></button>
            </form>
        </div>
    </section>
</div>
</body>
</html>
