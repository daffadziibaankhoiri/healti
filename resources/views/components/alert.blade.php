@props(['tone' => 'info'])

@php
    $labels = ['success' => 'Berhasil', 'error' => 'Gagal', 'warning' => 'Peringatan', 'info' => 'Informasi'];
    $icons = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert-triangle', 'info' => 'info'];
@endphp

<div class="alert-live-region" aria-live="{{ in_array($tone, ['error', 'warning']) ? 'assertive' : 'polite' }}" aria-atomic="true">
    <div class="alert-toast alert-toast-{{ $tone }}" data-alert>
        <span class="alert-toast-icon"><x-icon :name="$icons[$tone]" /></span>
        <div class="alert-toast-copy">
            <strong>{{ $labels[$tone] }}</strong>
            <span>{{ $slot }}</span>
        </div>
        <button type="button" class="alert-toast-close" data-alert-close aria-label="Tutup notifikasi {{ $labels[$tone] }}">
            <x-icon name="x" />
        </button>
    </div>
</div>
