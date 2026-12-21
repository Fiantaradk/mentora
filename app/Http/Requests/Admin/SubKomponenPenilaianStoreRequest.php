<?php

namespace App\Http\Requests\Admin;

use App\Models\KomponenPenilaian;
use App\Models\SubKomponenPenilaian;
use Illuminate\Foundation\Http\FormRequest;

class SubKomponenPenilaianStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $komponenPenilaianId = $this->input('komponen_penilaian_id');
        $komponen = KomponenPenilaian::find($komponenPenilaianId);
        $totalBobotExisting = (float) SubKomponenPenilaian::where('komponen_penilaian_id', $komponenPenilaianId)->sum('bobot');
        $sisaBobot = max(0, ($komponen?->bobot ?? 100) - $totalBobotExisting);

        return [
            'sub_komponen' => 'required|string|max:255',
            'bobot' => [
                'required',
                'numeric',
                'min:1',
                'max:'.$sisaBobot,
            ],
            'urutan' => 'required|integer',
            'komponen_penilaian_id' => 'required|exists:komponen_penilaian,id',
        ];
    }

    public function messages(): array
    {
        $komponenPenilaianId = $this->input('komponen_penilaian_id');
        $komponen = KomponenPenilaian::find($komponenPenilaianId);
        $totalBobotExisting = (float) SubKomponenPenilaian::where('komponen_penilaian_id', $komponenPenilaianId)->sum('bobot');
        $sisaBobot = max(0, ($komponen?->bobot ?? 100) - $totalBobotExisting);

        return [
            'bobot.max' => "Jumlah bobot melebihi sisa bobot komponen. Sisa bobot yang tersedia untuk komponen ini adalah {$sisaBobot}%.",
            'bobot.min' => 'Bobot minimal adalah 1%.',
        ];
    }
}
