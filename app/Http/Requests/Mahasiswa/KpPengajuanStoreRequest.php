<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class KpPengajuanStoreRequest extends FormRequest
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
            'periode_id' => ['required', 'exists:periode_akademik,id'],
            'dosen_wali_id' => ['required', 'exists:users,id'],
            'rencana_topik' => ['required', 'string', 'max:1000'],
            'rencana_tgl_mulai' => ['required', 'date'],
            'rencana_tgl_selesai' => ['required', 'date', 'after_or_equal:rencana_tgl_mulai'],
            'lokasi_kp_option' => ['required', 'string', 'in:existing,new'],
            'lokasi_kp_id' => ['required_if:lokasi_kp_option,existing', 'nullable', 'exists:lokasi_kp,id'],
            'new_nama_perusahaan' => ['required_if:lokasi_kp_option,new', 'nullable', 'string', 'max:255'],
            'new_alamat_perusahaan' => ['required_if:lokasi_kp_option,new', 'nullable', 'string', 'max:1000'],
            'contact_person' => ['required', 'string', 'max:255'],
            'jenis_kp' => ['required', 'string', 'in:PRA_KP,KP'],
            'transkrip_nilai' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'periode_id' => 'Periode Akademik',
            'dosen_wali_id' => 'Dosen Wali',
            'rencana_topik' => 'Rencana Topik',
            'rencana_tgl_mulai' => 'Rencana Tanggal Mulai',
            'rencana_tgl_selesai' => 'Rencana Tanggal Selesai',
            'lokasi_kp_option' => 'Opsi Lokasi Perusahaan',
            'lokasi_kp_id' => 'Lokasi Perusahaan',
            'new_nama_perusahaan' => 'Nama Perusahaan Baru',
            'new_alamat_perusahaan' => 'Alamat Perusahaan Baru',
            'contact_person' => 'Contact Person',
            'jenis_kp' => 'Jenis Pendaftaran (Pra KP / KP)',
            'transkrip_nilai' => 'File Transkrip Nilai (PDF)',
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'rencana_tgl_selesai.after_or_equal' => 'Rencana tanggal selesai harus sama atau setelah rencana tanggal mulai.',
            'lokasi_kp_id.required_if' => 'Silakan pilih lokasi perusahaan yang tersedia.',
            'new_nama_perusahaan.required_if' => 'Nama perusahaan baru wajib diisi.',
            'new_alamat_perusahaan.required_if' => 'Alamat perusahaan baru wajib diisi.',
            'transkrip_nilai.required' => 'File transkrip nilai akademik wajib diunggah (format PDF).',
            'transkrip_nilai.mimes' => 'File transkrip nilai harus berformat PDF.',
            'transkrip_nilai.max' => 'Ukuran file transkrip nilai maksimal 5 MB.',
        ];
    }
}
