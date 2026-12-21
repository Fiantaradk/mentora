<?php

namespace App\Services;

use App\Models\AcademicInfo;
use App\Models\Mahasiswa;
use App\Models\RegistrasiMk;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserImportService
{
    /**
     * Import users from an uploaded Excel or CSV file.
     */
    public function import(UploadedFile $file, int $periodeId, int $matakuliahId): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        if (count($rows) <= 1) {
            return [
                'success' => false,
                'message' => 'File Excel kosong atau hanya berisi header.',
                'imported_count' => 0,
                'updated_count' => 0,
                'errors' => [],
            ];
        }

        // Extract header
        $header = array_map(fn ($col) => strtolower(trim((string) $col)), array_shift($rows));
        
        $nppIndex = array_search('npp_nim', $header);
        if ($nppIndex === false) {
            $nppIndex = array_search('npp', $header);
        }
        if ($nppIndex === false) {
            $nppIndex = array_search('nim', $header);
        }

        $nameIndex = array_search('name', $header);
        if ($nameIndex === false) {
            $nameIndex = array_search('nama', $header);
        }

        $emailIndex = array_search('email', $header);
        $roleIndex = array_search('role', $header);
        if ($roleIndex === false) {
            $roleIndex = array_search('peran', $header);
        }

        $pembimbingNppIndex = array_search('pembimbing_npp', $header);
        if ($pembimbingNppIndex === false) {
            $pembimbingNppIndex = array_search('npp_pembimbing', $header);
        }

        $semesterIndex = array_search('semester', $header);
        $sksIndex = array_search('sks', $header);
        $ipkIndex = array_search('ipk', $header);
        $lulusStatIndex = array_search('lulus_statistika', $header);
        $ambilMetopelIndex = array_search('ambil_metopel', $header);
        $ambilPpt2Index = array_search('ambil_ppt_2', $header);

        if ($nppIndex === false) {
            return [
                'success' => false,
                'message' => 'Format kolom Excel tidak sesuai. Kolom "npp_nim" atau "nim" wajib ada.',
                'imported_count' => 0,
                'updated_count' => 0,
                'errors' => [],
            ];
        }

        $importedCount = 0;
        $updatedCount = 0;
        $errors = [];

        DB::transaction(function () use (
            $rows,
            $nppIndex,
            $nameIndex,
            $emailIndex,
            $roleIndex,
            $pembimbingNppIndex,
            $semesterIndex,
            $sksIndex,
            $ipkIndex,
            $lulusStatIndex,
            $ambilMetopelIndex,
            $ambilPpt2Index,
            $periodeId,
            $matakuliahId,
            &$importedCount,
            &$updatedCount,
            &$errors
        ) {
            $allRoles = Role::all()->keyBy(fn ($r) => strtolower($r->name));
            $mahasiswaRole = $allRoles->get('mahasiswa');

            foreach ($rows as $rowIndex => $row) {
                $rowNumber = $rowIndex + 2; // header is row 1
                $nppNim = trim((string) ($row[$nppIndex] ?? ''));
                $name = $nameIndex !== false ? trim((string) ($row[$nameIndex] ?? '')) : '';

                if (empty($nppNim)) {
                    continue; // Skip empty rows
                }

                $email = ($emailIndex !== false && ! empty($row[$emailIndex]))
                    ? trim((string) $row[$emailIndex])
                    : null;

                $roleName = $roleIndex !== false && ! empty($row[$roleIndex])
                    ? strtolower(trim((string) $row[$roleIndex]))
                    : 'mahasiswa';

                $targetRole = $allRoles->get($roleName) ?? $mahasiswaRole;
                $isMahasiswa = $targetRole && strtolower($targetRole->name) === 'mahasiswa';

                // Check if user exists by npp_nim
                $user = User::where('npp_nim', $nppNim)->first();
                if (! $user && ! empty($email)) {
                    // Try by email if npp_nim search returned null
                    $user = User::where('email', $email)->first();
                }

                if (! $user) {
                    $userEmail = ! empty($email)
                        ? $email
                        : strtolower(str_replace(' ', '', $nppNim)).'@example.com';
                    $userName = ! empty($name) ? $name : $nppNim;

                    $user = User::create([
                        'npp_nim' => $nppNim,
                        'name' => $userName,
                        'email' => $userEmail,
                        'password' => Hash::make($nppNim),
                    ]);
                    $importedCount++;
                } else {
                    $userUpdateData = [];
                    if (! empty($name)) {
                        $userUpdateData['name'] = $name;
                    }
                    if (! empty($email)) {
                        $userUpdateData['email'] = $email;
                    }
                    if (! empty($userUpdateData)) {
                        $user->update($userUpdateData);
                    }
                    $updatedCount++;
                }

                // Sync role
                if ($targetRole) {
                    if (! $user->roles()->where('role_id', $targetRole->id)->exists()) {
                        $user->roles()->syncWithoutDetaching([$targetRole->id]);
                    }
                }

                // Process Mahasiswa specific details
                if ($isMahasiswa) {
                    $mahasiswa = Mahasiswa::firstOrCreate(
                        ['user_id' => $user->id]
                    );

                    if ($pembimbingNppIndex !== false && ! empty($row[$pembimbingNppIndex])) {
                        $pembimbingNpp = trim((string) $row[$pembimbingNppIndex]);
                        $pembimbingUser = User::where('npp_nim', $pembimbingNpp)->first();
                        if ($pembimbingUser) {
                            $mahasiswa->update(['pembimbing_id' => $pembimbingUser->id]);
                        }
                    }

                    // Only update academic info fields if explicitly present with a value in the Excel
                    $academicData = [];
                    if ($semesterIndex !== false && isset($row[$semesterIndex]) && $row[$semesterIndex] !== '') {
                        $academicData['semester'] = intval($row[$semesterIndex]);
                    }
                    if ($sksIndex !== false && isset($row[$sksIndex]) && $row[$sksIndex] !== '') {
                        $academicData['sks'] = intval($row[$sksIndex]);
                    }
                    if ($ipkIndex !== false && isset($row[$ipkIndex]) && $row[$ipkIndex] !== '') {
                        $academicData['ipk'] = floatval($row[$ipkIndex]);
                    }
                    if ($lulusStatIndex !== false && isset($row[$lulusStatIndex]) && $row[$lulusStatIndex] !== '') {
                        $academicData['lulus_statistika'] = $this->parseBoolean($row[$lulusStatIndex]);
                    }
                    if ($ambilMetopelIndex !== false && isset($row[$ambilMetopelIndex]) && $row[$ambilMetopelIndex] !== '') {
                        $academicData['ambil_metopel'] = $this->parseBoolean($row[$ambilMetopelIndex]);
                    }
                    if ($ambilPpt2Index !== false && isset($row[$ambilPpt2Index]) && $row[$ambilPpt2Index] !== '') {
                        $academicData['ambil_ppt_2'] = $this->parseBoolean($row[$ambilPpt2Index]);
                    }

                    if (! empty($academicData)) {
                        AcademicInfo::updateOrCreate(
                            ['mahasiswa_id' => $mahasiswa->id],
                            $academicData
                        );
                    }

                    // Enroll student to registrasi_mk if not enrolled yet for selected MK & Periode
                    if ($matakuliahId && $periodeId) {
                        RegistrasiMk::firstOrCreate([
                            'user_id' => $user->id,
                            'matakuliah_id' => $matakuliahId,
                            'periode_id' => $periodeId,
                        ]);
                    }
                }
            }
        });

        return [
            'success' => true,
            'message' => "Proses import selesai. {$importedCount} data baru ditambahkan, {$updatedCount} data diperbarui.",
            'imported_count' => $importedCount,
            'updated_count' => $updatedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Download template for User Excel Import.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Users');

        // Headers
        $headers = [
            'npp_nim',
            'name',
            'email',
            'role',
            'pembimbing_npp',
            'semester',
            'sks',
            'ipk',
            'lulus_statistika',
            'ambil_metopel',
            'ambil_ppt_2',
        ];

        $sheet->fromArray([$headers], null, 'A1');

        // Style header row
        $headerRange = 'A1:K1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');

        // Sample Data Rows
        $sampleData = [
            // Sample Mahasiswa
            ['A11.2023.12345', 'Budi Santoso', 'budi@mhs.dinus.ac.id', 'Mahasiswa', '0686.11.1990.001', 5, 90, 3.55, 'Ya', 'Ya', 'Tidak'],
            ['A11.2023.12346', 'Siti Rahma', 'siti@mhs.dinus.ac.id', 'Mahasiswa', '0686.11.1990.001', 5, 88, 3.42, 'Ya', 'Tidak', 'Tidak'],
            // Sample Dosen / Non-Mahasiswa
            ['0686.11.1990.001', 'Dr. Agus Setiawan, M.Kom', 'agus@dsn.dinus.ac.id', 'Dosen', '', '', '', '', '', '', ''],
        ];

        $sheet->fromArray($sampleData, null, 'A2');

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_Import_Users.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Helper to parse string / numeric boolean values.
     */
    private function parseBoolean(mixed $val): bool
    {
        if (is_bool($val)) {
            return $val;
        }

        $clean = strtolower(trim((string) $val));

        return in_array($clean, ['1', 'true', 'ya', 'y', 'yes'], true);
    }
}
