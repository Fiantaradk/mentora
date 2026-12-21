<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;

class SyncAnggotaKelompokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mahasiswa_ids' => 'present|array',
            'mahasiswa_ids.*' => 'integer|exists:users,id',
        ];
    }
}
