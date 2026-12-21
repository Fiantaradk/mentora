<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;

class DosenMbkmVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:DISETUJUI,DITOLAK'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Keputusan verifikasi (Setujui / Tolak) wajib dipilih.',
            'status.in' => 'Keputusan verifikasi tidak valid.',
        ];
    }
}
