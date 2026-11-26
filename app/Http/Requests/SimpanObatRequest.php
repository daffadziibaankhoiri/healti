<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah dan ubah obat. Field `harga_pokok` hanya divalidasi (dan disimpan) untuk pengguna
 * dengan hak `lihat-hpp`, jadi non-Owner tidak bisa mengubah HPP.
 */
class SimpanObatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('kelola-master');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            // SKU obat nonaktif ikut dicek karena kolomnya unique di database.
            'sku' => ['required', 'string', 'max:50', Rule::unique('obat', 'sku')->ignore($this->route('obat'), 'id_obat')],
            'nama_obat' => ['required', 'string', 'max:255'],
            'id_kategori' => ['required', 'integer', Rule::exists('kategori', 'id_kategori')],
            'satuan' => ['required', 'string', 'max:30'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:1000000'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];

        if ($this->user()->can('lihat-hpp')) {
            $rules['harga_pokok'] = ['required', 'numeric', 'min:0', 'max:9999999999'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.required' => 'SKU wajib diisi.',
            'sku.max' => 'SKU maksimal 50 karakter.',
            'sku.unique' => 'SKU sudah dipakai obat lain.',
            'nama_obat.required' => 'Nama obat wajib diisi.',
            'nama_obat.max' => 'Nama obat maksimal 255 karakter.',
            'id_kategori.required' => 'Kategori wajib dipilih.',
            'id_kategori.exists' => 'Kategori tidak ditemukan.',
            'satuan.required' => 'Satuan wajib diisi.',
            'satuan.max' => 'Satuan maksimal 30 karakter.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.integer' => 'Stok minimum harus bilangan bulat.',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berupa angka.',
            'harga_jual.min' => 'Harga jual tidak boleh negatif.',
            'harga_pokok.required' => 'Harga pokok wajib diisi.',
            'harga_pokok.numeric' => 'Harga pokok harus berupa angka.',
            'harga_pokok.min' => 'Harga pokok tidak boleh negatif.',
        ];
    }
}
