<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_notifikasi', function (Blueprint $table) {
            $table->id('id_pengaturan');
            $table->unsignedSmallInteger('ambang_hari')->default(90);
            $table->string('kanal', 20)->default('email');
            $table->string('tujuan')->nullable();
            $table->time('jadwal')->default('08:00:00');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->foreignId('id_batch')->constrained('batch', 'id_batch')->cascadeOnDelete();
            $table->date('tanggal');
            $table->text('pesan');
            $table->string('kanal', 20);
            $table->string('status_kirim', 20)->default('menunggu');
            $table->text('pesan_galat')->nullable();
            $table->boolean('status_baca')->default(false)->index();
            $table->timestamps();

            // Satu notifikasi per batch per kanal per hari.
            $table->unique(['id_batch', 'kanal', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('pengaturan_notifikasi');
    }
};
