<?php

namespace App\Http\Requests\Admin;

use App\Models\KomponenPenilaian;
use App\Models\SubKomponenPenilaian;
use Illuminate\Foundation\Http\FormRequest;

class SubKomponenPenilaianUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $subKomponen = $this->route('sub_komponen_penilaian');
        $id = $subKomponen instanceof SubKomponenPenilaian ? $subKomponen->id : $subKomponen;

        $subModel = $subKomponen instanceof SubKomponenPenilaian ? $subKomponen : SubKomponenPenilaian::find($id);
        $komponenPenilaianId = $subModel?->komponen_penilaian_id;
        $komponen = KomponenPenilaian::find($komponenPenilaianId);

        $totalBobotLain = (float) SubKomponenPenilaian::where('komponen_penilaian_id', $komponenPenilaianId)
            ->where('id', '!=', $id)
            ->sum('bobot');
        $sisaBobot = max(0, ($komponen?->bobot ?? 100) - $totalBobotLain);

        return [
            'sub_komponen' => 'required|string|max:255',
            'bobot' => [
                'required',
                'numeric',
                'min:1',
                'max:'.$sisaBobot,
            ],
            'urutan' => 'required|integer',
        ];
    }

    public function messages(): array
    {
        $subKomponen = $this->route('sub_komponen_penilaian');
        $id = $subKomponen instanceof SubKomponenPenilaian ? $subKomponen->id : $subKomponen;

        $subModel = $subKomponen instanceof SubKomponenPenilaian ? $subKomponen : SubKomponenPenilaian::find($id);
        $komponenPenilaianId = $subModel?->komponen_penilaian_id;
        $komponen = KomponenPenilaian::find($komponenPenilaianId);

        $totalBobotLain = (float) SubKomponenPenilaian::where('komponen_penilaian_id', $komponenPenilaianId)
            ->where('id', '!=', $id)
            ->sum('bobot');
        $sisaBobot = max(0, ($komponen?->bobot ?? 100) - $totalBobotLain);

        return [
            'bobot.max' => "Jumlah bobot melebihi sisa bobot komponen. Sisa bobot yang tersedia untuk komponen ini adalah {$sisaBobot}%.",
            'bobot.min' => 'Bobot minimal adalah 1%.',
        ];
    }
}
