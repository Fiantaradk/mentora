<?php

namespace App\Services;

use App\Models\User;

class MahasiswaEligibilityService
{
    /**
     * Check if a student meets academic requirements for Seminar and KP registration.
     * 
     * Requirements:
     * - IPK > 2.0
     * - Lulus Statistika (lulus_statistika == true)
     * - Semester >= 5
     * - If Semester >= 6, Ambil Metopel (ambil_metopel == true)
     * 
     * @param int|User $user
     * @return array
     */
    public function checkEligibility(int|User $user): array
    {
        $userModel = $user instanceof User ? $user : User::find($user);

        if (! $userModel) {
            return [
                'is_eligible' => false,
                'academic_info' => null,
                'requirements' => [],
                'messages' => ['Data user tidak ditemukan.'],
            ];
        }

        $mahasiswa = $userModel->mahasiswa;
        $academicInfo = $mahasiswa?->academicInfo;

        if (! $academicInfo) {
            return [
                'is_eligible' => false,
                'academic_info' => null,
                'requirements' => [
                    'ipk' => ['status' => false, 'value' => 0, 'target' => '> 2.00', 'label' => 'IPK > 2.00'],
                    'lulus_statistika' => ['status' => false, 'value' => false, 'target' => 'Lulus', 'label' => 'Lulus Mata Kuliah Statistika'],
                    'semester' => ['status' => false, 'value' => 0, 'target' => '>= 5', 'label' => 'Minimal Semester 5'],
                    'ambil_metopel' => ['status' => false, 'value' => false, 'target' => 'Ambil (Ya)', 'label' => 'Mengambil Metopel', 'required' => false],
                ],
                'messages' => ['Data informasi akademik mahasiswa belum terdaftar. Silakan hubungi admin.'],
            ];
        }

        $ipk = (float) $academicInfo->ipk;
        $semester = (int) $academicInfo->semester;
        $lulusStatistika = (bool) $academicInfo->lulus_statistika;
        $ambilMetopel = (bool) $academicInfo->ambil_metopel;

        // 1. IPK > 2.0
        $ipkPassed = $ipk > 2.0;

        // 2. Lulus Statistika
        $statistikaPassed = $lulusStatistika;

        // 3. Semester >= 5
        $semesterPassed = $semester >= 5;

        // 4. If semester >= 6, then ambil_metopel must be true
        $metopelRequired = $semester >= 6;
        $metopelPassed = $metopelRequired ? $ambilMetopel : true;

        $messages = [];

        if (! $ipkPassed) {
            $messages[] = sprintf('IPK Anda (%.2f) belum memenuhi syarat minimal (> 2.00).', $ipk);
        }

        if (! $statistikaPassed) {
            $messages[] = 'Anda belum dinyatakan lulus mata kuliah Statistika.';
        }

        if (! $semesterPassed) {
            $messages[] = sprintf('Semester Anda saat ini (%d) kurang dari batas minimal (Semester 5).', $semester);
        }

        if ($metopelRequired && ! $ambilMetopel) {
            $messages[] = sprintf('Karena Anda berada di Semester %d, Anda diwajibkan telah mengambil mata kuliah Metopel.', $semester);
        }

        $isEligible = $ipkPassed && $statistikaPassed && $semesterPassed && $metopelPassed;

        return [
            'is_eligible' => $isEligible,
            'academic_info' => [
                'semester' => $semester,
                'sks' => $academicInfo->sks,
                'ipk' => $ipk,
                'lulus_statistika' => $lulusStatistika,
                'ambil_metopel' => $ambilMetopel,
            ],
            'requirements' => [
                'ipk' => [
                    'status' => $ipkPassed,
                    'value' => sprintf('%.2f', $ipk),
                    'target' => '> 2.00',
                    'label' => 'IPK > 2.00',
                ],
                'lulus_statistika' => [
                    'status' => $statistikaPassed,
                    'value' => $lulusStatistika ? 'Lulus' : 'Belum Lulus',
                    'target' => 'Lulus',
                    'label' => 'Lulus Mata Kuliah Statistika',
                ],
                'semester' => [
                    'status' => $semesterPassed,
                    'value' => "Semester {$semester}",
                    'target' => '>= Semester 5',
                    'label' => 'Minimal Semester 5',
                ],
                'ambil_metopel' => [
                    'status' => $metopelPassed,
                    'value' => $ambilMetopel ? 'Sudah Ambil' : 'Belum Ambil',
                    'target' => $metopelRequired ? 'Wajib Ambil' : 'Opsional (Sem < 6)',
                    'label' => 'Mengambil Metopel (Wajib jika Semester ≥ 6)',
                    'required' => $metopelRequired,
                ],
            ],
            'messages' => $messages,
        ];
    }
}
