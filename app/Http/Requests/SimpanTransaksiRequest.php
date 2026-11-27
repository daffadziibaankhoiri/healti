<?php

namespace App\Http\Requests;

use App\Models\Obat;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Transaksi kasir (UC06): `items[id_obat] = jumlah`. Batch tidak dikirim dari browser;
 * server memilihnya dengan FEFO saat menyimpan.
 */
class SimpanTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('kasir');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*' => ['required', 'integer', 'min:1', 'max:100000'],
            'bayar' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    /**
     * Obat harus aktif, dan uang bayar minimal sebesar total (harga jual dari database, bukan dari browser).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $items = $this->input('items');
                $hargaJual = Obat::query()->whereKey(array_keys($items))->pluck('harga_jual', 'id_obat');
                if ($hargaJual->count() !== count($items)) {
                    $validator->errors()->add('items', 'Ada obat yang tidak ditemukan atau sudah nonaktif. Muat ulang halaman kasir.');

                    return;
                }

                $total = collect($items)->map(fn ($jumlah, $idObat): float => (int) $jumlah * (float) $hargaJual[$idObat])->sum();
                if ((float) $this->input('bayar') < $total) {
                    $validator->errors()->add('bayar', 'Uang bayar kurang dari total Rp '.number_format($total, 0, ',', '.').'.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Keranjang masih kosong.',
            'items.max' => 'Maksimal 100 jenis obat per transaksi.',
            'items.*.integer' => 'Jumlah obat harus bilangan bulat.',
            'items.*.min' => 'Jumlah obat minimal 1.',
            'bayar.required' => 'Isi uang bayar.',
            'bayar.numeric' => 'Uang bayar harus berupa angka.',
            'bayar.min' => 'Uang bayar tidak boleh negatif.',
        ];
    }
}
