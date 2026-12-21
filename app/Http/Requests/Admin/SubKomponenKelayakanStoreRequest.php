<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SubKomponenKelayakanStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'komponen_kelayakan_id' => 'required|exists:komponen_kelayakan,id',
            'sub_komponen' => 'required|string',
            'is_kritis' => 'boolean',
            'urutan' => 'required|integer',
        ];
    }
}
