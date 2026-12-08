@php
    $total = max(1, $monsters->count());
    $owned = $captures->count();
    $pct = min(100, round($owned / $total * 100));
@endphp
<x-layouts.admin :title="$player->name">
    <x-page-header :title="$player->name" :subtitle="$player->email" :back="route('admin.players.index')">
        <x-slot:actions>
            @if ($player->is_demo_tester)
                <x-badge tone="lime">Akun presentasi · Demo Mode</x-badge>
            @endif
            @if ($player->isSuspended())
                <form method="POST" action="{{ route('admin.players.unsuspend', $player) }}">@csrf
                    <button class="btn btn-primary"><x-icon name="check" class="size-4" /> Aktifkan kembali</button>
                </form>
            @else
                <div x-data="{ open: false }">
                    <button type="button" class="btn btn-ghost" @click="open = true"><x-icon name="ban" class="size-4" /> Suspend</button>
                    <div x-show="open" x-cloak class="fixed inset-0 z-50 grid place-items-center p-4" @keydown.escape.window="open = false">
                        <div class="absolute inset-0 bg-night/45" @click="open = false"></div>
                        <form method="POST" action="{{ route('admin.players.suspend', $player) }}" class="relative w-full max-w-md rounded-3xl bg-surface p-6 shadow-[var(--shadow-pop)]">
                            @csrf
                            <h3 class="text-lg font-semibold">Suspend {{ $player->name }}?</h3>
                            <p class="mt-1 text-sm text-ink-2">Pemain langsung keluar dari aplikasi dan tidak bisa login sampai diaktifkan lagi. Alasan ditampilkan ke pemain.</p>
                            <label class="label mt-4" for="reason">Alasan</label>
                            <input id="reason" name="reason" required maxlength="200" class="input" placeholder="mis. Memalsukan lokasi GPS">
                            @error('reason') <p class="error">{{ $message }}</p> @enderror
                            <div class="mt-6 flex justify-end gap-2">
                                <button type="button" class="btn btn-ghost" @click="open = false">Batal</button>
                                <button class="btn bg-danger text-white hover:bg-[#c23223]">Suspend akun</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
            <x-confirm-button :action="route('admin.players.reset', $player)" class="btn-ghost"
                              title="Kosongkan koleksi?" :message="'Semua '.$owned.' kartu Dex, riwayat pertemuan, dan achievement '.$player->name.' akan dihapus. Foto tidak ikut terhapus.'"
                              confirm="Kosongkan">
                <x-icon name="restore" class="size-4" /> Reset koleksi
            </x-confirm-button>
            <x-confirm-button :action="route('admin.players.destroy', $player)" method="DELETE" class="btn-danger"
                              title="Hapus akun permanen?" :message="'Akun, koleksi, achievement, dan semua foto '.$player->name.' dihapus. Tindakan ini tidak bisa dibatalkan.'"
                              confirm="Hapus akun">
                <x-icon name="trash" class="size-4" /> Hapus akun
            </x-confirm-button>
        </x-slot:actions>
    </x-page-header>

    @if ($player->isSuspended())
        <div class="mb-4 flex items-center gap-3 rounded-2xl border border-danger/25 bg-danger-soft px-4 py-3 text-sm text-danger">
            <x-icon name="ban" class="size-4" />
            Disuspend {{ $player->suspended_at?->diffForHumans() }} — “{{ $player->suspended_reason }}”
        </div>
    @endif

    <div class="grid gap-4 xl:grid-cols-[360px_minmax(0,1fr)]">
        <div class="space-y-4">
            {{-- Kartu profil --}}
            <div class="relative overflow-hidden rounded-3xl bg-grad-card p-6 text-white" style="box-shadow: var(--shadow-card)">
                <div class="flex items-center gap-4">
                    <x-avatar :user="$player" size="size-16" class="ring-white/30" />
                    <div class="min-w-0">
                        <div class="truncate text-lg font-semibold">{{ $player->name }}</div>
                        <div class="text-sm text-white/70">Bergabung {{ $player->created_at->translatedFormat('j M Y') }}</div>
                    </div>
                </div>
                <div class="mt-6 text-xs text-white/70">Kelengkapan Monster Dex</div>
                <div class="mt-1 flex items-end gap-2">
                    <span class="text-4xl font-semibold tabular">{{ $pct }}%</span>
                    <span class="mb-1 text-sm text-white/75 tabular">{{ $owned }}/{{ $total }} monster</span>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-night/30"><div class="h-full rounded-full bg-lime" style="width: {{ max(2, $pct) }}%"></div></div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <x-stat label="Pertemuan" :value="$encounters" icon="target" />
                <x-stat label="Foto" :value="$player->photos_count" icon="camera" />
                <x-stat label="Achievement" :value="$player->achievements_count" icon="trophy" />
                <x-stat variant="night" label="Poin" :value="$points" icon="star" />
            </div>

            <div class="card card-pad text-sm">
                <dl class="space-y-2.5">
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">Terakhir aktif</dt><dd>{{ $player->last_active_at?->diffForHumans() ?? '–' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">Login</dt><dd>{{ $player->google_id && ! str_starts_with($player->google_id, 'demo-') ? 'Google' : 'Email & kata sandi' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">Tangkapan mode demo</dt><dd class="tabular">{{ $captures->where('via_mock', true)->count() }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-3">ID pemain</dt><dd class="font-mono text-xs">#{{ $player->id }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold">Monster Dex</h2>
                    <span class="text-sm text-ink-3">Kartu abu = belum ditemukan</span>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($monsters as $m)
                        @php $c = $captures->get($m->id); @endphp
                        <x-dex-card :monster="$m" :locked="! $c" :meta="$c ? $c->first_captured_at->translatedFormat('j M Y').' · '.$c->encounter_count.'×' : 'Terkunci'" />
                    @endforeach
                </div>
            </div>

            <div class="grid items-start gap-4 lg:grid-cols-2">
                <div class="card card-pad">
                    <h2 class="mb-3 font-semibold">Riwayat pertemuan</h2>
                    <ol class="relative space-y-3 border-l border-line pl-5">
                        @forelse ($timeline as $e)
                            <li class="relative">
                                <span class="absolute top-1 -left-[25px] size-2.5 rounded-full ring-4 ring-surface" style="background: {{ $e->monster->color() }}"></span>
                                <div class="text-sm"><span class="font-medium">{{ $e->monster->mascot_name }}</span> <span class="text-ink-3">· {{ $e->monster->location_name }}</span></div>
                                <div class="text-xs text-ink-3">{{ $e->captured_at->translatedFormat('j M Y, H:i') }} @if ($e->via_mock)· <span class="text-[#8a5c00]">demo</span>@endif</div>
                            </li>
                        @empty
                            <li class="text-sm text-ink-3">Belum ada pertemuan.</li>
                        @endforelse
                    </ol>
                </div>
                <div class="card overflow-hidden">
                    <div class="card-pad pb-3"><h2 class="font-semibold">Lokasi tangkapan pertama</h2></div>
                    @if ($mapPoints->isEmpty())
                        <x-empty icon="pin" title="Belum ada data lokasi" class="py-10" />
                    @else
                        <div x-data="monsterMap(@js($mapPoints))"><div x-ref="map" class="h-72 w-full"></div></div>
                    @endif
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="mb-4 font-semibold">Achievement</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($achievements as $a)
                        @php $u = $unlocked->get($a->id); @endphp
                        <div @class(['flex items-center gap-3 rounded-2xl border p-3', 'border-line' => $u, 'border-dashed border-line opacity-55' => ! $u])>
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl" style="background: {{ $u ? $a->color : '#dfe1d8' }}; color: {{ $u ? '#121411' : '#868b80' }}">
                                <x-icon :name="$a->icon" class="size-5" />
                            </span>
                            <div class="min-w-0 text-sm">
                                <div class="truncate font-medium">{{ $a->name }}</div>
                                <div class="truncate text-xs text-ink-3">{{ $u ? 'Terbuka '.\Illuminate\Support\Carbon::parse($u->pivot->unlocked_at)->translatedFormat('j M Y') : $a->ruleSummary() }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card card-pad">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold">Foto</h2>
                    <a href="{{ route('admin.photos.index') }}" class="btn btn-ghost btn-sm">Moderasi <x-icon name="chevron-right" class="size-3.5" /></a>
                </div>
                @if ($photos->isEmpty())
                    <p class="text-sm text-ink-3">Belum ada foto yang diunggah.</p>
                @else
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                        @foreach ($photos as $ph)
                            <a href="{{ $ph->url() }}" target="_blank" class="relative aspect-[3/4] overflow-hidden rounded-2xl bg-surface-2">
                                <img src="{{ $ph->thumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                                @if ($ph->isHidden())<span class="absolute inset-0 grid place-items-center bg-night/60 text-[11px] text-white">Disembunyikan</span>@endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.admin>
