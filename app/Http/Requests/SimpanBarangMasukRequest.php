<?php

namespace App\Http\Requests;

use App\Models\Batch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Terima Barang Masuk (UC05): satu faktur dari satu supplier, berisi satu atau beberapa batch.
 */
class SimpanBarangMasukRequest extends FormRequest
{
    /**
     * Error ditampilkan di dalam pop-up Terima Barang Masuk.
     *
     * @var string
     */
    protected $errorBag = 'barangMasuk';

    public function authorize(): bool
    {
        return $this->user()->can('barang-masuk');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_supplier' => ['required', 'integer', Rule::exists('supplier', 'id_supplier')],
            'no_faktur' => [
                'required', 'string', 'max:50',
                Rule::unique('pembelian', 'no_faktur')->where('id_supplier', $this->integer('id_supplier')),
            ],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id_obat' => ['required', 'integer', Rule::exists('obat', 'id_obat')->whereNull('deleted_at')],
            'items.*.no_batch' => ['required', 'string', 'max:50'],
            'items.*.tgl_kedaluwarsa' => ['required', 'date', 'after:today'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.harga_beli' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    /**
     * No batch tidak boleh dobel untuk obat yang sama, baik di dalam form ini maupun di database.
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

                $items = array_values($this->input('items'));
                // Satu query untuk semua baris (bukan satu query per baris), lalu dicocokkan di memori.
                $sudahDiDatabase = Batch::query()
                    ->whereIn('id_obat', array_column($items, 'id_obat'))
                    ->whereIn('no_batch', array_map(fn (array $item): string => trim($item['no_batch']), $items))
                    ->get(['id_obat', 'no_batch'])
                    ->mapWithKeys(fn (Batch $batch): array => [$batch->id_obat.'|'.mb_strtolower($batch->no_batch) => true])
                    ->all();

                $sudahDipakai = [];
                foreach ($items as $urutan => $item) {
                    $kunci = $item['id_obat'].'|'.mb_strtolower(trim($item['no_batch']));
                    $sudahAda = isset($sudahDipakai[$kunci]) || isset($sudahDiDatabase[$kunci]);

                    if ($sudahAda) {
                        $validator->errors()->add("items.{$urutan}.no_batch", 'Baris '.($urutan + 1).": no batch {$item['no_batch']} sudah tercatat untuk obat ini.");
                    }
                    $sudahDipakai[$kunci] = true;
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
            'id_supplier.required' => 'Pilih supplier terlebih dahulu.',
            'id_supplier.exists' => 'Supplier tidak ditemukan.',
            'no_faktur.required' => 'No faktur wajib diisi.',
            'no_faktur.max' => 'No faktur maksimal 50 karakter.',
            'no_faktur.unique' => 'No faktur ini sudah dicatat untuk supplier tersebut.',
            'tanggal.required' => 'Tanggal terima wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal terima tidak boleh setelah hari ini.',
            'items.required' => 'Isi minimal satu baris obat.',
            'items.max' => 'Maksimal 50 baris obat per faktur.',
            'items.*.id_obat.required' => 'Baris :position: pilih obat terlebih dahulu.',
            'items.*.id_obat.exists' => 'Baris :position: obat tidak ditemukan atau sudah nonaktif.',
            'items.*.no_batch.required' => 'Baris :position: nomor batch wajib diisi.',
            'items.*.no_batch.max' => 'Baris :position: nomor batch maksimal 50 karakter.',
            'items.*.tgl_kedaluwarsa.required' => 'Baris :position: tanggal kedaluwarsa wajib diisi.',
            'items.*.tgl_kedaluwarsa.date' => 'Baris :position: tanggal kedaluwarsa tidak valid.',
            'items.*.tgl_kedaluwarsa.after' => 'Baris :position: tanggal kedaluwarsa harus setelah hari ini.',
            'items.*.jumlah.required' => 'Baris :position: jumlah wajib diisi.',
            'items.*.jumlah.integer' => 'Baris :position: jumlah harus bilangan bulat.',
            'items.*.jumlah.min' => 'Baris :position: jumlah harus lebih dari 0.',
            'items.*.harga_beli.required' => 'Baris :position: harga beli wajib diisi.',
            'items.*.harga_beli.numeric' => 'Baris :position: harga beli harus berupa angka.',
            'items.*.harga_beli.min' => 'Baris :position: harga beli tidak boleh negatif.',
        ];
    }
}
