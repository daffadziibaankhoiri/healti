{{-- Email HTML: inline style + tabel, karena klien email (Gmail, Outlook) mengabaikan <style> dan flex/grid. --}}
@php
    $font = "font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;";
    $grup = [
        ['judul' => 'Sudah kedaluwarsa', 'catatan' => 'Tarik dari rak dan jangan dijual.', 'warna' => '#b33232', 'latar' => '#fdecec', 'daftar' => $sudahKedaluwarsa],
        ['judul' => 'Segera kedaluwarsa', 'catatan' => 'Prioritaskan untuk dijual lebih dulu (FEFO).', 'warna' => '#8a5f00', 'latar' => '#fff4dc', 'daftar' => $segeraKedaluwarsa],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Notifikasi Kedaluwarsa</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;{{ $font }}">
<span style="display:none;max-height:0;overflow:hidden;">{{ $sudahKedaluwarsa->count() }} batch sudah kedaluwarsa, {{ $segeraKedaluwarsa->count() }} batch segera kedaluwarsa.</span>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;">
<tr><td align="center" style="padding:32px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;">

    <tr><td style="padding:0 4px 16px;{{ $font }}font-size:20px;font-weight:700;color:#2474db;">HealTI</td></tr>

    <tr><td style="background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:28px 24px;">
        <h1 style="margin:0 0 6px;{{ $font }}font-size:20px;color:#0f172a;">Notifikasi Kedaluwarsa Obat</h1>
        <p style="margin:0 0 20px;{{ $font }}font-size:14px;color:#475569;">Hasil pengecekan stok per {{ $tanggal->translatedFormat('l, j F Y') }}.</p>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px;">
            <tr>
                @foreach ($grup as $item)
                    <td width="50%" style="padding:{{ $loop->first ? '0 6px 0 0' : '0 0 0 6px' }};">
                        <div style="background:{{ $item['latar'] }};border-radius:10px;padding:14px 16px;">
                            <div style="{{ $font }}font-size:26px;font-weight:700;color:{{ $item['warna'] }};">{{ $item['daftar']->count() }}</div>
                            <div style="{{ $font }}font-size:13px;color:{{ $item['warna'] }};">batch {{ strtolower($item['judul']) }}</div>
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>

        @foreach ($grup as $item)
            @continue($item['daftar']->isEmpty())
            <h2 style="margin:0 0 2px;{{ $font }}font-size:15px;color:{{ $item['warna'] }};">{{ $item['judul'] }}</h2>
            <p style="margin:0 0 10px;{{ $font }}font-size:13px;color:#64748b;">{{ $item['catatan'] }}</p>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:24px;{{ $font }}font-size:13px;">
                <tr>
                    <th align="left" style="padding:8px;border-bottom:2px solid #e2e8f0;color:#64748b;font-weight:600;">Obat</th>
                    <th align="left" style="padding:8px;border-bottom:2px solid #e2e8f0;color:#64748b;font-weight:600;">Kedaluwarsa</th>
                    <th align="right" style="padding:8px;border-bottom:2px solid #e2e8f0;color:#64748b;font-weight:600;">Stok</th>
                </tr>
                @foreach ($item['daftar'] as $baris)
                    <tr>
                        <td style="padding:10px 8px;border-bottom:1px solid #f1f5f9;vertical-align:top;">
                            <div style="color:#0f172a;font-weight:600;">{{ $baris['obat'] }}</div>
                            <div style="color:#64748b;font-size:12px;">Batch {{ $baris['no_batch'] }}</div>
                        </td>
                        <td style="padding:10px 8px;border-bottom:1px solid #f1f5f9;vertical-align:top;">
                            <div style="color:#0f172a;">{{ $baris['tgl_kedaluwarsa']->translatedFormat('j M Y') }}</div>
                            <div style="color:{{ $item['warna'] }};font-size:12px;font-weight:600;">
                                @if ($baris['sisa_hari'] < 0)
                                    Lewat {{ abs($baris['sisa_hari']) }} hari
                                @elseif ($baris['sisa_hari'] === 0)
                                    Hari ini
                                @else
                                    {{ $baris['sisa_hari'] }} hari lagi
                                @endif
                            </div>
                        </td>
                        <td align="right" style="padding:10px 8px;border-bottom:1px solid #f1f5f9;vertical-align:top;color:#0f172a;white-space:nowrap;">{{ $baris['stok'] }} {{ $baris['satuan'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endforeach

        <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:4px auto 0;">
            <tr><td style="background:#2474db;border-radius:8px;">
                <a href="{{ route('notifikasi.index') }}" style="display:inline-block;padding:12px 24px;{{ $font }}font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">Buka Notifikasi di HealTI</a>
            </td></tr>
        </table>
    </td></tr>

    <tr><td style="padding:18px 8px;{{ $font }}font-size:12px;line-height:1.5;color:#94a3b8;text-align:center;">
        Email otomatis dari HealTI, Sistem Manajemen Apotek.<br>
        Penerima, jadwal, dan ambang hari dapat diubah di <a href="{{ route('pengaturan.index') }}" style="color:#64748b;">Pengaturan</a>.
    </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
