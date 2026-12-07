{{-- Tombol yang mengirim form ke $action setelah konfirmasi di dialog global. --}}
@props(['action', 'method' => 'POST', 'title', 'message' => '', 'confirm' => 'Ya, lanjutkan', 'tone' => 'danger'])
<form method="POST" action="{{ $action }}" class="inline">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif
    <button type="button" {{ $attributes->merge(['class' => 'btn']) }}
            @click="$store.confirm.ask({ title: @js($title), message: @js($message), confirmLabel: @js($confirm), tone: @js($tone) }, $el.closest('form'))">
        {{ $slot }}
    </button>
</form>
