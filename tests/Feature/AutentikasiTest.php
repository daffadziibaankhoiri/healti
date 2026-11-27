<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Http\Controllers\AuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutentikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_registrasi_selalu_staff_menunggu_walau_form_dimanipulasi(): void
    {
        $this->post('/register', [
            'nama' => 'Andi Wijaya',
            'email' => 'andi@healti.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'peran' => 'owner',
            'status' => 'aktif',
        ])->assertRedirect(route('register.berhasil'));

        $user = User::query()->where('email', 'andi@healti.id')->firstOrFail();
        $this->assertSame(Peran::Staff, $user->peran);
        $this->assertSame(StatusAkun::Menunggu, $user->status);
        $this->assertNotSame('rahasia123', $user->password);
    }

    public function test_akun_menunggu_dan_nonaktif_tidak_bisa_login(): void
    {
        User::factory()->menunggu()->create(['email' => 'tunggu@healti.id']);
        User::factory()->nonaktif()->create(['email' => 'mati@healti.id']);

        $this->from('/login')->post('/login', ['email' => 'tunggu@healti.id', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Akun Anda belum disetujui Owner.'])
            ->assertCookieMissing(AuthController::COOKIE_TOKEN);

        $this->from('/login')->post('/login', ['email' => 'mati@healti.id', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi Owner.']);

        $this->assertGuest();
    }

    public function test_password_salah_ditolak(): void
    {
        User::factory()->create(['email' => 'a@healti.id']);

        $this->from('/login')->post('/login', ['email' => 'a@healti.id', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah. Silakan periksa kembali data Anda.']);
    }

    public function test_login_memberi_cookie_jwt_yang_dipakai_request_berikutnya(): void
    {
        User::factory()->create(['email' => 'a@healti.id']);

        $response = $this->post('/login', ['email' => 'a@healti.id', 'password' => 'password'])
            ->assertRedirect(route('dashboard'))
            ->assertCookie(AuthController::COOKIE_TOKEN);

        $token = $response->getCookie(AuthController::COOKIE_TOKEN, decrypt: true)->getValue();
        $this->assertTrue($response->getCookie(AuthController::COOKIE_TOKEN, decrypt: true)->isHttpOnly());

        $this->app['auth']->forgetGuards();
        $this->withCookie(AuthController::COOKIE_TOKEN, $token)->get('/dashboard')->assertOk();
    }

    public function test_tiga_kali_gagal_mengunci_login_30_detik(): void
    {
        User::factory()->create(['email' => 'a@healti.id']);
        $gagal = fn () => $this->from('/login')->post('/login', ['email' => 'a@healti.id', 'password' => 'salah']);

        $gagal()->assertSessionHasErrors(['email' => 'Email atau password salah. Silakan periksa kembali data Anda.']);
        $gagal();
        $gagal()->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan gagal. Coba lagi dalam 30 detik.']);

        // Password benar pun ditolak selama masih terkunci.
        $this->from('/login')->post('/login', ['email' => 'a@healti.id', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(31)->seconds();
        $this->from('/login')->post('/login', ['email' => 'a@healti.id', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_login_berhasil_mereset_hitungan_gagal(): void
    {
        User::factory()->create(['email' => 'a@healti.id']);
        $gagal = fn () => $this->from('/login')->post('/login', ['email' => 'a@healti.id', 'password' => 'salah']);

        $gagal();
        $gagal();
        $this->post('/login', ['email' => 'a@healti.id', 'password' => 'password']);
        $this->post('/logout');
        $this->app['auth']->forgetGuards();

        $gagal()->assertSessionHasErrors(['email' => 'Email atau password salah. Silakan periksa kembali data Anda.']);
    }

    public function test_satu_ip_dibatasi_20_percobaan_per_menit_walau_emailnya_berbeda(): void
    {
        foreach (range(1, 20) as $percobaan) {
            $this->from('/login')->post('/login', ['email' => "orang{$percobaan}@healti.id", 'password' => 'salah']);
        }

        $this->from('/login')->post('/login', ['email' => 'lain@healti.id', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan masuk dari perangkat ini. Coba lagi dalam 1 menit.']);
    }

    public function test_logout_menghapus_cookie_token(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect(route('login'))
            ->assertCookieExpired(AuthController::COOKIE_TOKEN);
    }

    public function test_akun_yang_dinonaktifkan_saat_login_langsung_dikeluarkan(): void
    {
        $this->actingAs(User::factory()->nonaktif()->create())
            ->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi Owner.']);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/')->assertOk()->assertSee('Masuk ke Aplikasi');
    }
}
