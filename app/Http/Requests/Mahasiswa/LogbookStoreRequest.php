<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class LogbookStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kelompok_id' => 'required|exists:kelompok,id',
            'bimbingan_id' => 'required|exists:komponen_bimbingan,id',
            'deskripsi' => 'required|string|min:10',
            'link_drive' => 'required|url',
        ];
    }
}
