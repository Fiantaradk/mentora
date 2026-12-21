<?php

namespace App\Http\Requests\Koordinator;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class KelasUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'matakuliah_id' => 'required|exists:matakuliah,id',
            'periode_id' => 'required|exists:periode_akademik,id',
            'dosen_id' => 'required|exists:users,id',
            'tipe_kelas' => 'required|in:Grup,Individu',
        ];
    }
}
