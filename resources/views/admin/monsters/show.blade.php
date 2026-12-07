<x-layouts.admin :title="$monster->mascot_name">
    <x-page-header :title="$monster->mascot_name" :subtitle="$monster->dexLabel().' · '.$monster->location_name" :back="route('admin.monsters.index')">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.monsters.toggle', $monster) }}">
                @csrf
                <button class="btn btn-ghost">
                    <x-icon :name="$monster->is_active ? 'eye-off' : 'eye'" class="size-4" />
                    {{ $monster->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            </form>
            <x-confirm-button :action="route('admin.monsters.destroy', $monster)" method="DELETE" class="btn-danger"
                              title="Pindahkan ke tempat sampah?" :message="$monster->mascot_name.' akan hilang dari aplikasi. Data tangkapan pemain tetap tersimpan dan monster bisa dipulihkan.'"
                              confirm="Pindahkan">
                <x-icon name="trash" class="size-4" /> Hapus
            </x-confirm-button>
            <a href="{{ route('admin.monsters.edit', $monster) }}" class="btn btn-dark"><x-icon name="pencil" class="size-4 text-lime" /> Ubah</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
        {{-- Penampil 3D --}}
        <div class="card relative overflow-hidden" data-model-viewer
             x-data="modelStatus(@js(['url' => route('admin.monsters.model-status', $monster), 'status' => $monster->model_status, 'error' => $monster->model_error, 'glb' => $monster->glbUrl(), 'portrait' => $monster->portraitUrl(), 'meta' => $monster->model_meta]))">
            <div class="absolute inset-0" style="background: radial-gradient(70% 60% at 50% 40%, color-mix(in srgb, {{ $monster->color() }} 28%, white) 0%, #f6f7f2 70%)"></div>
            <div class="relative flex items-center justify-between p-5">
                <div class="flex flex-wrap items-center gap-2">
                    <template x-if="status === 'ready'"><x-badge tone="success"><x-icon name="cube" class="size-3" /> GLB siap</x-badge></template>
                    <template x-if="status === 'queued' || status === 'processing'"><x-badge tone="teal"><span class="size-1.5 animate-pulse rounded-full bg-teal"></span> Mengonversi FBX…</x-badge></template>
                    <template x-if="status === 'failed'"><x-badge tone="danger"><x-icon name="alert" class="size-3" /> Konversi gagal</x-badge></template>
                    <template x-if="status === 'none'"><x-badge>Belum ada model</x-badge></template>
                    <span class="text-xs text-ink-3" x-show="meta" x-text="meta ? `${meta.vertices.toLocaleString('id')} verteks · ${meta.meshes} mesh` : ''"></span>
                </div>
                @if ($monster->model_fbx_path)
                    <x-confirm-button :action="route('admin.monsters.reconvert', $monster)" class="btn-ghost btn-sm" tone="info"
                                      title="Konversi ulang model?" message="FBX yang tersimpan akan dikonversi lagi ke GLB dan potret dibuat ulang (kecuali potret unggahan sendiri)." confirm="Konversi ulang">
                        <x-icon name="refresh" class="size-3.5" /> Konversi ulang
                    </x-confirm-button>
                @endif
            </div>
            <div x-show="status === 'ready' && meta?.missing_textures?.length" x-cloak
                 class="relative mx-5 flex items-start gap-2 rounded-2xl bg-amber-soft px-4 py-2.5 text-xs text-[#8a5c00]">
                <x-icon name="alert" class="mt-0.5 size-3.5 shrink-0" />
                <span>Tekstur tidak ditemukan: <b x-text="(meta?.missing_textures || []).join(', ')"></b>. Model tampil tanpa warna. Unggah ulang sebagai .zip berisi FBX + folder teksturnya.</span>
            </div>
            <div class="relative h-[420px]">
                <template x-if="status === 'ready' && glb">
                    <model-viewer :src="glb" camera-controls auto-rotate auto-rotate-delay="1500" rotation-per-second="18deg" shadow-intensity="0.9"
                                  exposure="1.05" environment-image="neutral" interaction-prompt="none" class="size-full" alt="Model 3D {{ $monster->mascot_name }}"></model-viewer>
                </template>
                <template x-if="status !== 'ready'">
                    <div class="grid size-full place-items-center p-8 text-center">
                        <div>
                            <template x-if="portrait"><img :src="portrait" alt="" class="mx-auto mb-4 size-40 object-contain opacity-60"></template>
                            <p class="text-sm text-ink-2" x-show="status === 'queued' || status === 'processing'">Blender sedang mengubah FBX ke GLB. Halaman ini diperbarui otomatis.</p>
                            <p class="mx-auto max-w-md text-sm text-danger" x-show="status === 'failed'" x-text="error"></p>
                            <p class="text-sm text-ink-2" x-show="status === 'none'">Unggah file .fbx lewat tombol Ubah.</p>
                        </div>
                    </div>
                </template>
            </div>
            <div class="relative border-t border-line/70 bg-surface/70 px-5 py-3 text-xs text-ink-3">
                Seret untuk memutar · scroll untuk zoom · tampilan sama dengan yang dimuat aplikasi (GLB)
                @if ($monster->model_original_name) · sumber: {{ $monster->model_original_name }} @endif
            </div>
        </div>

        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <x-stat variant="lime" label="Pemain menemukan" :value="$stats['players']" :note="$stats['percent'].'% dari semua pemain'" />
                <x-stat label="Total pertemuan" :value="$stats['encounters']" :note="$stats['photos'].' foto bersama maskot'" />
            </div>

            <div class="card card-pad">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-semibold">Info lokasi</h2>
                    <x-badge><span class="size-2 rounded-full" style="background: {{ $monster->color() }}"></span>{{ $monster->category }}</x-badge>
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div><dt class="text-ink-3">Koordinat</dt><dd class="font-mono text-xs tabular">{{ number_format($monster->latitude, 6) }}, {{ number_format($monster->longitude, 6) }}</dd></div>
                    <div><dt class="text-ink-3">Radius deteksi</dt><dd class="tabular">{{ $monster->trigger_radius_m }} m (+{{ $monster->exit_hysteresis_m }} m)</dd></div>
                    <div><dt class="text-ink-3">ID POI</dt><dd class="font-mono text-xs">{{ $monster->poi_id }}</dd></div>
                    <div><dt class="text-ink-3">Jarak rata-rata saat ditangkap</dt><dd class="tabular">{{ $stats['avgDistance'] !== null ? number_format($stats['avgDistance'], 1).' m' : '–' }}</dd></div>
                </dl>
                @if ($stats['mock'])
                    <p class="mt-3 rounded-xl bg-amber-soft px-3 py-2 text-xs text-[#8a5c00]">{{ $stats['mock'] }} tangkapan berasal dari mode demo/simulasi.</p>
                @endif
            </div>

            <div class="card card-pad">
                @if ($monster->greeting)<p class="mb-3 text-sm text-ink-2 italic">“{{ $monster->greeting }}”</p>@endif
                <p class="text-sm leading-relaxed">{{ $monster->description ?: 'Belum ada deskripsi.' }}</p>
                @if (! empty($monster->fun_facts))
                    <div class="mt-4 text-xs font-medium tracking-wide text-ink-3 uppercase">Tahukah kamu?</div>
                    <ol class="mt-2 space-y-2 text-sm">
                        @foreach ($monster->fun_facts as $fact)
                            <li class="flex gap-2.5"><span class="grid size-5 shrink-0 place-items-center rounded-full bg-lime text-[10px] font-semibold">{{ $loop->iteration }}</span>{{ $fact }}</li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <div class="card card-pad xl:col-span-2" x-data="chart('line', @js($chart))">
            <h2 class="font-semibold">Pertemuan 30 hari</h2>
            <p class="mb-4 text-sm text-ink-3">Berapa kali {{ $monster->mascot_name }} dimunculkan pemain setiap hari</p>
            <div class="h-60"><canvas x-ref="canvas"></canvas></div>
        </div>
        <div class="card card-pad">
            <h2 class="font-semibold">Penemu pertama</h2>
            <p class="mb-3 text-sm text-ink-3">Pemain yang lebih dulu membuka kartunya</p>
            <ol class="space-y-1">
                @forelse ($firstFinders as $c)
                    <li class="flex items-center gap-3 rounded-2xl px-2 py-1.5 hover:bg-surface-2">
                        <span @class(['grid size-6 place-items-center rounded-full text-[11px] font-semibold tabular', 'bg-lime' => $loop->first, 'bg-surface-2 text-ink-2' => ! $loop->first])>{{ $loop->iteration }}</span>
                        <x-avatar :user="$c->user" size="size-8" />
                        <a href="{{ route('admin.players.show', $c->user) }}" class="min-w-0 flex-1 truncate text-sm font-medium hover:underline">{{ $c->user->name }}</a>
                        <span class="text-xs text-ink-3">{{ $c->first_captured_at->translatedFormat('j M') }}</span>
                    </li>
                @empty
                    <x-empty icon="flag" title="Belum ada yang menemukan" class="py-8" />
                @endforelse
            </ol>
        </div>
    </div>
</x-layouts.admin>
