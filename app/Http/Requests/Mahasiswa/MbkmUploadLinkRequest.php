<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class MbkmUploadLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'link_berkas_gdrive' => ['required', 'url', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'link_berkas_gdrive.required' => 'Tautan Google Drive berkas MBKM wajib diisi.',
            'link_berkas_gdrive.url' => 'Format tautan Google Drive harus berupa URL yang valid (misal: https://drive.google.com/...).',
            'link_berkas_gdrive.max' => 'Panjang URL maksimal 2048 karakter.',
        ];
    }
}
