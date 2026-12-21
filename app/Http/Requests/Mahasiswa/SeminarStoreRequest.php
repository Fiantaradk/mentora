<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class SeminarStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dosen_id' => ['required', 'integer', 'exists:users,id'],
            'judul_seminar' => ['required', 'string', 'max:255'],
            'link_seminar' => ['required', 'url', 'max:500'],
            'status_publikasi' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'dosen_id.required' => 'Dosen pembimbing wajib dipilih.',
            'dosen_id.exists' => 'Dosen pembimbing tidak valid.',
            'judul_seminar.required' => 'Judul seminar / artikel wajib diisi.',
            'judul_seminar.max' => 'Judul seminar maksimal 255 karakter.',
            'link_seminar.required' => 'Link publikasi / dokumen wajib diisi.',
            'link_seminar.url' => 'Format URL link tidak valid.',
            'link_seminar.max' => 'Link publikasi maksimal 500 karakter.',
            'status_publikasi.required' => 'Status publikasi wajib dipilih.',
        ];
    }
}
