<?php

namespace App\Http\Requests\Koordinator;

use Illuminate\Foundation\Http\FormRequest;

class KoordinatorMbkmVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:DISETUJUI,DITOLAK'],
            'pembimbing_id' => ['required_if:status,DISETUJUI', 'nullable', 'exists:users,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Keputusan verifikasi wajib dipilih.',
            'status.in' => 'Keputusan verifikasi tidak valid.',
            'pembimbing_id.required_if' => 'Dosen Pembimbing wajib diplot ketika pengajuan disetujui.',
            'pembimbing_id.exists' => 'Dosen Pembimbing yang dipilih tidak valid.',
        ];
    }
}
