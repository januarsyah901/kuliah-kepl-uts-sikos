<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKamarMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode_tiket' => ['required', 'string', 'max:50', 'unique:kamar_maintenances,kode_tiket'],
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'prioritas' => ['required', 'in:Rendah,Sedang,Tinggi'],
        ];
    }
}
