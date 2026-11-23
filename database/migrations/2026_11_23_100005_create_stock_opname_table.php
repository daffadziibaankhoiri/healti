<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname', function (Blueprint $table) {
            $table->id('id_opname');
            $table->date('tanggal')->index();
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->restrictOnDelete();
            $table->string('area', 100);
            $table->string('status', 20)->default('draf');
            $table->timestamps();
        });

        Schema::create('detail_stock_opname', function (Blueprint $table) {
            $table->id('id_detail_opname');
            $table->foreignId('id_opname')->constrained('stock_opname', 'id_opname')->cascadeOnDelete();
            $table->foreignId('id_batch')->constrained('batch', 'id_batch')->restrictOnDelete();
            $table->unsignedInteger('stok_sistem');
            $table->unsignedInteger('stok_fisik');
            $table->integer('selisih');
            $table->string('alasan')->nullable();
            $table->timestamps();

            $table->unique(['id_opname', 'id_batch']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_stock_opname');
        Schema::dropIfExists('stock_opname');
    }
};
