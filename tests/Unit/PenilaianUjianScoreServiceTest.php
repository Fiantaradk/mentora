<?php

use App\Services\PenilaianUjianScoreService;

function makeKomponen(int $id, string $kategori, float $bobot, int $matakuliahId = 1, array $subs = []): object
{
    return (object) [
        'id' => $id,
        'matakuliah_id' => $matakuliahId,
        'matakuliah' => (object) ['nama' => "MK {$matakuliahId}"],
        'komponen' => "Komponen {$id}",
        'kategori_penilai' => $kategori,
        'bobot' => $bobot,
        'sub_komponen' => collect($subs),
    ];
}

function makeSubKomponen(int $id, float $bobot): object
{
    return (object) [
        'id' => $id,
        'sub_komponen' => "Sub {$id}",
        'bobot' => $bobot,
    ];
}

function makePenilaian(?int $komponenId, ?int $subId, int $nilai): object
{
    return (object) [
        'komponen_penilaian_id' => $komponenId,
        'sub_komponen_penilaian_id' => $subId,
        'nilai' => $nilai,
    ];
}

test('combined 100 scheme sums pembimbing and average penguji scores', function () {
    $service = new PenilaianUjianScoreService;

    $komponens = collect([
        makeKomponen(1, 'pembimbing', 40),
        makeKomponen(2, 'penguji', 60),
    ]);

    $schema = $service->analyzeKomponenSchema($komponens);
    expect($schema['skema'])->toBe(PenilaianUjianScoreService::SCHEME_COMBINED_100);
    expect($schema['bobot_pembimbing'])->toBe(40.0);
    expect($schema['bobot_penguji'])->toBe(60.0);
    expect($schema['ada_komponen_pembimbing'])->toBeTrue();

    $pembimbingEval = $service->calculateExaminerScore(
        collect([makePenilaian(1, null, 4)]),
        $komponens,
        'pembimbing'
    );
    $penguji1Eval = $service->calculateExaminerScore(
        collect([makePenilaian(2, null, 4)]),
        $komponens,
        'ketua'
    );
    $penguji2Eval = $service->calculateExaminerScore(
        collect([makePenilaian(2, null, 4)]),
        $komponens,
        'anggota'
    );

    expect($pembimbingEval['score'])->toBe(40.0);
    expect($penguji1Eval['score'])->toBe(60.0);
    expect($penguji2Eval['score'])->toBe(60.0);

    $result = $service->calculateStudentFinalResult([
        ['role' => 'pembimbing', 'score' => $pembimbingEval['score'], 'has_score' => $pembimbingEval['has_score']],
        ['role' => 'ketua', 'score' => $penguji1Eval['score'], 'has_score' => $penguji1Eval['has_score']],
        ['role' => 'anggota', 'score' => $penguji2Eval['score'], 'has_score' => $penguji2Eval['has_score']],
    ], $komponens);

    expect($result['nilai_akhir'])->toBe(100.0);
    expect($result['nilai_pembimbing'])->toBe(40.0);
    expect($result['nilai_penguji'])->toBe(60.0);
    expect($result['status_lulus'])->toBe('LULUS');
    expect($result['rumus_text'])->toContain('Nilai Pembimbing (40)');
    expect($result['rumus_text'])->toContain('Rata-rata Penguji ((60 + 60) / 2 = 60)');
});

test('combined 100 scheme handles mixed scores and sub components accurately', function () {
    $service = new PenilaianUjianScoreService;

    $komponens = collect([
        makeKomponen(1, 'pembimbing', 40, 1, [
            makeSubKomponen(11, 20),
            makeSubKomponen(12, 20),
        ]),
        makeKomponen(2, 'penguji', 60, 1, [
            makeSubKomponen(21, 30),
            makeSubKomponen(22, 30),
        ]),
    ]);

    // Pembimbing gives 3 and 3 -> (20*3 + 20*3)/4 = 30.0
    $pembimbingEval = $service->calculateExaminerScore(
        collect([makePenilaian(1, 11, 3), makePenilaian(1, 12, 3)]),
        $komponens,
        'pembimbing',
        true
    );
    // Penguji 1 gives 4 and 4 -> (30*4 + 30*4)/4 = 60.0
    $penguji1Eval = $service->calculateExaminerScore(
        collect([makePenilaian(2, 21, 4), makePenilaian(2, 22, 4)]),
        $komponens,
        'ketua',
        true
    );
    // Penguji 2 gives 2 and 2 -> (30*2 + 30*2)/4 = 30.0
    $penguji2Eval = $service->calculateExaminerScore(
        collect([makePenilaian(2, 21, 2), makePenilaian(2, 22, 2)]),
        $komponens,
        'anggota',
        true
    );

    expect($pembimbingEval['score'])->toBe(30.0);
    expect($pembimbingEval['detail_nilai'])->toHaveCount(2);
    expect($penguji1Eval['score'])->toBe(60.0);
    expect($penguji2Eval['score'])->toBe(30.0);

    $result = $service->calculateStudentFinalResult([
        ['role' => 'pembimbing', 'score' => $pembimbingEval['score'], 'has_score' => true],
        ['role' => 'ketua', 'score' => $penguji1Eval['score'], 'has_score' => true],
        ['role' => 'anggota', 'score' => $penguji2Eval['score'], 'has_score' => true],
    ], $komponens);

    // 30 + (60 + 30) / 2 = 75.0
    expect($result['nilai_akhir'])->toBe(75.0);
    expect($result['status_lulus'])->toBe('LULUS');
});

test('separate 100 scheme averages all examiners across pembimbing and penguji', function () {
    $service = new PenilaianUjianScoreService;

    $komponens = collect([
        makeKomponen(1, 'pembimbing', 100),
        makeKomponen(2, 'penguji', 100),
    ]);

    $schema = $service->analyzeKomponenSchema($komponens);
    expect($schema['skema'])->toBe(PenilaianUjianScoreService::SCHEME_AVERAGE);
    expect($schema['bobot_pembimbing'])->toBe(100.0);
    expect($schema['bobot_penguji'])->toBe(100.0);

    $result = $service->calculateStudentFinalResult([
        ['role' => 'pembimbing', 'score' => 80.0, 'has_score' => true],
        ['role' => 'ketua', 'score' => 90.0, 'has_score' => true],
        ['role' => 'anggota', 'score' => 100.0, 'has_score' => true],
    ], $komponens);

    expect($result['nilai_akhir'])->toBe(90.0);
    expect($result['rumus_pembagi'])->toBe(3);
    expect($result['rumus_text'])->toBe('( 80 + 90 + 100 ) / 3 = 90');
});

test('penguji only scheme excludes pembimbing without components from average denominator', function () {
    $service = new PenilaianUjianScoreService;

    $komponens = collect([
        makeKomponen(1, 'penguji', 50),
        makeKomponen(2, 'penguji', 50),
    ]);

    $schema = $service->analyzeKomponenSchema($komponens);
    expect($schema['skema'])->toBe(PenilaianUjianScoreService::SCHEME_AVERAGE);
    expect($schema['ada_komponen_pembimbing'])->toBeFalse();

    $result = $service->calculateStudentFinalResult([
        ['role' => 'pembimbing', 'score' => 0.0, 'has_score' => false],
        ['role' => 'ketua', 'score' => 80.0, 'has_score' => true],
        ['role' => 'anggota', 'score' => 90.0, 'has_score' => true],
    ], $komponens, false, true);

    expect($result['nilai_akhir'])->toBe(85.0);
    expect($result['rumus_pembagi'])->toBe(2);
    expect($result['status_lulus'])->toBe('LULUS');
});

test('seminar publikasi unpublished cap limits combined 100 final score to 80', function () {
    $service = new PenilaianUjianScoreService;

    $komponens = collect([
        makeKomponen(1, 'pembimbing', 40),
        makeKomponen(2, 'penguji', 60),
    ]);

    $result = $service->calculateStudentFinalResult([
        ['role' => 'pembimbing', 'score' => 38.0, 'has_score' => true],
        ['role' => 'ketua', 'score' => 57.0, 'has_score' => true],
    ], $komponens, true);

    expect($result['nilai_akhir_sebelum_cap'])->toBe(95.0);
    expect($result['nilai_akhir'])->toBe(80.0);
    expect($result['is_capped_seminar'])->toBeTrue();
    expect($result['rumus_text'])->toContain('dibatasi maks 80.00');
});

test('multi matakuliah conversion detects combined 100 scheme correctly', function () {
    $service = new PenilaianUjianScoreService;

    $komponens = collect([
        makeKomponen(1, 'pembimbing', 40, 10),
        makeKomponen(2, 'penguji', 60, 10),
        makeKomponen(3, 'pembimbing', 40, 20),
        makeKomponen(4, 'penguji', 60, 20),
    ]);

    $schema = $service->analyzeKomponenSchema($komponens);
    expect($schema['skema'])->toBe(PenilaianUjianScoreService::SCHEME_COMBINED_100);
    expect($schema['bobot_pembimbing'])->toBe(40.0);
    expect($schema['bobot_penguji'])->toBe(60.0);
});

