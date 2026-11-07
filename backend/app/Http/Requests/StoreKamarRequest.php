<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKamarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nomor_kamar' => 'required|string|max:50|unique:kamars,nomor_kamar',
            'tipe' => 'required|in:AC,Non-AC',
            'harga_sewa' => 'required|integer|min:100000',
            'status' => 'required|in:Tersedia,Terisi,Perbaikan',
            'fasilitas' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_kamar.required' => 'Nomor kamar wajib diisi.',
            'nomor_kamar.unique' => 'Nomor kamar sudah terdaftar.',
            'tipe.required' => 'Tipe kamar wajib dipilih.',
            'tipe.in' => 'Tipe kamar harus AC atau Non-AC.',
            'harga_sewa.required' => 'Harga sewa wajib diisi.',
            'harga_sewa.integer' => 'Harga sewa harus berupa angka bulat.',
            'harga_sewa.min' => 'Harga sewa minimal Rp 100.000.',
            'status.required' => 'Status kamar wajib dipilih.',
            'status.in' => 'Status kamar harus Tersedia, Terisi, atau Perbaikan.',
        ];
    }

    /**
     * Catat log terstruktur saat validasi penambahan kamar gagal.
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        \Illuminate\Support\Facades\Log::warning('Validasi data kamar kos gagal', [
            'alasan' => 'Atribut input kamar kos tidak memenuhi aturan validasi sistem',
            'pelaku' => auth()->user()?->email ?? (auth()->id() ? 'User ID: '.auth()->id() : 'tamu'),
            'aksi' => 'kamar_validation_check',
            'field_gagal' => array_keys($validator->failed()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        parent::failedValidation($validator);
    }
}
