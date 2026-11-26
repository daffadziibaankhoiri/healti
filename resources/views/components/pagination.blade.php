@props(['paginator', 'satuan', 'label'])

{{-- Footer paginasi prototipe medika: "Menampilkan X sampai Y dari N" + tombol ‹ 1 2 3 ›. --}}
{{-- shortcut: semua nomor halaman ditampilkan seperti prototipe; pakai onEachSide() bila halamannya sudah puluhan. --}}
<nav class="obat-pagination" aria-label="{{ $label }}">
    <span>Menampilkan {{ $paginator->firstItem() ?? 0 }} sampai {{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} {{ $satuan }}</span>
    @if ($paginator->hasPages())
        <div class="pagination-controls">
            @if ($paginator->onFirstPage())
                <button type="button" class="pagination-button" disabled aria-label="Halaman sebelumnya">‹</button>
            @else
                <a class="pagination-button" href="{{ $paginator->previousPageUrl() }}" aria-label="Halaman sebelumnya">‹</a>
            @endif
            @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $nomor => $url)
                <a @class(['pagination-button', 'active' => $nomor === $paginator->currentPage()]) href="{{ $url }}"
                    aria-label="Halaman {{ $nomor }}" @if ($nomor === $paginator->currentPage()) aria-current="page" @endif>{{ $nomor }}</a>
            @endforeach
            @if ($paginator->hasMorePages())
                <a class="pagination-button" href="{{ $paginator->nextPageUrl() }}" aria-label="Halaman berikutnya">›</a>
            @else
                <button type="button" class="pagination-button" disabled aria-label="Halaman berikutnya">›</button>
            @endif
        </div>
    @endif
</nav>
