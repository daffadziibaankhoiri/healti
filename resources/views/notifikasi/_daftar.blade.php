{{-- Item notifikasi seperti NotificationList di prototipe; dipakai popover topbar dan pop-up dashboard. --}}
<div class="notification-items">
    @foreach ($daftar as $notifikasi)
        @php $lewat = $notifikasi->batch->tgl_kedaluwarsa->lt(today()); @endphp
        <div @class(['notification-item', $lewat ? 'danger' : 'warning'])>
            <div class="notification-icon" aria-hidden="true"><x-icon :name="$lewat ? 'alert-circle' : 'alert-triangle'" /></div>
            <div>
                <strong>{{ $notifikasi->batch->obat->nama_obat }} {{ $lewat ? 'sudah kedaluwarsa' : 'mendekati kedaluwarsa' }}</strong>
                <span>{{ $notifikasi->pesan }}</span>
                <small>{{ $notifikasi->tanggal->translatedFormat('j F Y') }}</small>
            </div>
        </div>
    @endforeach
</div>
