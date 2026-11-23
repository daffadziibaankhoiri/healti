<x-auth-shell
    title="Pendaftaran Berhasil"
    judul="Pendaftaran berhasil dikirim."
    teks="Akun Anda sudah tercatat dan sedang menunggu persetujuan dari Owner apotek."
    :poin="['Data Anda sudah tersimpan', 'Role ditetapkan otomatis oleh sistem', 'Aktif setelah disetujui Owner']"
>
    <div class="auth-heading">
        <h2>Menunggu persetujuan Owner</h2>
        <p>Akun Anda belum dapat digunakan untuk masuk ke aplikasi.</p>
    </div>

    <div role="status" aria-live="polite">
        <div class="auth-success-box">
            <div class="auth-success-icon"><x-icon name="check-circle" /></div>
            <h3>Akun {{ $akun['nama'] }} berhasil didaftarkan</h3>
            <p>Akun baru otomatis berstatus <strong>Staff, menunggu persetujuan Owner</strong>. Demi keamanan, akun belum bisa dipakai untuk masuk sampai disetujui oleh Owner apotek.</p>
            <span class="auth-badge-pending"><x-icon name="clock" /> Menunggu persetujuan Owner</span>
            <ul>
                <li>Email akun: <strong>{{ $akun['email'] }}</strong></li>
                <li>Role yang diberikan: <strong>Staff</strong></li>
                <li>Status: <strong>Belum aktif</strong></li>
            </ul>
        </div>
    </div>

    <p class="auth-alt">Sudah disetujui? <a class="auth-link" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</x-auth-shell>
