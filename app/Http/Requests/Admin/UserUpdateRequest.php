<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $fields = ['pembimbing_id', 'tempat_lahir', 'tanggal_lahir', 'profile', 'semester', 'sks', 'ipk', 'npp_nim', 'phone', 'password'];
        $data = [];
        foreach ($fields as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $data[$field] = null;
            }
        }
        if (! empty($data)) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        $userParam = $this->route('user');
        $userId = $userParam instanceof User ? $userParam->id : $userParam;

        return [
            'name' => 'required|string|max:255',
            'npp_nim' => ['nullable', 'string', 'max:50', Rule::unique('users', 'npp_nim')->ignore($userId)],
            'phone' => 'nullable|string|max:20',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => 'nullable|string|min:8|confirmed',
            'role_ids' => 'required|array|min:1',
            'role_ids.*' => 'exists:roles,id',

            // Mahasiswa fields
            'pembimbing_id' => 'nullable|exists:users,id',
            'tempat_lahir' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'profile' => 'nullable|string',
            'semester' => 'nullable|integer',
            'sks' => 'nullable|integer',
            'ipk' => 'nullable|numeric|between:0,4.00',
            'lulus_statistika' => 'nullable',
            'ambil_metopel' => 'nullable',
            'ambil_ppt_2' => 'nullable',

            // Registrasi MK field
            'registrasi_mk' => 'nullable|array',
            'registrasi_mk.*.matakuliah_id' => 'required|exists:matakuliah,id',
            'registrasi_mk.*.periode_id' => 'required|exists:periode_akademik,id',

            // Digital Sign field
            'signature' => 'nullable|file|mimes:png,jpg,jpeg|max:2048',
        ];
    }
}
