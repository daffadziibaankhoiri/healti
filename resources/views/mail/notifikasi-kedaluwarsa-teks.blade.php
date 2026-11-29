HealTI - Notifikasi Kedaluwarsa Obat
Hasil pengecekan stok per {{ $tanggal->translatedFormat('l, j F Y') }}.

@foreach (['SUDAH KEDALUWARSA (tarik dari rak)' => $sudahKedaluwarsa, 'SEGERA KEDALUWARSA (jual lebih dulu)' => $segeraKedaluwarsa] as $judul => $daftar)
@continue($daftar->isEmpty())
{{ $judul }}: {{ $daftar->count() }} batch
@foreach ($daftar as $baris)
- {{ $baris['obat'] }} (batch {{ $baris['no_batch'] }}): {{ $baris['tgl_kedaluwarsa']->translatedFormat('j M Y') }}, {{ $baris['sisa_hari'] < 0 ? 'lewat '.abs($baris['sisa_hari']).' hari' : ($baris['sisa_hari'] === 0 ? 'hari ini' : $baris['sisa_hari'].' hari lagi') }}, stok {{ $baris['stok'] }} {{ $baris['satuan'] }}
@endforeach

@endforeach
Buka notifikasi: {{ route('notifikasi.index') }}

Email otomatis dari HealTI. Penerima dan jadwal dapat diubah di {{ route('pengaturan.index') }}
