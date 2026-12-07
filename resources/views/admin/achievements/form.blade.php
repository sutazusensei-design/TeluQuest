@php
    $editing = $achievement->exists;
    $params = $achievement->rule_params ?? [];
    $selected = collect(old('monster_ids', $params['monster_ids'] ?? []))->map(fn ($v) => (int) $v)->all();
    $palette = ['#B8F03C', '#5CB81E', '#0F5D6C', '#F2A93B', '#E36414', '#E5383B', '#F15BB5', '#9B5DE5', '#3FA7D6', '#F9C80E'];
@endphp
<x-layouts.admin :title="$editing ? 'Ubah achievement' : 'Achievement baru'">
    <x-page-header :title="$editing ? 'Ubah “'.$achievement->name.'”' : 'Achievement baru'" :back="route('admin.achievements.index')" />

    <form method="POST" action="{{ $editing ? route('admin.achievements.update', $achievement) : route('admin.achievements.store') }}"
          x-data="{ name: @js(old('name', $achievement->name)), desc: @js(old('description', $achievement->description)), icon: @js(old('icon', $achievement->icon)), color: @js(old('color', $achievement->color)), rule: @js(old('rule_type', $achievement->rule_type)), points: @js((int) old('points', $achievement->points)) }"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            <section class="card card-pad space-y-4">
                <h2 class="font-semibold">Tampilan</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="name">Nama</label>
                        <input id="name" name="name" x-model="name" maxlength="60" required @class(['input', 'input-invalid' => $errors->has('name')]) placeholder="mis. Trio TULT">
                        @error('name') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="points">Poin</label>
                        <input id="points" name="points" type="number" min="0" max="1000" x-model="points" class="input tabular">
                    </div>
                </div>
                <div>
                    <label class="label" for="description">Deskripsi</label>
                    <input id="description" name="description" x-model="desc" maxlength="200" required class="input" placeholder="Temui ketiga maskot di Gedung TULT.">
                    @error('description') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <span class="label">Ikon</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Models\Achievement::ICONS as $ic)
                            <label class="grid size-11 cursor-pointer place-items-center rounded-xl border transition" :class="icon === '{{ $ic }}' ? 'border-ink bg-night text-lime' : 'border-line text-ink-2 hover:border-ink-3'">
                                <input type="radio" name="icon" value="{{ $ic }}" x-model="icon" class="sr-only"><x-icon :name="$ic" class="size-5" />
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <span class="label">Warna</span>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($palette as $p)
                            <button type="button" class="size-8 rounded-full ring-offset-2 transition hover:scale-110" style="background: {{ $p }}" :class="color.toUpperCase() === '{{ $p }}' && 'ring-2 ring-ink'" @click="color = '{{ $p }}'"></button>
                        @endforeach
                        <input name="color" x-model="color" maxlength="7" class="input w-28 font-mono uppercase">
                    </div>
                </div>
            </section>

            <section class="card card-pad space-y-4">
                <h2 class="font-semibold">Syarat</h2>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (\App\Models\Achievement::RULES as $key => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-2xl border px-4 py-3 text-sm transition" :class="rule === '{{ $key }}' ? 'border-leaf bg-lime-wash' : 'border-line hover:border-ink-3'">
                            <input type="radio" name="rule_type" value="{{ $key }}" x-model="rule" class="accent-[#5cb81e]"> {{ $label }}
                        </label>
                    @endforeach
                </div>

                <div x-show="['total_captures','photo_count','total_encounters'].includes(rule)">
                    <label class="label" for="count">Jumlah yang harus dicapai</label>
                    <input id="count" name="count" type="number" min="1" max="1000" value="{{ old('count', $params['count'] ?? 3) }}" class="input w-40 tabular">
                    @error('count') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div x-show="rule === 'category_complete'" x-cloak>
                    <label class="label" for="category">Kategori</label>
                    <select id="category" name="category" class="input w-auto">
                        @foreach ($categories as $c)<option @selected(old('category', $params['category'] ?? null) === $c)>{{ $c }}</option>@endforeach
                    </select>
                    @error('category') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div x-show="rule === 'monster_set'" x-cloak>
                    <span class="label">Monster yang harus ditangkap semuanya</span>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($monsters as $m)
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-2xl border border-line p-2 text-sm has-[:checked]:border-leaf has-[:checked]:bg-lime-wash">
                                <input type="checkbox" name="monster_ids[]" value="{{ $m->id }}" @checked(in_array($m->id, $selected, true)) class="accent-[#5cb81e]">
                                @if ($m->portraitUrl())<img src="{{ $m->portraitUrl() }}" alt="" class="size-8 object-contain">@endif
                                <span class="truncate">{{ $m->mascot_name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('monster_ids') <p class="error">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-8 xl:self-start">
            <div class="relative overflow-hidden rounded-3xl bg-night p-6 text-white">
                <div class="bg-grad-glow pointer-events-none absolute inset-0 opacity-70"></div>
                <div class="relative text-xs tracking-wide text-white/55 uppercase">Pratinjau di aplikasi</div>
                <div class="relative mt-5 flex items-center gap-4">
                    <span class="grid size-16 shrink-0 place-items-center rounded-2xl text-ink" :style="`background:${color}`">
                        @foreach (\App\Models\Achievement::ICONS as $ic)
                            <x-icon :name="$ic" class="size-8" x-show="icon === '{{ $ic }}'" />
                        @endforeach
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs text-lime">Achievement terbuka!</div>
                        <div class="truncate text-lg font-semibold" x-text="name || 'Nama achievement'"></div>
                        <div class="line-clamp-2 text-sm text-white/65" x-text="desc || 'Deskripsi singkat'"></div>
                    </div>
                </div>
                <div class="relative mt-5 inline-flex rounded-full bg-lime px-3 py-1 text-xs font-semibold text-ink tabular" x-text="`+${points} poin`"></div>
            </div>
            <div class="card card-pad space-y-4">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $achievement->is_active)) class="size-4 accent-[#5cb81e]"> Aktif
                </label>
                <button class="btn btn-dark w-full py-3">{{ $editing ? 'Simpan perubahan' : 'Buat achievement' }}</button>
            </div>
            @if ($editing)
                <x-confirm-button :action="route('admin.achievements.destroy', $achievement)" method="DELETE" class="btn-danger w-full"
                                  :title="'Hapus “'.$achievement->name.'”?'" message="Achievement ini juga hilang dari profil pemain yang sudah membukanya." confirm="Hapus">
                    <x-icon name="trash" class="size-4" /> Hapus achievement
                </x-confirm-button>
            @endif
        </aside>
    </form>
</x-layouts.admin>
