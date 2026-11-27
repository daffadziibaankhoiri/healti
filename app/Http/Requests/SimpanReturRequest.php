<?php

namespace App\Http\Requests;

use App\Enums\AlasanRetur;
use App\Models\Batch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Pengajuan retur ke supplier (UC08). Supplier diambil dari batch, bukan dari form.
 */
class SimpanReturRequest extends FormRequest
{
    /**
     * Error ditampilkan di dalam pop-up Ajukan Retur.
     *
     * @var string
     */
    protected $errorBag = 'retur';

    public function authorize(): bool
    {
        return $this->user()->can('ajukan-retur');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_batch' => ['required', 'integer', Rule::exists('batch', 'id_batch')],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'alasan' => ['required', Rule::enum(AlasanRetur::class)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Jumlah retur tidak boleh melebihi stok batch saat diajukan (keputusan 0.4).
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

                $stok = Batch::query()->whereKey($this->integer('id_batch'))->value('stok');
                if ($this->integer('jumlah') > $stok) {
                    $validator->errors()->add('jumlah', "Jumlah retur tidak boleh melebihi stok batch ({$stok} unit).");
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
            'id_batch.required' => 'Pilih batch obat yang akan diretur.',
            'id_batch.exists' => 'Batch tidak ditemukan.',
            'jumlah.required' => 'Jumlah retur wajib diisi.',
            'jumlah.integer' => 'Jumlah retur harus bilangan bulat.',
            'jumlah.min' => 'Jumlah retur harus lebih dari 0.',
            'alasan.required' => 'Alasan retur wajib dipilih.',
            'alasan.enum' => 'Alasan retur harus Rusak atau Kedaluwarsa.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
