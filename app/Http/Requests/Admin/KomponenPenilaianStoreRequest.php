<?php

namespace App\Http\Requests\Admin;

use App\Services\KomponenPenilaianService;
use Illuminate\Foundation\Http\FormRequest;

class KomponenPenilaianStoreRequest extends FormRequest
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
        $matakuliahId = (int) $this->input('matakuliah_id');
        if ($matakuliahId <= 0) {
            return 100.0;
        }

        return app(KomponenPenilaianService::class)
            ->getSisaBobotKomponen($matakuliahId, null, $this->resolveKategoriPenilai());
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
            'matakuliah_id' => 'required|exists:matakuliah,id',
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
