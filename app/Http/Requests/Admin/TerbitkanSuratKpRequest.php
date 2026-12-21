<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TerbitkanSuratKpRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'form_kp_ids' => ['required', 'array', 'min:1'],
            'form_kp_ids.*' => ['required', 'integer', 'exists:form_kp,id'],
            'nomor_surat' => ['required', 'string', 'max:255'],
            'tanggal_penerbitan_surat' => ['nullable', 'date'],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'form_kp_ids.required' => 'Pilih minimal satu mahasiswa pengaju KP.',
            'form_kp_ids.min' => 'Pilih minimal satu mahasiswa pengaju KP.',
            'nomor_surat.required' => 'Nomor surat wajib diisi.',
            'nomor_surat.max' => 'Nomor surat maksimal 255 karakter.',
            'tanggal_penerbitan_surat.date' => 'Format tanggal penerbitan surat tidak valid.',
        ];
    }
}
