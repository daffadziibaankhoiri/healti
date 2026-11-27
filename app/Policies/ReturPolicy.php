<?php

namespace App\Policies;

use App\Models\Retur;
use App\Models\User;

/**
 * Akses per baris (padanan row level security; MariaDB tidak punya RLS):
 * Owner (hak `setujui-retur`) melihat semua retur, pengguna lain hanya retur yang ia ajukan.
 * Aturan yang sama dipakai untuk daftar lewat scope `Retur::terlihatOleh()`.
 */
class ReturPolicy
{
    public function view(User $user, Retur $retur): bool
    {
        return $user->can('setujui-retur') || $retur->id_pengguna === $user->getKey();
    }
}
