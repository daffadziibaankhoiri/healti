<?php

namespace App\Policies;

use App\Models\Transaksi;
use App\Models\User;

/**
 * Akses per baris (padanan row level security; MariaDB tidak punya RLS):
 * Owner (hak `laporan`) melihat semua transaksi, kasir lain hanya transaksinya sendiri.
 * Aturan yang sama dipakai untuk daftar lewat scope `Transaksi::terlihatOleh()`.
 */
class TransaksiPolicy
{
    public function view(User $user, Transaksi $transaksi): bool
    {
        return $user->can('laporan') || $transaksi->id_pengguna === $user->getKey();
    }
}
