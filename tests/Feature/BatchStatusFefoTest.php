<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\PengaturanNotifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BatchStatusFefoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{int, string}>
     */
    public static function batasStatus(): array
    {
        return [
            'kemarin' => [-1, Batch::FEFO_KEDALUWARSA],
            'hari ini' => [0, Batch::FEFO_SEGERA],
            'tepat di ambang' => [90, Batch::FEFO_SEGERA],
            'lewat ambang' => [91, Batch::FEFO_AMAN],
        ];
    }

    #[DataProvider('batasStatus')]
    public function test_status_fefo_mengikuti_sisa_hari(int $sisaHari, string $status): void
    {
        $batch = Batch::factory()->create(['tgl_kedaluwarsa' => today()->addDays($sisaHari)]);

        $this->assertSame($status, $batch->status_fefo);
    }

    public function test_ambang_diambil_dari_pengaturan_notifikasi(): void
    {
        PengaturanNotifikasi::factory()->create(['ambang_hari' => 30]);

        $batch = Batch::factory()->create(['tgl_kedaluwarsa' => today()->addDays(45)]);

        $this->assertSame(Batch::FEFO_AMAN, $batch->status_fefo);
    }

    public function test_relasi_batch_ke_obat_dan_supplier(): void
    {
        $batch = Batch::factory()->create();

        $this->assertTrue($batch->obat->batch->contains($batch));
        $this->assertTrue($batch->supplier->batch->contains($batch));
    }
}
