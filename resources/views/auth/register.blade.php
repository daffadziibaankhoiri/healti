<x-auth-shell
    title="Daftar Akun"
    judul="Buat akun untuk tim apotek Anda."
    teks="Setiap akun baru akan berstatus Staff dan menunggu persetujuan Owner sebelum dapat digunakan."
    :poin="['Role ditetapkan otomatis', 'Tidak perlu memilih role saat daftar', 'Diaktifkan setelah disetujui Owner']"
>
    <div class="auth-heading">
        <h2>Daftar akun baru</h2>
        <p>Isi data berikut untuk membuat akun. Role akan ditetapkan otomatis oleh sistem.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf
        @foreach ([
            ['register-name', 'nama', 'Nama lengkap', 'text', 'name', 'Contoh: Andi Wijaya'],
            ['register-email', 'email', 'Email', 'email', 'email', 'contoh@healti.id'],
        ] as [$id, $field, $label, $type, $autocomplete, $placeholder])
            <div class="auth-field">
                <label class="auth-label" for="{{ $id }}">{{ $label }}</label>
                <div class="auth-input-wrap">
                    <input class="auth-input" id="{{ $id }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
                        placeholder="{{ $placeholder }}" value="{{ old($field) }}" required
                        @error($field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
                </div>
                @error($field)
                    <p class="auth-field-error" id="{{ $id }}-error"><x-icon name="alert-circle" /> <span>{{ $message }}</span></p>
                @enderror
            </div>
        @endforeach

        <x-password-input id="register-password" name="password" label="Password" autocomplete="new-password"
            placeholder="Minimal 8 karakter" :error="$errors->first('password')"
            hint="Gunakan kombinasi huruf dan angka, minimal 8 karakter." />

        <x-password-input id="register-confirm" name="password_confirmation" label="Konfirmasi password"
            autocomplete="new-password" placeholder="Ulangi password Anda" />

        <button class="auth-submit" type="submit">Buat akun</button>
    </form>

    <p class="auth-alt">Sudah punya akun? <a class="auth-link" href="{{ route('login') }}">Masuk di sini</a></p>
</x-auth-shell>
