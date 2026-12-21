<?php

namespace Tests\Unit;

use App\Models\Matakuliah;
use App\Models\Prodi;
use App\Services\ProdiService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class ProdiMatakuliahMatchingTest extends TestCase
{
    private function makeProdi(int $id, string $kode, string $nama): Prodi
    {
        $prodi = new Prodi();
        $prodi->id = $id;
        $prodi->kode = $kode;
        $prodi->nama = $nama;

        return $prodi;
    }

    private function makeMatakuliah(string $kode, string $nama): Matakuliah
    {
        $mk = new Matakuliah();
        $mk->kode = $kode;
        $mk->nama = $nama;

        return $mk;
    }

    private function baseProdis(): Collection
    {
        return collect([
            $this->makeProdi(1, 'E11', 'Teknik Elektro'),
            $this->makeProdi(2, 'E12', 'Teknik Industri'),
            $this->makeProdi(3, 'E13', 'Teknik Biomedis'),
            $this->makeProdi(4, 'A11', 'Teknik Informatika'),
        ]);
    }

    public function test_specific_prodi_code_maps_only_to_matching_prodi(): void
    {
        $prodis = $this->baseProdis();

        $e12Mk = $this->makeMatakuliah('E12.6701', 'Tugas Akhir Teknik Industri');
        $matchedE12 = ProdiService::resolveProdisForMatakuliah($e12Mk, $prodis);
        $this->assertSame(['E12'], $matchedE12->pluck('kode')->all());

        $e11Mk = $this->makeMatakuliah('E11.6501', 'Tugas Akhir Teknik Elektro');
        $matchedE11 = ProdiService::resolveProdisForMatakuliah($e11Mk, $prodis);
        $this->assertSame(['E11'], $matchedE11->pluck('kode')->all());
    }

    public function test_shared_faculty_code_maps_to_all_prodis_with_same_first_letter(): void
    {
        $prodis = $this->baseProdis();

        $kpMk = $this->makeMatakuliah('EF.5401', 'Kerja Praktek');
        $matched = ProdiService::resolveProdisForMatakuliah($kpMk, $prodis);

        $this->assertSame(['E11', 'E12', 'E13'], $matched->pluck('kode')->all());
        $this->assertNotContains('A11', $matched->pluck('kode')->all());
    }

    public function test_new_e_prodi_automatically_receives_shared_ef_course(): void
    {
        $prodis = $this->baseProdis()->push($this->makeProdi(5, 'E14', 'Teknik Mesin'));

        $kpMk = $this->makeMatakuliah('EF.5401', 'Kerja Praktek');
        $matched = ProdiService::resolveProdisForMatakuliah($kpMk, $prodis);

        $this->assertSame(['E11', 'E12', 'E13', 'E14'], $matched->pluck('kode')->all());
    }

    public function test_longer_prodi_prefix_takes_precedence_over_shorter_prefix(): void
    {
        $prodis = collect([
            $this->makeProdi(1, 'E11', 'Teknik Elektro S1'),
            $this->makeProdi(2, 'E11D3', 'Teknik Elektro D3'),
        ]);

        $mk = $this->makeMatakuliah('E11D3.101', 'Proyek Akhir D3');
        $matched = ProdiService::resolveProdisForMatakuliah($mk, $prodis);

        $this->assertSame(['E11D3'], $matched->pluck('kode')->all());
    }

    public function test_seminar_course_with_prodi_code_matches_only_that_prodi(): void
    {
        $prodis = $this->baseProdis();
        $allCourses = collect([
            $this->makeMatakuliah('E127806', 'Seminar dan Publikasi Ilmiah'),
            $this->makeMatakuliah('E132801', 'Tugas Akhir 2 (Seminar Hasil)'),
            $this->makeMatakuliah('EF201806', 'Kerja Praktek'),
        ]);

        $ti = $prodis->firstWhere('kode', 'E12');
        $te = $prodis->firstWhere('kode', 'E11');
        $tb = $prodis->firstWhere('kode', 'E13');

        $tiHasSeminar = ProdiService::getMatakuliahForProdi($ti, $prodis, $allCourses)
            ->contains(fn (Matakuliah $mk) => ProdiService::matchesCourseType($mk, 'SEMINAR'));
        $teHasSeminar = ProdiService::getMatakuliahForProdi($te, $prodis, $allCourses)
            ->contains(fn (Matakuliah $mk) => ProdiService::matchesCourseType($mk, 'SEMINAR'));
        $tbHasSeminar = ProdiService::getMatakuliahForProdi($tb, $prodis, $allCourses)
            ->contains(fn (Matakuliah $mk) => ProdiService::matchesCourseType($mk, 'SEMINAR'));

        $this->assertTrue($tiHasSeminar);
        $this->assertFalse($teHasSeminar);
        $this->assertFalse($tbHasSeminar);
    }
}

