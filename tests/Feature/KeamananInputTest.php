<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KeamananInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_script_dan_tag_html_dibuang_sebelum_disimpan(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('kategori.store'), [
            'nama_kategori' => '<script>alert(document.cookie)</script>Vitamin',
            'deskripsi' => 'Suplemen <img src=x onerror=alert(1)>harian<b>!</b>',
        ])->assertSessionHasNoErrors();

        $kategori = Kategori::query()->sole();
        $this->assertSame('Vitamin', $kategori->nama_kategori);
        $this->assertSame('Suplemen harian!', $kategori->deskripsi);
    }

    public function test_teks_biasa_dengan_tanda_kurang_dari_tetap_utuh(): void
    {
        $this->actingAs(User::factory()->owner()->create())->post(route('supplier.store'), [
            'nama' => 'PT Sehat < Jaya',
            'kontak' => '0812',
            'alamat' => 'Untuk anak <5 tahun & dewasa',
        ])->assertSessionHasNoErrors();

        $supplier = Supplier::query()->sole();
        $this->assertSame('PT Sehat < Jaya', $supplier->nama);
        $this->assertSame('Untuk anak <5 tahun & dewasa', $supplier->alamat);
    }

    public function test_password_tidak_ikut_dibersihkan(): void
    {
        $this->post('/register', [
            'nama' => 'Rina',
            'email' => 'rina@healti.id',
            'password' => '<b>Rahasia123',
            'password_confirmation' => '<b>Rahasia123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('<b>Rahasia123', User::query()->where('email', 'rina@healti.id')->value('password')));
    }
}
