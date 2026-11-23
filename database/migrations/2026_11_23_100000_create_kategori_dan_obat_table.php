<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->string('nama_kategori')->unique();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('obat', function (Blueprint $table) {
            $table->id('id_obat');
            $table->string('sku', 50)->unique();
            $table->string('nama_obat')->index();
            $table->foreignId('id_kategori')->constrained('kategori', 'id_kategori')->restrictOnDelete();
            $table->string('satuan', 30);
            $table->unsignedInteger('stok_minimum')->default(0);
            $table->decimal('harga_jual', 12, 2);
            $table->decimal('harga_pokok', 12, 2);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obat');
        Schema::dropIfExists('kategori');
    }
};
