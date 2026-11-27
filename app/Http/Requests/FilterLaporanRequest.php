<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter rentang tanggal Laporan Penjualan (UC03). Dipakai halaman laporan dan ekspor.
 */
class FilterLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('laporan');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'format' => [Rule::requiredIf($this->routeIs('laporan.ekspor')), 'nullable', Rule::in(['xlsx', 'pdf'])],
        ];
    }

    /**
     * Default: awal bulan, 5 bulan lalu, sampai hari ini (6 bulan seperti prototipe).
     */
    public function dari(): CarbonImmutable
    {
        return $this->date('dari')?->toImmutable()->startOfDay() ?? CarbonImmutable::today()->subMonths(5)->startOfMonth();
    }

    public function sampai(): CarbonImmutable
    {
        return $this->date('sampai')?->toImmutable()->endOfDay() ?? CarbonImmutable::today()->endOfDay();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dari.date' => 'Tanggal awal tidak valid.',
            'sampai.date' => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'format.required' => 'Pilih format ekspor.',
            'format.in' => 'Format ekspor harus XLSX atau PDF.',
        ];
    }
}
