<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class BerkasUjianStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kelompok_id' => ['required', 'integer', 'exists:kelompok,id'],
            'link_berkas' => ['required', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'kelompok_id.required' => 'Kelompok harus dipilih.',
            'kelompok_id.exists' => 'Kelompok tidak ditemukan.',
            'link_berkas.required' => 'Link Google Drive wajib diisi.',
            'link_berkas.url' => 'Format URL link Google Drive tidak valid.',
            'link_berkas.max' => 'Link Google Drive maksimal 255 karakter.',
        ];
    }
}
