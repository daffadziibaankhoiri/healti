<?php

namespace App\Http\Requests;

use App\Models\Batch;
use App\Models\StockOpname;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Draf stock opname (UC08): stok fisik per batch, dikirim sebagai `fisik[id_batch]` dan `alasan[id_batch]`.
 */
class SimpanStockOpnameRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'opname';

    public function authorize(): bool
    {
        return $this->user()->can('stock-opname');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'area' => ['required', 'string', Rule::in(StockOpname::AREA)],
            'fisik' => ['required', 'array', 'min:1'],
            'fisik.*' => ['required', 'integer', 'min:0', 'max:1000000'],
            'alasan' => ['nullable', 'array'],
            'alasan.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Batch harus ada, dan alasan wajib diisi untuk batch yang stok fisiknya berbeda dari stok sistem.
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

                $fisik = $this->input('fisik');
                $daftarBatch = Batch::query()->with('obat')->findMany(array_keys($fisik))->keyBy('id_batch');

                foreach ($fisik as $idBatch => $jumlah) {
                    $batch = $daftarBatch->get($idBatch);
                    if (! $batch) {
                        $validator->errors()->add("fisik.{$idBatch}", 'Batch yang diperiksa tidak ditemukan. Muat ulang halaman.');

                        continue;
                    }

                    $selisih = (int) $jumlah - $batch->stok;
                    if ($selisih !== 0 && blank($this->input("alasan.{$idBatch}"))) {
                        $validator->errors()->add("alasan.{$idBatch}", "Alasan wajib diisi untuk {$batch->obat->nama_obat} batch {$batch->no_batch} (selisih {$selisih}).");
                    }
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
            'area.required' => 'Pilih area opname.',
            'area.in' => 'Area opname tidak dikenal.',
            'fisik.required' => 'Tidak ada batch yang diperiksa.',
            'fisik.*.required' => 'Stok fisik wajib diisi untuk setiap batch.',
            'fisik.*.integer' => 'Stok fisik harus bilangan bulat.',
            'fisik.*.min' => 'Stok fisik tidak boleh negatif.',
            'alasan.*.max' => 'Alasan maksimal 255 karakter.',
        ];
    }
}
