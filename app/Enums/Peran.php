<?php

namespace App\Enums;

/**
 * Matriks hak akses (docs/keputusan-fase-0.md, 0.1). Setiap hak didaftarkan sebagai Gate
 * di AppServiceProvider, jadi dipakai dengan middleware `can:<hak>` atau `@can('<hak>')`.
 */
enum Peran: string
{
    case Owner = 'owner';
    case Apoteker = 'apoteker';
    case Staff = 'staff';

    /**
     * Semua hak yang dikenal aplikasi. Owner memiliki semuanya.
     */
    public const HAK = [
        'dashboard', 'obat', 'kategori', 'supplier', 'kelola-master', 'barang-masuk', 'kasir',
        'stock-opname', 'finalisasi-opname', 'ajukan-retur', 'setujui-retur',
        'laporan', 'lihat-hpp', 'pengaturan', 'notifikasi', 'akun',
    ];

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * @return list<string>
     */
    public function hak(): array
    {
        return match ($this) {
            self::Owner => self::HAK,
            self::Apoteker => [
                'dashboard', 'obat', 'kategori', 'supplier', 'kelola-master', 'barang-masuk', 'kasir',
                'stock-opname', 'finalisasi-opname', 'ajukan-retur', 'pengaturan', 'notifikasi',
            ],
            self::Staff => [
                'dashboard', 'obat', 'kategori', 'supplier', 'barang-masuk', 'kasir', 'stock-opname', 'notifikasi',
            ],
        };
    }

    public function bisa(string $hak): bool
    {
        return in_array($hak, $this->hak(), true);
    }

    /**
     * Peran yang boleh diberikan Owner ke akun lain.
     *
     * @return list<self>
     */
    public static function bisaDiberikan(): array
    {
        return [self::Apoteker, self::Staff];
    }
}
