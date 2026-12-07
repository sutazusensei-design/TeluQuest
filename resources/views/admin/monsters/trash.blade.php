<x-layouts.admin title="Tempat sampah monster">
    <x-page-header title="Tempat sampah" subtitle="Monster yang dihapus tidak tampil di aplikasi. Pulihkan, atau hapus permanen beserta file dan data tangkapannya."
                   :back="route('admin.monsters.index')" />

    <div class="card overflow-hidden">
        @if ($monsters->isEmpty())
            <x-empty icon="trash" title="Tempat sampah kosong" text="Monster yang dihapus akan muncul di sini." />
        @else
            <table class="table-clean">
                <thead><tr><th>Monster</th><th class="hidden sm:table-cell">Dihapus</th><th class="hidden sm:table-cell">Tangkapan pemain</th><th></th></tr></thead>
                <tbody>
                @foreach ($monsters as $m)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="grid size-11 place-items-center rounded-xl bg-surface-2">
                                    @if ($m->portraitUrl())<img src="{{ $m->portraitUrl() }}" alt="" class="size-10 object-contain grayscale">@endif
                                </span>
                                <div><div class="font-medium">{{ $m->mascot_name }}</div><div class="text-xs text-ink-3">{{ $m->location_name }}</div></div>
                            </div>
                        </td>
                        <td class="hidden text-ink-2 sm:table-cell">{{ $m->deleted_at->diffForHumans() }}</td>
                        <td class="hidden tabular sm:table-cell">{{ $m->captures_count }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('admin.monsters.restore', $m->id) }}">@csrf
                                    <button class="btn btn-outline btn-sm"><x-icon name="restore" class="size-3.5" /> Pulihkan</button>
                                </form>
                                <x-confirm-button :action="route('admin.monsters.force-delete', $m->id)" method="DELETE" class="btn-danger btn-sm"
                                                  title="Hapus permanen?" :message="'Model, potret, dan '.$m->captures_count.' data tangkapan '.$m->mascot_name.' akan dihapus. Tindakan ini tidak bisa dibatalkan.'"
                                                  confirm="Hapus permanen">
                                    Hapus permanen
                                </x-confirm-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-layouts.admin>
