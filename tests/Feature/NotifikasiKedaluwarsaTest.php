<?php

namespace Tests\Feature;

use App\Enums\StatusKirim;
use App\Jobs\KirimNotifikasiEmail;
use App\Mail\NotifikasiKedaluwarsa;
use App\Models\Batch;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class NotifikasiKedaluwarsaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_command_hanya_mencatat_batch_berstok_dalam_ambang_dan_tidak_duplikat(): void
    {
        Queue::fake();
        PengaturanNotifikasi::factory()->create(['ambang_hari' => 60, 'tujuan' => 'owner@apotek.test']);
        $segera = Batch::factory()->segeraKedaluwarsa()->create();
        $lewat = Batch::factory()->kedaluwarsa()->create();
        Batch::factory()->segeraKedaluwarsa()->create(['stok' => 0]);
        Batch::factory()->create(['tgl_kedaluwarsa' => today()->addDays(61)]);

        $this->artisan('healti:cek-kedaluwarsa')->assertSuccessful();
        $this->artisan('healti:cek-kedaluwarsa')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$segera->id_batch, $lewat->id_batch], Notifikasi::query()->pluck('id_batch')->all());
        $this->assertStringContainsString('kedaluwarsa dalam 30 hari', Notifikasi::query()->where('id_batch', $segera->id_batch)->value('pesan'));
        Queue::assertPushed(KirimNotifikasiEmail::class, 1);
        Queue::assertPushed(fn (KirimNotifikasiEmail $job): bool => $job->tujuan === 'owner@apotek.test' && count($job->idNotifikasi) === 2);
    }

    public function test_command_tidak_berjalan_saat_nonaktif_dan_kanal_aplikasi_tanpa_email(): void
    {
        Queue::fake();
        $pengaturan = PengaturanNotifikasi::factory()->create(['aktif' => false]);
        Batch::factory()->segeraKedaluwarsa()->create();

        $this->artisan('healti:cek-kedaluwarsa')->assertSuccessful();
        $this->assertDatabaseCount('notifikasi', 0);

        $pengaturan->update(['aktif' => true, 'kanal' => 'aplikasi']);
        $this->artisan('healti:cek-kedaluwarsa')->assertSuccessful();

        $this->assertSame(StatusKirim::Terkirim, Notifikasi::query()->sole()->status_kirim);
        Queue::assertNothingPushed();
    }

    public function test_job_mengirim_email_dan_mencatat_status(): void
    {
        Mail::fake();
        $notifikasi = Notifikasi::factory()->create();

        (new KirimNotifikasiEmail([$notifikasi->id_notifikasi], 'owner@apotek.test'))->handle();

        Mail::assertSent(NotifikasiKedaluwarsa::class, fn (NotifikasiKedaluwarsa $mail): bool => $mail->hasTo('owner@apotek.test'));
        $this->assertSame(StatusKirim::Terkirim, $notifikasi->refresh()->status_kirim);
        (new NotifikasiKedaluwarsa(Notifikasi::query()->with('batch.obat')->get()))
            ->assertSeeInHtml($notifikasi->batch->obat->nama_obat)
            ->assertSeeInHtml($notifikasi->batch->no_batch)
            ->assertSeeInText($notifikasi->batch->no_batch);
    }

    public function test_email_memisahkan_batch_sudah_dan_segera_kedaluwarsa(): void
    {
        // Dibuat terbalik untuk memastikan email mengurutkan sendiri, bukan mengikuti urutan input.
        Notifikasi::factory()->for(Batch::factory()->state(['no_batch' => 'SEGERA-1', 'tgl_kedaluwarsa' => today()->addDays(10)]))->create();
        Notifikasi::factory()->for(Batch::factory()->state(['no_batch' => 'LEWAT-1', 'tgl_kedaluwarsa' => today()->subDays(5)]))->create();

        (new NotifikasiKedaluwarsa(Notifikasi::query()->with('batch.obat')->get()))
            ->assertSeeInOrderInHtml(['Sudah kedaluwarsa', 'LEWAT-1', 'Lewat 5 hari', 'Segera kedaluwarsa', 'SEGERA-1', '10 hari lagi']);
    }

    public function test_job_gagal_mencatat_pesan_galat(): void
    {
        $notifikasi = Notifikasi::factory()->create();
        $job = new KirimNotifikasiEmail([$notifikasi->id_notifikasi], 'owner@apotek.test');

        $this->assertSame(3, $job->tries);
        $job->failed(new RuntimeException('Resend menolak API key.'));

        $notifikasi->refresh();
        $this->assertSame(StatusKirim::Gagal, $notifikasi->status_kirim);
        $this->assertSame('Resend menolak API key.', $notifikasi->pesan_galat);
    }

    public function test_apoteker_menyimpan_pengaturan_dan_email_wajib_untuk_kanal_email(): void
    {
        $apoteker = User::factory()->apoteker()->create();

        $this->actingAs($apoteker)->put(route('pengaturan.update'), ['ambang_hari' => 30, 'kanal' => 'email', 'jadwal' => '07:30', 'aktif' => '1'])
            ->assertSessionHasErrors(['tujuan' => 'Email tujuan wajib diisi bila kanal Email.']);

        $this->actingAs($apoteker)->put(route('pengaturan.update'), ['ambang_hari' => 30, 'kanal' => 'email', 'tujuan' => 'apt@apotek.test', 'jadwal' => '07:30', 'aktif' => '0'])
            ->assertSessionHasNoErrors();

        $pengaturan = PengaturanNotifikasi::query()->sole();
        $this->assertSame(30, $pengaturan->ambang_hari);
        $this->assertFalse($pengaturan->aktif);
        $this->assertStringStartsWith('07:30', $pengaturan->jadwal);
        $this->actingAs($apoteker)->get(route('pengaturan.index'))->assertOk()->assertSee('value="07:30"', false);
    }

    public function test_staff_tidak_bisa_mengubah_pengaturan(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('pengaturan.update'), ['ambang_hari' => 30, 'kanal' => 'aplikasi', 'jadwal' => '07:30'])
            ->assertForbidden();
    }

    public function test_badge_topbar_dan_tandai_dibaca(): void
    {
        $staff = User::factory()->create();
        [$pertama] = Notifikasi::factory()->count(2)->create();

        $this->actingAs($staff)->get(route('notifikasi.index'))->assertOk()
            ->assertSee('Notifikasi, 2 belum dibaca')
            ->assertSee($pertama->pesan);

        $this->actingAs($staff)->patch(route('notifikasi.baca', $pertama))->assertRedirect();
        $this->assertTrue($pertama->refresh()->status_baca);

        $this->actingAs($staff)->patch(route('notifikasi.baca-semua'))->assertSessionHas('success');
        $this->assertSame(0, Notifikasi::query()->where('status_baca', false)->count());
    }

    public function test_popup_dashboard_muncul_sekali_per_sesi(): void
    {
        $owner = User::factory()->owner()->create();
        $notifikasi = Notifikasi::factory()->create();

        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertSee('id="modal-popup-notifikasi"', false)
            ->assertSee($notifikasi->pesan);

        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertDontSee('id="modal-popup-notifikasi"', false);
    }
}
