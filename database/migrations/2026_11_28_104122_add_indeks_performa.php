<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NF09: indeks untuk kolom filter/urutan yang belum berindeks. Pencarian LIKE '%..%' tidak terbantu B-tree, jadi dibiarkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obat', fn (Blueprint $table) => $table->index('deleted_at'));
        // Batch layak jual: stok > 0 lalu urut tgl_kedaluwarsa (kasir, dashboard, stock opname).
        Schema::table('batch', fn (Blueprint $table) => $table->index(['stok', 'tgl_kedaluwarsa']));
        Schema::table('stock_opname', fn (Blueprint $table) => $table->index('status'));
        Schema::table('notifikasi', fn (Blueprint $table) => $table->index('tanggal'));
    }

    public function down(): void
    {
        Schema::table('obat', fn (Blueprint $table) => $table->dropIndex(['deleted_at']));
        Schema::table('batch', fn (Blueprint $table) => $table->dropIndex(['stok', 'tgl_kedaluwarsa']));
        Schema::table('stock_opname', fn (Blueprint $table) => $table->dropIndex(['status']));
        Schema::table('notifikasi', fn (Blueprint $table) => $table->dropIndex(['tanggal']));
    }
};
