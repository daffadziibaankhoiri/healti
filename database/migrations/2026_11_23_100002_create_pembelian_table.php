<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembelian', function (Blueprint $table) {
            $table->id('id_pembelian');
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier')->restrictOnDelete();
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->restrictOnDelete();
            $table->string('no_faktur', 50);
            $table->date('tanggal')->index();
            $table->decimal('total', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(['id_supplier', 'no_faktur']);
        });

        Schema::create('detail_pembelian', function (Blueprint $table) {
            $table->id('id_detail_pembelian');
            $table->foreignId('id_pembelian')->constrained('pembelian', 'id_pembelian')->cascadeOnDelete();
            $table->foreignId('id_obat')->constrained('obat', 'id_obat')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_beli', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pembelian');
        Schema::dropIfExists('pembelian');
    }
};
