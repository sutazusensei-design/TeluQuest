<x-layouts.admin title="Achievement">
    <x-page-header title="Achievement" subtitle="Lencana yang terbuka otomatis saat pemain memenuhi syarat. Pemain yang sudah memenuhi syarat langsung mendapatkannya ketika achievement dibuat.">
        <x-slot:actions>
            <a href="{{ route('admin.achievements.create') }}" class="btn btn-dark"><x-icon name="plus" class="size-4 text-lime" /> Achievement baru</a>
        </x-slot:actions>
    </x-page-header>

    @if ($achievements->isEmpty())
        <div class="card"><x-empty icon="trophy" title="Belum ada achievement" /></div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($achievements as $a)
                @php $pct = round($a->users_count / $players * 100); @endphp
                <a href="{{ route('admin.achievements.edit', $a) }}" @class(['card card-pad group block transition hover:-translate-y-0.5', 'opacity-60' => ! $a->is_active])>
                    <div class="flex items-start gap-4">
                        <span class="grid size-14 shrink-0 place-items-center rounded-2xl text-ink" style="background: {{ $a->color }}">
                            <x-icon :name="$a->icon" class="size-7" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="truncate font-semibold group-hover:underline">{{ $a->name }}</span>
                                @unless ($a->is_active)<x-badge>Nonaktif</x-badge>@endunless
                            </div>
                            <p class="mt-0.5 line-clamp-2 text-sm text-ink-2">{{ $a->description }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-night px-2.5 py-1 text-xs font-semibold text-lime tabular">+{{ $a->points }}</span>
                    </div>
                    <div class="mt-4 rounded-2xl bg-surface-2 px-3.5 py-2.5 text-xs text-ink-2">
                        <x-icon name="target" class="mr-1 inline size-3.5 text-leaf-deep" /> {{ $a->ruleSummary() }}
                    </div>
                    <div class="mt-4 flex items-center gap-3">
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-2"><div class="h-full rounded-full" style="width: {{ max(1, $pct) }}%; background: {{ $a->color }}"></div></div>
                        <span class="text-xs text-ink-3 tabular">{{ $a->users_count }} pemain · {{ $pct }}%</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.admin>
