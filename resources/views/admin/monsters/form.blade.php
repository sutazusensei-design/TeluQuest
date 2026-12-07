@php
    $editing = $monster->exists;
    $facts = old('fun_facts', $monster->fun_facts ?: ['']);
    $palette = ['#F2A93B', '#E36414', '#E5383B', '#F15BB5', '#9B5DE5', '#3FA7D6', '#2D7DD2', '#00A6A6', '#5CB81E', '#0D4F23', '#6C757D', '#F9C80E'];
@endphp
<x-layouts.admin :title="$editing ? 'Ubah '.$monster->mascot_name : 'Monster baru'">
    <x-page-header :title="$editing ? 'Ubah '.$monster->mascot_name : 'Monster baru'"
                   :subtitle="$editing ? $monster->dexLabel().' · ID POI '.$monster->poi_id : 'Isi data maskot, tentukan titiknya di peta, lalu unggah model 3D (.fbx atau .zip berisi FBX + tekstur).'"
                   :back="$editing ? route('admin.monsters.show', $monster) : route('admin.monsters.index')" />

    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.monsters.update', $monster) : route('admin.monsters.store') }}"
          x-data="{
              name: @js(old('mascot_name', $monster->mascot_name)),
              location: @js(old('location_name', $monster->location_name)),
              category: @js(old('category', $monster->category)),
              color: @js(old('card_color', $monster->card_color ?: '#5CB81E')),
              facts: @js(array_values($facts)),
              submitting: false,
          }"
          @submit="submitting = true"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            {{-- Identitas --}}
            <section class="card card-pad">
                <h2 class="font-semibold">Identitas</h2>
                <p class="mb-5 text-sm text-ink-3">Nama & tampilan kartu di Monster Dex.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="mascot_name">Nama maskot</label>
                        <input id="mascot_name" name="mascot_name" x-model="name" maxlength="60" required placeholder="mis. Kibo"
                               @class(['input', 'input-invalid' => $errors->has('mascot_name')])>
                        @error('mascot_name') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="location_name">Nama lokasi / gedung</label>
                        <input id="location_name" name="location_name" x-model="location" maxlength="120" required placeholder="mis. Fakultas Informatika (Gedung TULT)"
                               @class(['input', 'input-invalid' => $errors->has('location_name')])>
                        @error('location_name') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="category">Kategori</label>
                        <input id="category" name="category" x-model="category" list="categories" maxlength="40" required class="input">
                        <datalist id="categories">@foreach (\App\Models\Monster::CATEGORIES as $c)<option value="{{ $c }}">@endforeach</datalist>
                        @error('category') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Warna kartu</label>
                        <div class="flex items-center gap-2">
                            <label class="relative size-11 shrink-0 cursor-pointer overflow-hidden rounded-xl border border-line" :style="`background:${color}`">
                                <input type="color" x-model="color" class="absolute inset-0 cursor-pointer opacity-0">
                            </label>
                            <input name="card_color" x-model="color" maxlength="7" class="input font-mono uppercase" pattern="#[0-9A-Fa-f]{6}">
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($palette as $p)
                                <button type="button" class="size-6 rounded-full ring-offset-2 transition hover:scale-110" style="background: {{ $p }}"
                                        :class="color.toUpperCase() === '{{ $p }}' && 'ring-2 ring-ink'" @click="color = '{{ $p }}'" aria-label="{{ $p }}"></button>
                            @endforeach
                        </div>
                        @error('card_color') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    @unless ($editing)
                        <div class="sm:col-span-2">
                            <label class="label" for="poi_id">ID POI <span class="font-normal text-ink-3">(opsional)</span></label>
                            <input id="poi_id" name="poi_id" value="{{ old('poi_id') }}" placeholder="dibuat otomatis dari nama lokasi, mis. poi_gedung_tult" class="input font-mono">
                            <p class="hint">ID tetap yang dipakai aplikasi. Tidak bisa diubah setelah disimpan.</p>
                            @error('poi_id') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    @endunless
                </div>
            </section>

            {{-- Cerita --}}
            <section class="card card-pad">
                <h2 class="font-semibold">Cerita & informasi</h2>
                <p class="mb-5 text-sm text-ink-3">Ditampilkan maskot saat muncul di Mode AR dan di detail kartu Dex.</p>
                <div class="space-y-4">
                    <div>
                        <label class="label" for="greeting">Sapaan pembuka</label>
                        <input id="greeting" name="greeting" value="{{ old('greeting', $monster->greeting) }}" maxlength="300" class="input" placeholder="Halo! Aku Kibo, si penjaga keyboard dari Fakultas Informatika.">
                    </div>
                    <div>
                        <label class="label" for="description">Deskripsi lokasi</label>
                        <textarea id="description" name="description" rows="4" maxlength="2000" class="input" placeholder="2–3 kalimat tentang gedung/lokasi ini.">{{ old('description', $monster->description) }}</textarea>
                    </div>
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="label mb-0">Fakta unik <span class="font-normal text-ink-3">(“Tahukah kamu?”)</span></span>
                            <span class="text-xs text-ink-3" x-text="`${facts.length}/10`"></span>
                        </div>
                        <div class="space-y-2">
                            <template x-for="(fact, i) in facts" :key="i">
                                <div class="flex items-start gap-2">
                                    <span class="mt-2.5 w-5 shrink-0 text-right text-xs text-ink-3 tabular" x-text="i + 1"></span>
                                    <textarea :name="`fun_facts[${i}]`" x-model="facts[i]" rows="2" maxlength="400" class="input"></textarea>
                                    <button type="button" class="btn btn-ghost mt-1 px-2.5" @click="facts.splice(i, 1); if (!facts.length) facts.push('')" aria-label="Hapus fakta">
                                        <x-icon name="x" class="size-4" />
                                    </button>
                                </div>
                            </template>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm mt-3 ml-7" @click="facts.push('')" x-show="facts.length < 10">
                            <x-icon name="plus" class="size-3.5" /> Tambah fakta
                        </button>
                    </div>
                    <div>
                        <label class="label" for="source_urls">Sumber informasi <span class="font-normal text-ink-3">(satu per baris, tidak tampil di aplikasi)</span></label>
                        <textarea id="source_urls" name="source_urls" rows="2" class="input font-mono text-xs">{{ old('source_urls', implode("\n", $monster->source_urls ?? [])) }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Lokasi --}}
            <section class="card overflow-hidden"
                     x-data="mapPicker({ lat: {{ old('latitude', $monster->latitude) }}, lng: {{ old('longitude', $monster->longitude) }}, radius: {{ old('trigger_radius_m', $monster->trigger_radius_m) }}, color: color, watchColor: true, others: @js($others) })">
                <div class="card-pad pb-4">
                    <h2 class="font-semibold">Titik lokasi</h2>
                    <p class="text-sm text-ink-3">Klik peta atau seret pin. Lingkaran hijau = radius tempat monster bisa dimunculkan. Titik abu = monster lain.</p>
                </div>
                <div x-ref="map" class="h-[380px] w-full border-y border-line"></div>
                <div class="card-pad grid gap-4 sm:grid-cols-4">
                    <div>
                        <label class="label" for="latitude">Latitude</label>
                        <input id="latitude" name="latitude" x-model="lat" @change="syncFromInputs()" class="input font-mono tabular" required>
                    </div>
                    <div>
                        <label class="label" for="longitude">Longitude</label>
                        <input id="longitude" name="longitude" x-model="lng" @change="syncFromInputs()" class="input font-mono tabular" required>
                    </div>
                    <div>
                        <label class="label" for="trigger_radius_m">Radius deteksi <span class="font-semibold text-ink tabular" x-text="`${radius} m`"></span></label>
                        <input id="trigger_radius_m" name="trigger_radius_m" type="range" min="3" max="120" step="1" x-model="radius" class="mt-3 w-full accent-[#5cb81e]">
                    </div>
                    <div>
                        <label class="label" for="exit_hysteresis_m">Toleransi keluar</label>
                        <div class="relative">
                            <input id="exit_hysteresis_m" name="exit_hysteresis_m" type="number" min="1" max="30" step="0.5" value="{{ old('exit_hysteresis_m', $monster->exit_hysteresis_m) }}" class="input pr-9 tabular">
                            <span class="absolute inset-y-0 right-3 grid place-items-center text-sm text-ink-3">m</span>
                        </div>
                    </div>
                    @error('latitude') <p class="error sm:col-span-4">{{ $message }}</p> @enderror
                </div>
            </section>

            {{-- Model 3D --}}
            <section class="card card-pad">
                <h2 class="font-semibold">Model 3D & potret</h2>
                <p class="mb-5 text-sm text-ink-3">Unggah <b>.zip</b> berisi FBX + folder tekstur (atau .fbx dengan tekstur tertanam). Dikonversi otomatis ke GLB untuk aplikasi, sekaligus dibuatkan potret kartu Dex.</p>
                <div class="grid gap-4 md:grid-cols-2">
                    <div x-data="modelUpload" class="contents">
                    <div x-show="mobile" x-cloak class="flex gap-3 rounded-2xl border border-amber/50 bg-amber-soft p-4 text-sm md:col-span-2">
                        <x-icon name="alert" class="mt-0.5 size-5 shrink-0 text-amber" />
                        <div>
                            <div class="font-semibold">Unggah model 3D sebaiknya dari laptop/PC</div>
                            <p class="mt-0.5 text-ink-2">Kamu sedang memakai HP/tablet. File FBX/ZIP biasanya besar dan harus berisi folder tekstur yang lengkap, jadi unggahan dari HP sering gagal atau modelnya tampil tanpa warna. Data lain (nama, lokasi, cerita) tetap aman diubah dari HP.</p>
                        </div>
                    </div>
                    <label @click="guard($event)" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)"
                           :class="dragging && 'border-leaf bg-lime-wash'"
                           @class(['flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-4 py-8 text-center transition hover:border-leaf hover:bg-lime-wash',
                                   'border-danger bg-danger-soft/40' => $errors->has('model_fbx'), 'border-line-strong' => ! $errors->has('model_fbx')])>
                        <input type="file" name="model_fbx" accept=".fbx,.zip" class="sr-only" x-ref="input" @change="file = $event.target.files[0]?.name || ''">
                        <span class="mb-3 grid size-12 place-items-center rounded-2xl bg-night text-lime"><x-icon name="cube" class="size-6" /></span>
                        <span class="font-medium" x-text="file || '{{ $editing ? 'Ganti model 3D' : 'Pilih .fbx atau .zip' }}'"></span>
                        <span class="mt-1 text-xs text-ink-3">
                            @if ($editing && $monster->model_original_name)
                                Sekarang: {{ $monster->model_original_name }} ·
                            @endif
                            maks. {{ config('geoar.max_fbx_mb') }} MB
                        </span>
                        @error('model_fbx') <span class="error">{{ $message }}</span> @enderror
                    </label>
                    </div>

                    <div class="flex gap-4 rounded-2xl border border-line p-4" x-data="imagePicker(@js($monster->portraitUrl()))">
                        <div class="grid size-28 shrink-0 place-items-center rounded-2xl" :style="`background: color-mix(in srgb, ${color} 22%, white)`">
                            <template x-if="preview"><img :src="preview" alt="" class="size-24 object-contain"></template>
                            <template x-if="!preview"><x-icon name="image" class="size-7 text-ink/25" /></template>
                        </div>
                        <div class="min-w-0 text-sm">
                            <div class="font-medium">Potret kartu</div>
                            <p class="mt-0.5 text-xs text-ink-3">Otomatis dari model. Unggah PNG transparan bila ingin gambar sendiri.</p>
                            <label class="btn btn-outline btn-sm mt-3">
                                <x-icon name="upload" class="size-3.5" /> Unggah
                                <input type="file" name="portrait" accept="image/png,image/webp,image/jpeg" class="sr-only" @change="pick">
                            </label>
                            @if ($editing && $monster->portrait_is_custom)
                                <label class="mt-2 flex items-center gap-2 text-xs text-ink-2">
                                    <input type="checkbox" name="remove_custom_portrait" value="1" class="accent-[#5cb81e]"> Kembali ke potret otomatis
                                </label>
                            @endif
                            @error('portrait') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Pratinjau + simpan --}}
        <aside class="space-y-4 xl:sticky xl:top-8 xl:self-start">
            <div class="card card-pad">
                <div class="mb-3 text-xs font-medium tracking-wide text-ink-3 uppercase">Pratinjau kartu Dex</div>
                <div class="mx-auto w-48 rounded-[1.35rem] p-[5px]" :style="`background:${color}`">
                    <div class="rounded-[1.05rem] px-3 pt-2.5 pb-3" :style="`background: color-mix(in srgb, ${color} 16%, white)`">
                        <div class="flex items-center justify-between text-[11px] font-semibold" :style="`color: color-mix(in srgb, ${color} 60%, black)`">
                            <span class="tabular">{{ $editing ? $monster->dexLabel() : '#'.str_pad((string) ((int) \App\Models\Monster::withTrashed()->max('dex_number') + 1), 3, '0', STR_PAD_LEFT) }}</span>
                            <span class="max-w-24 truncate rounded-full px-2 py-0.5 text-[9px] tracking-wide text-white uppercase" :style="`background:${color}`" x-text="category || 'Kategori'"></span>
                        </div>
                        <div class="dex-portrait mx-auto my-1.5 grid aspect-square w-full place-items-center rounded-full" :style="`background-color: color-mix(in srgb, ${color} 30%, white)`">
                            @if ($monster->portraitUrl())
                                <img src="{{ $monster->portraitUrl() }}" alt="" class="w-[92%] object-contain">
                            @else
                                <x-icon name="monster" class="size-12 text-ink/25" />
                            @endif
                        </div>
                        <div class="truncate text-center text-sm font-semibold" x-text="name || 'Nama maskot'"></div>
                        <div class="truncate text-center text-[11px] text-ink-3" x-text="location || 'Lokasi'"></div>
                    </div>
                </div>
            </div>

            <div class="card card-pad space-y-4">
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $monster->is_active)) class="mt-0.5 size-4 accent-[#5cb81e]">
                    <span class="text-sm"><span class="font-medium">Aktif di aplikasi</span><br><span class="text-ink-3">Nonaktifkan untuk menyembunyikan sementara tanpa menghapus.</span></span>
                </label>
                <button class="btn btn-dark w-full py-3" :disabled="submitting">
                    <span x-show="!submitting">{{ $editing ? 'Simpan perubahan' : 'Simpan monster' }}</span>
                    <span x-show="submitting" x-cloak>Mengunggah…</span>
                </button>
                <a href="{{ $editing ? route('admin.monsters.show', $monster) : route('admin.monsters.index') }}" class="btn btn-ghost w-full">Batal</a>
            </div>
        </aside>
    </form>
</x-layouts.admin>
