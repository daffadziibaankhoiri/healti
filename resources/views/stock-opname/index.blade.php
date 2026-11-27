<x-layouts.app title="Stock Opname">
    <section class="page-heading">
        <div>
            <p class="eyebrow">MANAJEMEN APOTEK</p>
            <h1>Stock Opname</h1>
            <p class="subtitle">Cocokkan stok sistem dengan stok fisik, lalu ajukan retur obat kedaluwarsa ke supplier.</p>
        </div>
    </section>

    <nav class="tabs" aria-label="Menu stock opname">
        @foreach (['opname' => ['Stock Opname', 'clipboard-list'], 'retur' => ['Retur ke Supplier', 'rotate-ccw']] as $id => [$label, $icon])
            <a href="{{ route('stock-opname.index', $id === 'retur' ? ['tab' => 'retur'] : []) }}" @class(['tab', 'active' => $tab === $id])
                @if ($tab === $id) aria-current="page" @endif><x-icon :name="$icon" /> {{ $label }}</a>
        @endforeach
    </nav>

    @include($tab === 'retur' ? 'stock-opname._retur' : 'stock-opname._opname')
</x-layouts.app>
