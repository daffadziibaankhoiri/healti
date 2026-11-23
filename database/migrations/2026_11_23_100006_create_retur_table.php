<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retur', function (Blueprint $table) {
            $table->id('id_retur');
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier')->restrictOnDelete();
            $table->foreignId('id_batch')->constrained('batch', 'id_batch')->restrictOnDelete();
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->restrictOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('pengguna', 'id_pengguna')->nullOnDelete();
            $table->unsignedInteger('jumlah');
            $table->string('alasan', 20);
            $table->text('catatan')->nullable();
            $table->string('status', 20)->default('diproses')->index();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retur');
    }
};
