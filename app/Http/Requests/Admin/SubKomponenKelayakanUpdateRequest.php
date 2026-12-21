<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SubKomponenKelayakanUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sub_komponen' => 'required|string',
            'is_kritis' => 'boolean',
            'urutan' => 'required|integer',
        ];
    }
}
