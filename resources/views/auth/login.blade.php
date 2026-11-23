<x-auth-shell
    title="Masuk"
    judul="Kelola apotek dengan lebih rapi dan aman."
    teks="Satu tempat untuk memantau stok obat, transaksi, hingga laporan penjualan apotek Anda."
    :poin="['Stok obat terpantau real-time', 'Transaksi kasir lebih cepat', 'Laporan penjualan otomatis']"
>
    <div class="auth-heading">
        <h2>Masuk ke akun Anda</h2>
        <p>Gunakan email dan password yang terdaftar untuk mengakses dashboard apotek.</p>
    </div>

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="auth-field">
            <label class="auth-label" for="login-email">Email</label>
            <div class="auth-input-wrap">
                <input class="auth-input" id="login-email" name="email" type="email" autocomplete="username"
                    placeholder="contoh@healti.id" value="{{ old('email') }}" required
                    @error('email') aria-invalid="true" aria-describedby="login-error" @enderror>
            </div>
        </div>

        <x-password-input id="login-password" name="password" label="Password" autocomplete="current-password" placeholder="Masukkan password Anda" />

        <button class="auth-submit" type="submit">Masuk <x-icon name="arrow-right" /></button>

        <div aria-live="assertive" aria-atomic="true">
            @if ($errors->any())
                <p class="auth-message error" id="login-error"><x-icon name="alert-circle" /><span>{{ $errors->first() }}</span></p>
            @endif
        </div>
    </form>

    <p class="auth-alt">Belum punya akun? <a class="auth-link" href="{{ route('register') }}">Daftar di sini</a></p>
</x-auth-shell>
