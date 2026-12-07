@php $editing = $decoration->exists; @endphp
<x-layouts.admin :title="$editing ? 'Ubah '.$decoration->name : 'Dekorasi baru'">
    <x-page-header :title="$editing ? 'Ubah '.$decoration->name : ($decoration->type === 'frame' ? 'Bingkai baru' : 'Stiker baru')" :back="route('admin.decorations.index')" />

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.decorations.update', $decoration) : route('admin.decorations.store') }}"
          x-data="{ type: @js(old('type', $decoration->type)) }" class="grid max-w-4xl gap-6 md:grid-cols-[minmax(0,1fr)_280px]">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card card-pad space-y-4">
            <div>
                <span class="label">Jenis</span>
                <div class="grid grid-cols-2 gap-1 rounded-full bg-surface-2 p-1">
                    @foreach (['frame' => 'Bingkai', 'sticker' => 'Stiker'] as $v => $l)
                        <label class="cursor-pointer rounded-full py-2 text-center text-sm font-medium transition" :class="type === '{{ $v }}' ? 'bg-night text-white' : 'text-ink-2'">
                            <input type="radio" name="type" value="{{ $v }}" x-model="type" class="sr-only"> {{ $l }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="label" for="name">Nama</label>
                <input id="name" name="name" value="{{ old('name', $decoration->name) }}" maxlength="40" required @class(['input', 'input-invalid' => $errors->has('name')])>
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2" x-show="type === 'frame'">
                <div>
                    <label class="label" for="scale_mode">Mode skala</label>
                    <select id="scale_mode" name="scale_mode" class="input">
                        <option value="sliced" @selected(old('scale_mode', $decoration->scale_mode) === 'sliced')>Sliced (9-slice, tepi tetap)</option>
                        <option value="stretched" @selected(old('scale_mode', $decoration->scale_mode) === 'stretched')>Stretched (direntangkan)</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="border_scale">Ketebalan tepi</label>
                    <input id="border_scale" name="border_scale" type="number" step="0.05" min="0.25" max="4" value="{{ old('border_scale', $decoration->border_scale) }}" class="input tabular">
                    <p class="hint">1 = sesuai gambar asli</p>
                </div>
            </div>
            <div x-show="type === 'sticker'">
                <label class="label" for="default_size">Ukuran awal di foto</label>
                <div class="relative">
                    <input id="default_size" name="default_size" type="number" min="60" max="900" value="{{ old('default_size', $decoration->default_size) }}" class="input pr-12 tabular">
                    <span class="absolute inset-y-0 right-3 grid place-items-center text-sm text-ink-3">px</span>
                </div>
                <p class="hint">Dalam satuan layar referensi 1080×1920. Pemain tetap bisa mengubah ukurannya.</p>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $decoration->is_active)) class="size-4 accent-[#5cb81e]"> Tampilkan di aplikasi
            </label>
            <div class="flex gap-2 pt-2">
                <button class="btn btn-dark">{{ $editing ? 'Simpan perubahan' : 'Simpan' }}</button>
                <a href="{{ route('admin.decorations.index') }}" class="btn btn-ghost">Batal</a>
            </div>
        </div>

        <div class="space-y-4">
            <label class="card card-pad block cursor-pointer" x-data="imagePicker(@js($editing ? $decoration->imageUrl() : null))"
                   @dragover.prevent="dragging = true" @dragenter.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)">
                <span class="label">Gambar (PNG, JPG, atau WebP)</span>
                <div class="checker mt-1 grid aspect-square place-items-center rounded-2xl border-2 border-dashed p-4 transition hover:border-leaf"
                     :class="dragging ? 'border-leaf bg-lime/10' : 'border-line-strong'">
                    <template x-if="preview"><img :src="preview" alt="" class="max-h-full max-w-full object-contain"></template>
                    <template x-if="!preview"><span class="text-center text-sm text-ink-3"><x-icon name="upload" class="mx-auto mb-2 size-6" />Klik atau seret gambar ke sini</span></template>
                </div>
                <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pick">
                <p class="hint" x-show="name" x-text="name"></p>
                <p class="hint">Maks. 4 MB. JPG tidak punya latar transparan, jadi PNG/WebP lebih cocok untuk stiker berbentuk bebas.</p>
                @error('image') <p class="error">{{ $message }}</p> @enderror
            </label>
            @if ($editing)
                <x-confirm-button :action="route('admin.decorations.destroy', $decoration)" method="DELETE" class="btn-danger w-full"
                                  :title="'Hapus '.$decoration->name.'?'" message="Hiasan ini tidak bisa dipakai lagi di aplikasi. Foto yang sudah tersimpan tidak terpengaruh." confirm="Hapus">
                    <x-icon name="trash" class="size-4" /> Hapus
                </x-confirm-button>
            @endif
        </div>
    </form>
</x-layouts.admin>
