@props(['id', 'title', 'description' => null])

{{-- Dibuka dengan tombol ber-atribut data-modal-open="{{ $id }}". <dialog> bawaan browser sudah mengurus focus trap, Esc, dan pengembalian fokus. --}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class('modal') }}>
    <div class="modal-header">
        <div>
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            @if ($description)
                <p>{{ $description }}</p>
            @endif
        </div>
        <button type="button" class="modal-close" data-modal-close aria-label="Tutup popup">
            <x-icon name="x" width="18" />
        </button>
    </div>
    {{ $slot }}
</dialog>
