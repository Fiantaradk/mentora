<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;

class DosenKpVerifyRequest extends FormRequest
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
            'is_pembimbing' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'Status Verifikasi',
            'catatan' => 'Catatan Dosen Wali',
            'is_pembimbing' => 'Penunjukan Dosen Pembimbing',
        ];
    }
}
