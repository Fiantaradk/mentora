<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class KomponenBimbinganUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'komponen' => 'required|string|max:255',
            'urutan' => 'required|integer',
            'matakuliah_id' => 'required|exists:matakuliah,id',
        ];
    }
}
