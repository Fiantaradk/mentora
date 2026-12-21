<?php

namespace App\Http\Requests\Admin;

use App\Models\KomponenPenilaian;
use App\Services\KomponenPenilaianService;
use Illuminate\Foundation\Http\FormRequest;

class KomponenPenilaianUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function resolveKategoriPenilai(): string
    {
        return strtolower((string) ($this->input('kategori_penilai') ?: 'penguji'));
    }

    private function resolveSisaBobotKategori(): float
    {
        $komponenPenilaian = $this->route('komponen_penilaian');
        $id = $komponenPenilaian instanceof KomponenPenilaian ? $komponenPenilaian->id : (int) $komponenPenilaian;
        $matakuliahId = $komponenPenilaian instanceof KomponenPenilaian
            ? (int) $komponenPenilaian->matakuliah_id
            : (int) KomponenPenilaian::where('id', $id)->value('matakuliah_id');

        if ($matakuliahId <= 0) {
            return 100.0;
        }

        return app(KomponenPenilaianService::class)
            ->getSisaBobotKomponen($matakuliahId, $id ?: null, $this->resolveKategoriPenilai());
    }

    public function rules(): array
    {
        $sisaBobot = $this->resolveSisaBobotKategori();

        return [
            'komponen' => 'required|string|max:255',
            'kategori_penilai' => 'required|string|in:pembimbing,penguji',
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
        $kategoriLabel = $this->resolveKategoriPenilai() === 'pembimbing' ? 'Pembimbing' : 'Penguji';
        $sisaBobot = $this->resolveSisaBobotKategori();

        return [
            'bobot.max' => "Total bobot untuk kategori {$kategoriLabel} melebihi 100%. Sisa bobot yang tersedia untuk kategori {$kategoriLabel} adalah {$sisaBobot}%.",
            'bobot.min' => 'Bobot minimal adalah 1%.',
        ];
    }
}
