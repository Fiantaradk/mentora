<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class JudulProyekStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kelompok_id' => ['required', 'integer', 'exists:kelompok,id'],
            'judul_proyek' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'kelompok_id.required' => 'Kelompok harus dipilih.',
            'kelompok_id.exists' => 'Kelompok tidak ditemukan.',
            'judul_proyek.required' => 'Judul proyek wajib diisi.',
            'judul_proyek.max' => 'Judul proyek maksimal 255 karakter.',
        ];
    }
}
