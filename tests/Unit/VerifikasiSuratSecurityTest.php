<?php

namespace Tests\Unit;

use App\Http\Controllers\VerifikasiSuratController;
use App\Models\FormKP;
use App\Models\FormMBKM;
use App\Models\LokasiKp;
use App\Models\User;
use App\Services\SuratCryptoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class VerifikasiSuratSecurityTest extends TestCase
{
    private const TEST_MASTER_KEY = 'base64:MDEyMzQ1Njc4OWFiY2RlZjAxMjM0NTY3ODlhYmNkZWY=';

    private function samplePayload(string $jenis = 'kp', array $ids = [101], array $nims = ['A11.2026.16750']): array
    {
        return (new SuratCryptoService)->buildSuratPayload(
            jenis: $jenis,
            ids: $ids,
            noSurat: '045/FTC-UDINUS/KP/XII/2026',
            namaPerusahaan: 'PT Teknologi Nusantara',
            tglPenerbitan: '21 Desember 2026',
            tglMulai: '1 Februari 2027',
            tglSelesai: '31 Mei 2027',
            nimList: $nims,
        );
    }

    private function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $encoded): string
    {
        $remainder = strlen($encoded) % 4;
        if ($remainder > 0) {
            $encoded .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($encoded, '-_', '+/'), true);
    }

    public function test_it_rejects_single_bit_tampering_in_every_binary_segment(): void
    {
        $service = new SuratCryptoService;
        $token = $service->encryptSuratPayload($this->samplePayload(), self::TEST_MASTER_KEY);
        $raw = $this->base64UrlDecode($token);

        // Segment offsets: VERSION (0), SALT (1..16), IV (17..28), TAG (29..44), CIPHERTEXT (45..end)
        $offsets = [
            'version' => 0,
            'salt' => 1,
            'iv' => 17,
            'tag' => 29,
            'ciphertext' => 45,
        ];

        foreach ($offsets as $segment => $offset) {
            $tamperedRaw = $raw;
            $tamperedRaw[$offset] = chr(ord($tamperedRaw[$offset]) ^ 0x01);
            $tamperedToken = $this->base64UrlEncode($tamperedRaw);

            try {
                $service->decryptSuratToken($tamperedToken, self::TEST_MASTER_KEY);
                $this->fail("Tampering pada segmen [{$segment}] seharusnya ditolak.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_it_rejects_decryption_when_aad_context_differs(): void
    {
        $service = new SuratCryptoService;
        config(['crypto.aad' => 'mentora:surat-pengantar:v1']);
        $token = $service->encryptSuratPayload($this->samplePayload(), self::TEST_MASTER_KEY);

        config(['crypto.aad' => 'mentora:surat-pengantar:v2']);

        $this->expectException(InvalidArgumentException::class);
        $service->decryptSuratToken($token, self::TEST_MASTER_KEY);
    }

    public function test_it_rejects_malformed_empty_truncated_and_wrong_version_tokens(): void
    {
        $service = new SuratCryptoService;

        $invalidInputs = [
            'empty' => '',
            'whitespace' => '   ',
            'illegal_chars' => 'abc+def/ghi=***',
            'too_short' => $this->base64UrlEncode("\x01".str_repeat('A', 20)),
            'wrong_version' => $this->base64UrlEncode("\x02".str_repeat('A', 60)),
        ];

        foreach ($invalidInputs as $label => $input) {
            try {
                $service->decryptSuratToken($input, self::TEST_MASTER_KEY);
                $this->fail("Token tidak valid [{$label}] seharusnya ditolak.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_it_rejects_validly_encrypted_json_with_incomplete_structure(): void
    {
        $service = new SuratCryptoService;
        $token = $service->encryptSuratPayload(['foo' => 'bar'], self::TEST_MASTER_KEY);

        $this->expectException(InvalidArgumentException::class);
        $service->decryptSuratToken($token, self::TEST_MASTER_KEY);
    }

    public function test_db_consistency_checker_detects_matching_and_drifted_fields_for_kp(): void
    {
        $controller = new VerifikasiSuratController;
        $payload = $this->samplePayload('kp', [101, 102], ['A11.2026.16750', 'A11.2026.16751']);

        $lokasi = new LokasiKp(['nama_perusahaan' => 'PT Teknologi Nusantara', 'alamat' => 'Jl. Pemuda 1']);
        $mhs1 = new User(['name' => 'Elfiantara', 'npp_nim' => 'A11.2026.16750']);
        $mhs2 = new User(['name' => 'Mahasiswa Dua', 'npp_nim' => 'A11.2026.16751']);

        $rec1 = new FormKP([
            'nomor_surat' => '045/FTC-UDINUS/KP/XII/2026',
            'tanggal_penerbitan_surat' => '2026-12-21',
        ]);
        $rec1->setRelation('lokasiKp', $lokasi);
        $rec1->setRelation('mahasiswa', $mhs1);

        $rec2 = new FormKP([
            'nomor_surat' => '045/FTC-UDINUS/KP/XII/2026',
            'tanggal_penerbitan_surat' => '2026-12-21',
        ]);
        $rec2->setRelation('lokasiKp', $lokasi);
        $rec2->setRelation('mahasiswa', $mhs2);

        $matched = $controller->evaluateDbConsistency('kp', $payload, [$rec1, $rec2]);
        $this->assertTrue($matched['matched']);
        $this->assertSame([], $matched['mismatched_fields']);

        // Drift 1: nama perusahaan diubah di database
        $driftedLokasi = new LokasiKp(['nama_perusahaan' => 'PT Perusahaan Palsu']);
        $rec2Drifted = clone $rec2;
        $rec2Drifted->setRelation('lokasiKp', $driftedLokasi);
        $resCompany = $controller->evaluateDbConsistency('kp', $payload, [$rec1, $rec2Drifted]);
        $this->assertFalse($resCompany['matched']);
        $this->assertContains('nama perusahaan tujuan', $resCompany['mismatched_fields']);

        // Drift 2: satu data mahasiswa hilang (jumlah tidak cocok)
        $resCount = $controller->evaluateDbConsistency('kp', $payload, [$rec1]);
        $this->assertFalse($resCount['matched']);
        $this->assertContains('jumlah data mahasiswa', $resCount['mismatched_fields']);
        $this->assertContains('daftar NIM mahasiswa', $resCount['mismatched_fields']);

        // Drift 3: tanggal penerbitan diubah di database
        $rec1DateDrift = clone $rec1;
        $rec1DateDrift->tanggal_penerbitan_surat = '2026-12-25';
        $resDate = $controller->evaluateDbConsistency('kp', $payload, [$rec1DateDrift, $rec2]);
        $this->assertFalse($resDate['matched']);
        $this->assertContains('tanggal penerbitan surat', $resDate['mismatched_fields']);
    }

    public function test_db_consistency_checker_supports_mbkm_records(): void
    {
        $controller = new VerifikasiSuratController;
        $payload = $this->samplePayload('mbkm', [55], ['A11.2026.16750']);

        $lokasi = new LokasiKp(['nama_perusahaan' => 'PT Teknologi Nusantara']);
        $rec = new FormMBKM([
            'nomor_surat' => '045/FTC-UDINUS/KP/XII/2026',
            'nim' => 'A11.2026.16750',
            'nama' => 'Elfiantara',
            'tanggal_penerbitan_surat' => '2026-12-21',
        ]);
        $rec->setRelation('lokasiKp', $lokasi);

        $matched = $controller->evaluateDbConsistency('mbkm', $payload, [$rec]);
        $this->assertTrue($matched['matched']);
        $this->assertSame([], $matched['mismatched_fields']);
    }

    public function test_public_verification_routes_have_rate_limiting_middleware_and_no_auth_gate(): void
    {
        $getRoute = Route::getRoutes()->match(Request::create('/verifikasi-surat', 'GET'));
        $postRoute = Route::getRoutes()->match(Request::create('/verifikasi-surat', 'POST'));

        $this->assertContains('throttle:30,1', $getRoute->gatherMiddleware());
        $this->assertContains('throttle:15,1', $postRoute->gatherMiddleware());
        $this->assertNotContains('auth', $getRoute->gatherMiddleware());
        $this->assertNotContains('auth', $postRoute->gatherMiddleware());
    }

    public function test_it_rejects_non_canonical_base64url_padding_bit_malleability(): void
    {
        $service = new SuratCryptoService;

        // Pilih payload dengan panjang biner mod 3 !== 0 agar memiliki bit padding Base64URL.
        $payload = $this->samplePayload('kp', [101], ['A11.2026.16750']);
        $token = $service->encryptSuratPayload($payload, self::TEST_MASTER_KEY);
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
        $lastIdx = strpos($alphabet, $token[strlen($token) - 1]);
        $this->assertNotFalse($lastIdx);

        // Flip bit paling rendah (unused padding bit saat len % 3 !== 0).
        $malleatedChar = $alphabet[$lastIdx ^ 1];
        $malleatedToken = substr($token, 0, -1).$malleatedChar;

        $this->expectException(InvalidArgumentException::class);
        $service->decryptSuratToken($malleatedToken, self::TEST_MASTER_KEY);
    }

    public function test_valid_verification_page_exposes_safe_crypto_metadata_without_leaking_master_key(): void
    {
        $service = app(SuratCryptoService::class);
        $token = $service->encryptSuratPayload($this->samplePayload('kp', [999998]));

        $response = $this->get('/verifikasi-surat?token='.urlencode($token));
        $response->assertOk();
        $response->assertSee('AES-256-GCM', false);
        $response->assertSee('HKDF-SHA256', false);
        $response->assertSee('crypto_meta', false);

        $masterKey = (string) config('crypto.surat_master_key');
        if ($masterKey !== '') {
            $response->assertDontSee($masterKey, false);
        }
    }
}
