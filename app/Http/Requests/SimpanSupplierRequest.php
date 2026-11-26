<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Tambah dan ubah supplier (pop-up di halaman Manajemen Supplier).
 */
class SimpanSupplierRequest extends FormRequest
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
        return [
            'nama' => ['required', 'string', 'max:255'],
            'kontak' => ['required', 'string', 'max:50'],
            'alamat' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama supplier wajib diisi.',
            'nama.max' => 'Nama supplier maksimal 255 karakter.',
            'kontak.required' => 'Kontak supplier wajib diisi.',
            'kontak.max' => 'Kontak maksimal 50 karakter.',
            'alamat.max' => 'Alamat maksimal 1000 karakter.',
        ];
    }
}
