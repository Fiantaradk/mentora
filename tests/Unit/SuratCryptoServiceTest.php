<?php

namespace Tests\Unit;

use App\Http\Controllers\VerifikasiSuratController;
use App\Services\SuratCryptoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class SuratCryptoServiceTest extends TestCase
{
    private const TEST_MASTER_KEY = 'base64:MDEyMzQ1Njc4OWFiY2RlZjAxMjM0NTY3ODlhYmNkZWY=';

    public function test_it_encrypts_and_decrypts_kp_and_mbkm_payloads_with_aes_256_gcm(): void
    {
        $service = new SuratCryptoService;

        $kpPayload = $service->buildSuratPayload(
            jenis: 'kp',
            ids: [10, 11],
            noSurat: '123/FTC-UDINUS/KP/XII/2026',
            namaPerusahaan: 'PT Nusantara Digital',
            tglPenerbitan: '4 Desember 2026',
            tglMulai: '1 Februari 2027',
            tglSelesai: '31 Mei 2027',
            nimList: ['A11.2026.16750', 'A11.2026.16751'],
        );

        $token = $service->encryptSuratPayload($kpPayload, self::TEST_MASTER_KEY);
        $decrypted = $service->decryptSuratToken($token, self::TEST_MASTER_KEY);

        $this->assertSame('kp', $decrypted['payload']['t']);
        $this->assertSame([10, 11], $decrypted['payload']['ids']);
        $this->assertSame('123/FTC-UDINUS/KP/XII/2026', $decrypted['payload']['no']);
        $this->assertSame('PT Nusantara Digital', $decrypted['payload']['p']);
        $this->assertSame(['A11.2026.16750', 'A11.2026.16751'], $decrypted['payload']['n']);
        $this->assertSame('AES-256-GCM', $decrypted['meta']['algorithm']);
        $this->assertSame('HKDF-SHA256', $decrypted['meta']['kdf']);
        $this->assertSame(96, $decrypted['meta']['iv_bits']);
        $this->assertSame(128, $decrypted['meta']['tag_bits']);

        $mbkmPayload = $service->buildSuratPayload(
            jenis: 'mbkm',
            ids: [25],
            noSurat: '456/FTC-UDINUS/MBKM/XII/2026',
            namaPerusahaan: 'PT Inovasi Cerdas',
            tglPenerbitan: '4 Desember 2026',
            tglMulai: '1 Maret 2027',
            tglSelesai: '30 Juni 2027',
            nimList: ['A11.2026.16750'],
        );

        $mbkmToken = $service->encryptSuratPayload($mbkmPayload, self::TEST_MASTER_KEY);
        $mbkmDecrypted = $service->decryptSuratToken($mbkmToken, self::TEST_MASTER_KEY);

        $this->assertSame('mbkm', $mbkmDecrypted['payload']['t']);
        $this->assertSame('456/FTC-UDINUS/MBKM/XII/2026', $mbkmDecrypted['payload']['no']);
    }

    public function test_it_produces_distinct_tokens_for_identical_payloads_using_unique_salt_and_iv(): void
    {
        $service = new SuratCryptoService;
        $payload = $service->buildSuratPayload(
            jenis: 'kp',
            ids: [1],
            noSurat: '001/FTC/KP/2026',
            namaPerusahaan: 'PT Contoh',
            tglPenerbitan: '4 Desember 2026',
            tglMulai: '1 Januari 2027',
            tglSelesai: '30 April 2027',
            nimList: ['A11.2026.16750'],
        );

        $tokenA = $service->encryptSuratPayload($payload, self::TEST_MASTER_KEY);
        $tokenB = $service->encryptSuratPayload($payload, self::TEST_MASTER_KEY);

        $this->assertNotSame($tokenA, $tokenB);
    }

    public function test_it_rejects_tampered_token_when_single_character_is_modified(): void
    {
        $service = new SuratCryptoService;
        $payload = $service->buildSuratPayload(
            jenis: 'kp',
            ids: [7],
            noSurat: '007/FTC/KP/2026',
            namaPerusahaan: 'PT Aman Sentosa',
            tglPenerbitan: '4 Desember 2026',
            tglMulai: '1 Februari 2027',
            tglSelesai: '31 Mei 2027',
            nimList: ['A11.2026.16750'],
        );

        $token = $service->encryptSuratPayload($payload, self::TEST_MASTER_KEY);
        $lastChar = $token[strlen($token) - 1];
        $flippedChar = $lastChar === 'A' ? 'B' : 'A';
        $tamperedToken = substr($token, 0, -1).$flippedChar;

        $this->expectException(InvalidArgumentException::class);
        $service->decryptSuratToken($tamperedToken, self::TEST_MASTER_KEY);
    }

    public function test_it_rejects_decryption_with_wrong_master_key(): void
    {
        $service = new SuratCryptoService;
        $payload = $service->buildSuratPayload(
            jenis: 'mbkm',
            ids: [9],
            noSurat: '009/FTC/MBKM/2026',
            namaPerusahaan: 'PT Kunci Rahasia',
            tglPenerbitan: '4 Desember 2026',
            tglMulai: '1 Februari 2027',
            tglSelesai: '31 Juli 2027',
            nimList: ['A11.2026.16750'],
        );

        $token = $service->encryptSuratPayload($payload, self::TEST_MASTER_KEY);
        $wrongKey = 'base64:ZmVkY2JhOTg3NjU0MzIxMGZlZGNiYTk4NzY1NDMyMTA=';

        $this->expectException(InvalidArgumentException::class);
        $service->decryptSuratToken($token, $wrongKey);
    }

    public function test_it_generates_svg_qr_data_uri_without_exposing_plaintext_data(): void
    {
        $service = new SuratCryptoService;
        $payload = $service->buildSuratPayload(
            jenis: 'kp',
            ids: [15],
            noSurat: '015/FTC/KP/2026',
            namaPerusahaan: 'PT Rahasia Terjaga',
            tglPenerbitan: '4 Desember 2026',
            tglMulai: '1 Februari 2027',
            tglSelesai: '31 Mei 2027',
            nimList: ['A11.2026.16750'],
        );

        $token = $service->encryptSuratPayload($payload, self::TEST_MASTER_KEY);
        $url = 'https://mentora.test/verifikasi-surat?token='.$token;

        $this->assertStringNotContainsString('A11.2026.16750', $token);
        $this->assertStringNotContainsString('PT Rahasia Terjaga', $token);

        $dataUri = $service->generateQrDataUri($url, 160);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $dataUri);

        $decodedSvg = base64_decode(substr($dataUri, strlen('data:image/svg+xml;base64,')), true);
        $this->assertIsString($decodedSvg);
        $this->assertStringContainsString('<svg', $decodedSvg);
    }

    public function test_public_verification_routes_resolve_without_auth_middleware_and_handle_requests(): void
    {
        $getRoute = Route::getRoutes()->match(Request::create('/verifikasi-surat', 'GET'));
        $this->assertSame(VerifikasiSuratController::class.'@show', $getRoute->getActionName());
        $this->assertSame('verifikasi-surat.show', $getRoute->getName());
        $this->assertNotContains('auth', $getRoute->gatherMiddleware());

        $postRoute = Route::getRoutes()->match(Request::create('/verifikasi-surat', 'POST'));
        $this->assertSame(VerifikasiSuratController::class.'@verify', $postRoute->getActionName());
        $this->assertSame('verifikasi-surat.verify', $postRoute->getName());
        $this->assertNotContains('auth', $postRoute->gatherMiddleware());

        $idleResponse = $this->get('/verifikasi-surat');
        $idleResponse->assertOk();

        $service = app(SuratCryptoService::class);
        $payload = $service->buildSuratPayload(
            jenis: 'kp',
            ids: [999999],
            noSurat: '999/FTC/KP/2026',
            namaPerusahaan: 'PT Uji Publik',
            tglPenerbitan: '4 Desember 2026',
            tglMulai: '1 Februari 2027',
            tglSelesai: '31 Mei 2027',
            nimList: ['A11.2026.16750'],
        );
        $validToken = $service->encryptSuratPayload($payload);

        $validResponse = $this->get('/verifikasi-surat?token='.urlencode($validToken));
        $validResponse->assertOk();
        $validResponse->assertSee('999\\/FTC\\/KP\\/2026', false);

        $tamperedToken = substr($validToken, 0, -1).($validToken[strlen($validToken) - 1] === 'A' ? 'B' : 'A');
        $tamperedResponse = $this->get('/verifikasi-surat?token='.urlencode($tamperedToken));
        $tamperedResponse->assertOk();

        $postResponse = $this->post('/verifikasi-surat', [
            'token' => 'https://mentora.test/verifikasi-surat?token='.$validToken,
        ]);
        $postResponse->assertRedirect(route('verifikasi-surat.show', ['token' => $validToken]));
    }
}

