<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class MbkmPengajuanStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lokasi_kp_option' => ['required', 'string', 'in:existing,new'],
            'lokasi_kp_id' => ['required_if:lokasi_kp_option,existing', 'nullable', 'exists:lokasi_kp,id'],
            'new_nama_perusahaan' => ['required_if:lokasi_kp_option,new', 'nullable', 'string', 'max:255'],
            'new_alamat_perusahaan' => ['required_if:lokasi_kp_option,new', 'nullable', 'string', 'max:1000'],
            'dosen_wali_id' => ['required', 'exists:users,id'],
            'periode_id' => ['required', 'exists:periode_akademik,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'lokasi_kp_option.required' => 'Pilihan lokasi magang wajib dipilih.',
            'lokasi_kp_id.required_if' => 'Lokasi magang wajib dipilih dari daftar.',
            'new_nama_perusahaan.required_if' => 'Nama perusahaan baru wajib diisi.',
            'new_alamat_perusahaan.required_if' => 'Alamat perusahaan baru wajib diisi.',
            'dosen_wali_id.required' => 'Dosen Wali wajib dipilih.',
            'dosen_wali_id.exists' => 'Dosen Wali yang dipilih tidak valid.',
            'periode_id.required' => 'Periode Akademik wajib dipilih.',
            'periode_id.exists' => 'Periode Akademik yang dipilih tidak valid.',
        ];
    }
}
