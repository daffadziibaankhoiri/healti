<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch', function (Blueprint $table) {
            $table->id('id_batch');
            $table->foreignId('id_obat')->constrained('obat', 'id_obat')->restrictOnDelete();
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier')->restrictOnDelete();
            $table->foreignId('id_pembelian')->nullable()->constrained('pembelian', 'id_pembelian')->nullOnDelete();
            $table->string('no_batch', 50);
            $table->date('tgl_masuk');
            $table->date('tgl_kedaluwarsa')->index();
            $table->decimal('harga_beli', 12, 2);
            $table->unsignedInteger('stok_awal');
            $table->unsignedInteger('stok');
            $table->timestamps();

            $table->unique(['id_obat', 'no_batch']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch');
    }
};
