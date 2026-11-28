<?php

namespace App\Http\Requests;

use App\Models\PengaturanNotifikasi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pengaturan notifikasi kedaluwarsa (UC09).
 */
class SimpanPengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('pengaturan');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ambang_hari' => ['required', 'integer', 'min:1', 'max:365'],
            'kanal' => ['required', Rule::in(array_keys(PengaturanNotifikasi::KANAL))],
            'tujuan' => ['nullable', 'required_if:kanal,email', 'email', 'max:255'],
            'jadwal' => ['required', 'date_format:H:i'],
            'aktif' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ambang_hari.required' => 'Ambang hari wajib diisi.',
            'ambang_hari.min' => 'Ambang hari minimal 1.',
            'ambang_hari.max' => 'Ambang hari maksimal 365.',
            'ambang_hari.integer' => 'Ambang hari harus berupa angka.',
            'kanal.in' => 'Kanal tidak dikenal.',
            'tujuan.required_if' => 'Email tujuan wajib diisi bila kanal Email.',
            'tujuan.email' => 'Email tujuan tidak valid.',
            'jadwal.required' => 'Jam pengiriman wajib diisi.',
            'jadwal.date_format' => 'Jam pengiriman harus berformat JJ:MM.',
        ];
    }
}
