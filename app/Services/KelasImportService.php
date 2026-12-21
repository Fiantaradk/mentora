<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Matakuliah;
use App\Models\PesertaKelas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelasImportService
{
    /**
     * Import Kelas and Peserta Kelas from an uploaded Excel or CSV file.
     */
    public function import(UploadedFile $file, int $periodeId, int $koordinatorId): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        if (count($rows) <= 1) {
            return [
                'success' => false,
                'message' => 'File Excel kosong atau hanya berisi header.',
                'created_kelas_count' => 0,
                'created_peserta_count' => 0,
                'errors' => [],
            ];
        }

        // Extract header
        $header = array_map(fn ($col) => strtolower(trim((string) $col)), array_shift($rows));

        $kodeMkIndex = array_search('kode_mk', $header);
        if ($kodeMkIndex === false) {
            $kodeMkIndex = array_search('matakuliah', $header);
        }
        if ($kodeMkIndex === false) {
            $kodeMkIndex = array_search('kode', $header);
        }

        $dosenNppIndex = array_search('dosen_npp', $header);
        if ($dosenNppIndex === false) {
            $dosenNppIndex = array_search('npp_dosen', $header);
        }
        if ($dosenNppIndex === false) {
            $dosenNppIndex = array_search('dosen_id', $header);
        }

        $nimMahasiswaIndex = array_search('nim_mahasiswa', $header);
        if ($nimMahasiswaIndex === false) {
            $nimMahasiswaIndex = array_search('nim', $header);
        }
        if ($nimMahasiswaIndex === false) {
            $nimMahasiswaIndex = array_search('npp_nim', $header);
        }

        if ($kodeMkIndex === false || $dosenNppIndex === false) {
            return [
                'success' => false,
                'message' => 'Format kolom Excel tidak sesuai. Kolom "kode_mk" dan "dosen_npp" wajib ada.',
                'created_kelas_count' => 0,
                'created_peserta_count' => 0,
                'errors' => [],
            ];
        }

        $createdKelasCount = 0;
        $createdPesertaCount = 0;
        $errors = [];

        DB::transaction(function () use (
            $rows,
            $kodeMkIndex,
            $dosenNppIndex,
            $nimMahasiswaIndex,
            $periodeId,
            $koordinatorId,
            &$createdKelasCount,
            &$createdPesertaCount,
            &$errors
        ) {
            // Cache lookup maps
            $matakuliahList = Matakuliah::all();
            $usersList = User::select('id', 'npp_nim', 'name')->get()->keyBy(fn ($u) => strtolower((string) $u->npp_nim));

            // Keep track of created/loaded kelas instances: key = "mkId_dosenId"
            $kelasMap = [];

            foreach ($rows as $rowIndex => $row) {
                $rowNumber = $rowIndex + 2;
                $kodeMkInput = trim((string) ($row[$kodeMkIndex] ?? ''));
                $dosenNppInput = trim((string) ($row[$dosenNppIndex] ?? ''));
                $nimMhsInput = $nimMahasiswaIndex !== false ? trim((string) ($row[$nimMahasiswaIndex] ?? '')) : '';

                if (empty($kodeMkInput) && empty($dosenNppInput) && empty($nimMhsInput)) {
                    continue; // Skip empty row
                }

                if (empty($kodeMkInput) || empty($dosenNppInput)) {
                    $errors[] = "Baris {$rowNumber}: Kode Matakuliah dan NPP Dosen wajib diisi.";
                    continue;
                }

                // Match Matakuliah by kode or nama
                $matakuliah = $matakuliahList->first(function ($mk) use ($kodeMkInput) {
                    return strtolower($mk->kode) === strtolower($kodeMkInput) || strtolower($mk->nama) === strtolower($kodeMkInput);
                });

                if (! $matakuliah) {
                    $errors[] = "Baris {$rowNumber}: Matakuliah dengan kode/nama '{$kodeMkInput}' tidak ditemukan.";
                    continue;
                }

                // Match Dosen User by NPP
                $dosenUser = $usersList->get(strtolower($dosenNppInput));
                if (! $dosenUser) {
                    $errors[] = "Baris {$rowNumber}: Dosen dengan NPP '{$dosenNppInput}' tidak ditemukan.";
                    continue;
                }

                // Find or create Kelas for (matakuliah_id, periode_id, koordinator_id, dosen_id, tipe_kelas = 'Grup')
                $kelasKey = "{$matakuliah->id}_{$dosenUser->id}";
                if (! isset($kelasMap[$kelasKey])) {
                    $existingKelas = Kelas::where('matakuliah_id', $matakuliah->id)
                        ->where('periode_id', $periodeId)
                        ->where('dosen_id', $dosenUser->id)
                        ->where('tipe_kelas', 'Grup')
                        ->first();

                    if (! $existingKelas) {
                        $existingKelas = Kelas::create([
                            'matakuliah_id' => $matakuliah->id,
                            'periode_id' => $periodeId,
                            'koordinator_id' => $koordinatorId,
                            'dosen_id' => $dosenUser->id,
                            'tipe_kelas' => 'Grup',
                        ]);
                        $createdKelasCount++;
                    }

                    $kelasMap[$kelasKey] = $existingKelas;
                }

                $kelas = $kelasMap[$kelasKey];

                // Process student if NIM is provided
                if (! empty($nimMhsInput)) {
                    $mhsUser = $usersList->get(strtolower($nimMhsInput));
                    if (! $mhsUser) {
                        $errors[] = "Baris {$rowNumber}: Mahasiswa dengan NIM '{$nimMhsInput}' tidak ditemukan.";
                        continue;
                    }

                    // Attach to PesertaKelas if not already attached
                    $pesertaExists = PesertaKelas::where('kelas_id', $kelas->id)
                        ->where('mahasiswa_id', $mhsUser->id)
                        ->exists();

                    if (! $pesertaExists) {
                        PesertaKelas::create([
                            'kelas_id' => $kelas->id,
                            'mahasiswa_id' => $mhsUser->id,
                        ]);
                        $createdPesertaCount++;
                    }
                }
            }
        });

        return [
            'success' => true,
            'message' => "Proses import kelas selesai. {$createdKelasCount} kelas baru dibuat/diperbarui, {$createdPesertaCount} peserta kelas ditambahkan.",
            'created_kelas_count' => $createdKelasCount,
            'created_peserta_count' => $createdPesertaCount,
            'errors' => $errors,
        ];
    }

    /**
     * Download template for Kelas & Peserta Excel Import.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kelas & Peserta');

        // Headers
        $headers = [
            'kode_mk',
            'dosen_npp',
            'nim_mahasiswa',
        ];

        $sheet->fromArray([$headers], null, 'A1');

        // Style header row
        $headerRange = 'A1:C1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');

        // Sample Data Rows
        $sampleData = [
            ['MK001', '0686.11.1990.001', 'A11.2023.12345'],
            ['MK001', '0686.11.1990.001', 'A11.2023.12346'],
            ['MK002', '0686.11.1990.002', 'A11.2023.12347'],
        ];

        $sheet->fromArray($sampleData, null, 'A2');

        foreach (range('A', 'C') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_Import_Kelas.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
