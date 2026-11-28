<x-mail::message>
# Notifikasi Kedaluwarsa

Batch obat berikut sudah atau segera kedaluwarsa per {{ today()->translatedFormat('j F Y') }}:

@foreach ($daftarNotifikasi as $notifikasi)
- {{ $notifikasi->pesan }}
@endforeach

<x-mail::button :url="route('notifikasi.index')">
Buka Notifikasi
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
