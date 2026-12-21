<?php

namespace App\Http\Requests\Koordinator;

use Illuminate\Foundation\Http\FormRequest;

class KoordinatorKpVerifyRequest extends FormRequest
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
            'pembimbing_id' => ['required_if:status,DISETUJUI', 'nullable', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'Status Verifikasi',
            'catatan' => 'Catatan Koordinator',
            'pembimbing_id' => 'Dosen Pembimbing KP',
        ];
    }

    public function messages(): array
    {
        return [
            'pembimbing_id.required_if' => 'Dosen Pembimbing KP wajib dipilih jika permohonan disetujui.',
        ];
    }
}
