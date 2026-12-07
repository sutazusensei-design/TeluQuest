@php $editing = $announcement->exists; @endphp
<x-layouts.admin :title="$editing ? 'Ubah pengumuman' : 'Pengumuman baru'">
    <x-page-header :title="$editing ? 'Ubah pengumuman' : 'Pengumuman baru'" :back="route('admin.announcements.index')" />

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}"
          x-data="{ title: @js(old('title', $announcement->title)), body: @js(old('body', $announcement->body)), kind: @js(old('kind', $announcement->kind)), cta: @js(old('cta_label', $announcement->cta_label)), banner: @js($announcement->imageUrl()) }"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card card-pad space-y-4">
            <div>
                <span class="label">Jenis</span>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Models\Announcement::KINDS as $k => $l)
                        <label class="cursor-pointer rounded-full border px-4 py-1.5 text-sm transition" :class="kind === '{{ $k }}' ? 'border-ink bg-night text-white' : 'border-line text-ink-2'">
                            <input type="radio" name="kind" value="{{ $k }}" x-model="kind" class="sr-only"> {{ $l }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="label" for="title">Judul</label>
                <input id="title" name="title" x-model="title" maxlength="80" required @class(['input', 'input-invalid' => $errors->has('title')])>
                @error('title') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="body">Isi</label>
                <textarea id="body" name="body" x-model="body" rows="5" maxlength="1000" required @class(['input', 'input-invalid' => $errors->has('body')])></textarea>
                <p class="hint text-right tabular" x-text="`${(body || '').length}/1000`"></p>
                @error('body') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="starts_at">Mulai tayang</label>
                    <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $announcement->starts_at?->format('Y-m-d\TH:i')) }}" class="input">
                    <p class="hint">Kosongkan = langsung tayang</p>
                </div>
                <div>
                    <label class="label" for="ends_at">Selesai</label>
                    <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $announcement->ends_at?->format('Y-m-d\TH:i')) }}" @class(['input', 'input-invalid' => $errors->has('ends_at')])>
                    @error('ends_at') <p class="error">{{ $message }}</p> @else <p class="hint">Kosongkan = tanpa batas</p> @enderror
                </div>
                <div>
                    <label class="label" for="cta_label">Teks tombol <span class="font-normal text-ink-3">(opsional)</span></label>
                    <input id="cta_label" name="cta_label" x-model="cta" maxlength="30" class="input" placeholder="Lihat detail">
                    @error('cta_label') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="cta_url">Tautan tombol</label>
                    <input id="cta_url" name="cta_url" type="url" value="{{ old('cta_url', $announcement->cta_url) }}" class="input" placeholder="https://">
                    @error('cta_url') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <span class="label">Gambar <span class="font-normal text-ink-3">(opsional, 16:9)</span></span>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="btn btn-outline btn-sm"><x-icon name="upload" class="size-3.5" /> Pilih gambar
                        <input type="file" name="image" accept="image/*" class="sr-only" @change="banner = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : banner">
                    </label>
                    @if ($editing && $announcement->image_path)
                        <label class="flex items-center gap-1.5 text-xs text-ink-2"><input type="checkbox" name="remove_image" value="1" class="accent-[#5cb81e]" @change="if ($event.target.checked) banner = null"> Hapus gambar</label>
                    @endif
                </div>
                @error('image') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-wrap gap-6 border-t border-line pt-4 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $announcement->is_pinned)) class="size-4 accent-[#5cb81e]"> Sematkan di atas</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $announcement->is_active)) class="size-4 accent-[#5cb81e]"> Aktif</label>
            </div>
            <div class="flex gap-2">
                <button class="btn btn-dark">{{ $editing ? 'Simpan perubahan' : 'Terbitkan' }}</button>
                <a href="{{ route('admin.announcements.index') }}" class="btn btn-ghost">Batal</a>
            </div>
        </div>

        {{-- Pratinjau seperti di Main Menu aplikasi --}}
        <aside class="xl:sticky xl:top-8 xl:self-start">
            <div class="mb-2 text-xs font-medium tracking-wide text-ink-3 uppercase">Pratinjau di Main Menu</div>
            <div class="mx-auto w-[300px] rounded-[2.4rem] border-[10px] border-night bg-[#faf8f5] p-4 shadow-[var(--shadow-pop)]">
                <div class="mb-3 text-center text-sm font-semibold text-leaf-deep">TeluQuest</div>
                <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
                    <template x-if="banner"><img :src="banner" alt="" class="aspect-video w-full object-cover"></template>
                    <div class="p-3.5">
                        <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold"
                              :class="{ 'bg-lime text-ink': kind === 'event', 'bg-teal-soft text-teal': kind === 'update', 'bg-amber-soft text-[#8a5c00]': kind === 'warning', 'bg-surface-2 text-ink-2': kind === 'info' }"
                              x-text="{ info: 'Info', event: 'Event', update: 'Pembaruan', warning: 'Penting' }[kind]"></span>
                        <div class="mt-1.5 font-semibold" x-text="title || 'Judul pengumuman'"></div>
                        <p class="mt-1 line-clamp-4 text-xs text-ink-2" x-text="body || 'Isi pengumuman tampil di sini.'"></p>
                        <template x-if="cta"><div class="mt-3 rounded-full bg-leaf py-2 text-center text-xs font-semibold text-white" x-text="cta"></div></template>
                    </div>
                </div>
                <div class="mt-3 space-y-2" aria-hidden="true">
                    <div class="h-9 rounded-full bg-leaf/80"></div>
                    <div class="h-8 rounded-full bg-white"></div>
                    <div class="h-8 rounded-full bg-white"></div>
                </div>
            </div>
        </aside>
    </form>
</x-layouts.admin>
