<?php

namespace App\Http\Controllers;

use App\Models\FormKP;
use App\Models\FormMBKM;
use App\Services\ProdiService;
use App\Services\SuratCryptoService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class VerifikasiSuratController extends Controller
{
    public function show(Request $request, SuratCryptoService $cryptoService): Response
    {
        $token = trim((string) $request->query('token', ''));

        if ($token === '') {
            return Inertia::render('verifikasi_surat/show', [
                'status' => 'idle',
                'token' => '',
                'message' => null,
                'surat' => null,
                'crypto_meta' => null,
                'integrity_checks' => [],
            ]);
        }

        return Inertia::render(
            'verifikasi_surat/show',
            $this->buildVerificationProps($token, $cryptoService)
        );
    }

    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
        ], [
            'token.required' => 'Masukkan token atau tautan QR surat pengantar terlebih dahulu.',
        ]);

        $extractedToken = $this->extractTokenFromInput($validated['token']);

        return redirect()->route('verifikasi-surat.show', ['token' => $extractedToken]);
    }

    private function extractTokenFromInput(string $input): string
    {
        $trimmed = trim($input);

        if (str_contains($trimmed, 'token=')) {
            $parsedUrl = parse_url($trimmed);
            if (is_array($parsedUrl) && isset($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);
                if (isset($queryParams['token']) && is_string($queryParams['token'])) {
                    return trim($queryParams['token']);
                }
            }
        }

        return $trimmed;
    }

    /**
     * Evaluate consistency between decrypted token payload and current database records.
     *
     * @param  array<string, mixed>  $payload
     * @param  iterable<int, mixed>  $records
     * @return array{matched: bool, checks: array<string, bool>, mismatched_fields: array<int, string>}
     */
    public function evaluateDbConsistency(string $jenis, array $payload, iterable $records): array
    {
        $recordCollection = collect($records)->values();
        $expectedIds = array_values(array_unique(array_filter(array_map('intval', (array) ($payload['ids'] ?? [])))));

        if ($recordCollection->isEmpty()) {
            return [
                'matched' => false,
                'checks' => [
                    'jumlah_data' => false,
                    'nomor_surat' => false,
                    'nama_perusahaan' => false,
                    'daftar_nim' => false,
                    'tgl_penerbitan' => false,
                ],
                'mismatched_fields' => ['data_surat'],
            ];
        }

        $expectedNoSurat = trim((string) ($payload['no'] ?? ''));
        $expectedPerusahaan = trim((string) ($payload['p'] ?? ''));
        $expectedTglPenerbitan = trim((string) ($payload['d'] ?? ''));
        $expectedNims = $this->normalizeNimList((array) ($payload['n'] ?? []));

        $countMatch = $expectedIds === [] || $recordCollection->count() === count($expectedIds);

        $noSuratMatch = $expectedNoSurat !== '' && $recordCollection->every(function ($record) use ($expectedNoSurat) {
            return hash_equals($expectedNoSurat, trim((string) ($record->nomor_surat ?? '')));
        });

        $perusahaanMatch = $expectedPerusahaan !== '' && $recordCollection->every(function ($record) use ($expectedPerusahaan) {
            $actualPerusahaan = trim((string) ($record->lokasiKp?->nama_perusahaan ?? '-'));

            return hash_equals($expectedPerusahaan, $actualPerusahaan);
        });

        $actualNims = $this->normalizeNimList(
            $recordCollection->map(function ($record) use ($jenis) {
                $user = $record->mahasiswa;

                return $jenis === 'mbkm'
                    ? ($record->nim ?? $user?->npp_nim ?? '')
                    : ($user?->npp_nim ?? '');
            })->all()
        );
        $nimMatch = $expectedNims === [] || $actualNims === $expectedNims;

        $tglPenerbitanMatch = $recordCollection->every(function ($record) use ($expectedTglPenerbitan) {
            if ($expectedTglPenerbitan === '' || empty($record->tanggal_penerbitan_surat)) {
                return true;
            }

            $formatted = Carbon::parse($record->tanggal_penerbitan_surat)->locale('id')->isoFormat('D MMMM Y');

            return hash_equals($expectedTglPenerbitan, trim($formatted));
        });

        $checks = [
            'jumlah_data' => $countMatch,
            'nomor_surat' => $noSuratMatch,
            'nama_perusahaan' => $perusahaanMatch,
            'daftar_nim' => $nimMatch,
            'tgl_penerbitan' => $tglPenerbitanMatch,
        ];

        $labelMap = [
            'jumlah_data' => 'jumlah data mahasiswa',
            'nomor_surat' => 'nomor surat',
            'nama_perusahaan' => 'nama perusahaan tujuan',
            'daftar_nim' => 'daftar NIM mahasiswa',
            'tgl_penerbitan' => 'tanggal penerbitan surat',
        ];

        $mismatched = [];
        foreach ($checks as $key => $passed) {
            if (! $passed) {
                $mismatched[] = $labelMap[$key];
            }
        }

        return [
            'matched' => $mismatched === [],
            'checks' => $checks,
            'mismatched_fields' => $mismatched,
        ];
    }

    /**
     * @param  array<int, mixed>  $nims
     * @return array<int, string>
     */
    private function normalizeNimList(array $nims): array
    {
        $normalized = array_values(array_filter(array_map(
            fn ($nim) => strtoupper(trim((string) $nim)),
            $nims
        ), fn (string $nim) => $nim !== ''));

        sort($normalized);

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildVerificationProps(string $token, SuratCryptoService $cryptoService): array
    {
        try {
            $decrypted = $cryptoService->decryptSuratToken($token);
        } catch (Throwable) {
            return [
                'status' => 'invalid',
                'token' => $token,
                'message' => 'Dokumen tidak dapat diverifikasi. Kode verifikasi tidak valid atau telah diubah.',
                'surat' => null,
                'crypto_meta' => null,
                'integrity_checks' => [],
            ];
        }

        $payload = $decrypted['payload'];
        $jenis = ($payload['t'] ?? 'kp') === 'mbkm' ? 'mbkm' : 'kp';
        $ids = array_values(array_filter(array_map('intval', (array) ($payload['ids'] ?? []))));

        $dbMatched = false;
        $consistency = [
            'matched' => false,
            'checks' => [
                'jumlah_data' => false,
                'nomor_surat' => false,
                'nama_perusahaan' => false,
                'daftar_nim' => false,
                'tgl_penerbitan' => false,
            ],
            'mismatched_fields' => ['data_surat'],
        ];
        $alamatPerusahaan = '-';
        $mahasiswaList = [];

        try {
            if ($ids !== []) {
                $records = $jenis === 'mbkm'
                    ? FormMBKM::with(['mahasiswa', 'lokasiKp', 'pembimbing'])->whereIn('id', $ids)->get()
                    : FormKP::with(['mahasiswa', 'lokasiKp', 'pembimbing'])->whereIn('id', $ids)->get();

                if ($records->isNotEmpty()) {
                    $consistency = $this->evaluateDbConsistency($jenis, $payload, $records);
                    $dbMatched = $consistency['matched'];

                    $firstRecord = $records->first();
                    $alamatPerusahaan = (string) ($firstRecord?->lokasiKp?->alamat ?? '-');

                    $mahasiswaList = $records->map(function ($record) use ($jenis) {
                        $user = $record->mahasiswa;
                        $nim = $jenis === 'mbkm'
                            ? ($record->nim ?? $user?->npp_nim ?? '-')
                            : ($user?->npp_nim ?? '-');
                        $nama = $jenis === 'mbkm'
                            ? ($record->nama ?? $user?->name ?? '-')
                            : ($user?->name ?? '-');

                        return [
                            'nama' => $nama,
                            'nim' => $nim,
                            'prodi' => ProdiService::resolve(null, (string) $nim),
                            'dosen_pembimbing' => $record->pembimbing?->name ?? '-',
                        ];
                    })->values()->all();
                }
            }
        } catch (Throwable) {
            $dbMatched = false;
        }

        if ($mahasiswaList === []) {
            $mahasiswaList = collect((array) ($payload['n'] ?? []))->map(function ($nim) {
                $nimStr = (string) $nim;

                return [
                    'nama' => '-',
                    'nim' => $nimStr,
                    'prodi' => ProdiService::resolve(null, $nimStr),
                    'dosen_pembimbing' => '-',
                ];
            })->values()->all();
        }

        $integrityChecks = [
            ['label' => 'Jumlah data mahasiswa', 'passed' => $consistency['checks']['jumlah_data']],
            ['label' => 'Nomor surat', 'passed' => $consistency['checks']['nomor_surat']],
            ['label' => 'Nama perusahaan tujuan', 'passed' => $consistency['checks']['nama_perusahaan']],
            ['label' => 'Daftar NIM mahasiswa', 'passed' => $consistency['checks']['daftar_nim']],
            ['label' => 'Tanggal penerbitan surat', 'passed' => $consistency['checks']['tgl_penerbitan']],
        ];

        $message = $dbMatched
            ? 'Dokumen ini terdaftar dan sesuai dengan data resmi Fakultas Teknologi Cerdas, Universitas Dian Nuswantoro.'
            : ($consistency['mismatched_fields'] !== ['data_surat']
                ? 'Kode verifikasi terbaca, namun terdapat ketidaksesuaian pada: '.implode(', ', $consistency['mismatched_fields']).'. Mohon konfirmasi ke sekretariat fakultas.'
                : 'Kode verifikasi terbaca, namun data surat di sistem tidak ditemukan atau telah mengalami perubahan.');

        return [
            'status' => 'valid',
            'token' => '',
            'message' => $message,
            'surat' => [
                'jenis_label' => $jenis === 'mbkm'
                    ? 'Surat Pengantar Magang (MBKM)'
                    : 'Surat Pengantar Kerja Praktik (KP)',
                'no_surat' => (string) ($payload['no'] ?? '-'),
                'nama_perusahaan' => (string) ($payload['p'] ?? '-'),
                'alamat_perusahaan' => $alamatPerusahaan,
                'tgl_penerbitan' => (string) ($payload['d'] ?? '-'),
                'tgl_mulai' => (string) ($payload['m'] ?? '-'),
                'tgl_selesai' => (string) ($payload['s'] ?? '-'),
                'db_synced' => $dbMatched,
                'mahasiswa_list' => $mahasiswaList,
            ],
            'crypto_meta' => $decrypted['meta'],
            'integrity_checks' => $integrityChecks,
        ];
    }
}
