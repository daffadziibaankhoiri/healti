<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Owner menambah akun yang langsung aktif dengan peran Apoteker atau Staff.
 */
class SimpanAkunRequest extends RegisterRequest
{
    /**
     * Error ditampilkan di dalam modal Tambah Akun, terpisah dari error aksi lain.
     *
     * @var string
     */
    protected $errorBag = 'tambahAkun';

    public function authorize(): bool
    {
        return $this->user()->can('akun');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'nama' => ['required', 'string', 'max:255'],
            'peran' => ['required', Rule::in(array_map(fn (Peran $peran): string => $peran->value, Peran::bisaDiberikan()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'nama.required' => 'Nama wajib diisi.',
            'peran.required' => 'Peran akun wajib dipilih.',
            'peran.in' => 'Peran akun wajib dipilih.',
        ];
    }
}
