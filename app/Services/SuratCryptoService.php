<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

class SuratCryptoService
{
    private const VERSION_BYTE = "\x01";

    private const SALT_LENGTH = 16;

    private const IV_LENGTH = 12;

    private const TAG_LENGTH = 16;

    /**
     * Build compact metadata payload for a KP or MBKM introduction letter.
     *
     * @param  array<int, int|string>  $ids
     * @param  array<int, string>  $nimList
     * @return array<string, mixed>
     */
    public function buildSuratPayload(
        string $jenis,
        array $ids,
        string $noSurat,
        string $namaPerusahaan,
        string $tglPenerbitan,
        string $tglMulai,
        string $tglSelesai,
        array $nimList
    ): array {
        return [
            't' => strtolower($jenis) === 'mbkm' ? 'mbkm' : 'kp',
            'ids' => array_values(array_map('intval', $ids)),
            'no' => $noSurat,
            'p' => $namaPerusahaan,
            'd' => $tglPenerbitan,
            'm' => $tglMulai,
            's' => $tglSelesai,
            'n' => array_values(array_map('strval', $nimList)),
            'iat' => now()->timestamp,
        ];
    }

    /**
     * Encrypt letter payload using HKDF-SHA256 key derivation and AES-256-GCM.
     *
     * Binary token layout: VERSION (1B) || SALT (16B) || IV (12B) || TAG (16B) || CIPHERTEXT
     *
     * @param  array<string, mixed>  $payload
     */
    public function encryptSuratPayload(array $payload, ?string $overrideMasterKey = null): string
    {
        try {
            $plaintext = json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            throw new RuntimeException('Gagal mengodekan payload surat menjadi JSON.', 0, $e);
        }

        $masterKey = $this->resolveMasterKey($overrideMasterKey);
        $salt = random_bytes(self::SALT_LENGTH);
        $iv = random_bytes(self::IV_LENGTH);
        $derivedKey = $this->deriveKey($masterKey, $salt);
        $aad = (string) config('crypto.aad', 'mentora:surat-pengantar:v1');

        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $derivedKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $aad,
            self::TAG_LENGTH
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('Proses enkripsi AES-256-GCM gagal dijalankan.');
        }

        $binary = self::VERSION_BYTE.$salt.$iv.$tag.$ciphertext;

        return $this->base64UrlEncode($binary);
    }

    /**
     * Decrypt and verify an AES-256-GCM letter verification token.
     *
     * @return array{payload: array<string, mixed>, meta: array<string, mixed>}
     */
    public function decryptSuratToken(string $token, ?string $overrideMasterKey = null): array
    {
        $startNs = hrtime(true);
        $cleanToken = trim($token);

        if ($cleanToken === '' || preg_match('/^[A-Za-z0-9\-_]+$/', $cleanToken) !== 1) {
            throw new InvalidArgumentException('Format token tidak valid.');
        }

        $binary = $this->base64UrlDecode($cleanToken);

        // Enforce canonical Base64URL representation so unused trailing padding bits cannot be altered.
        if (! hash_equals($this->base64UrlEncode($binary), $cleanToken)) {
            throw new InvalidArgumentException('Representasi Base64URL token tidak kanonis atau telah dimodifikasi.');
        }

        $minLength = 1 + self::SALT_LENGTH + self::IV_LENGTH + self::TAG_LENGTH + 1;

        if (strlen($binary) < $minLength) {
            throw new InvalidArgumentException('Panjang token tidak memenuhi struktur minimal AES-256-GCM.');
        }

        if ($binary[0] !== self::VERSION_BYTE) {
            throw new InvalidArgumentException('Versi token kriptografi tidak dikenali.');
        }

        $saltOffset = 1;
        $ivOffset = $saltOffset + self::SALT_LENGTH;
        $tagOffset = $ivOffset + self::IV_LENGTH;
        $cipherOffset = $tagOffset + self::TAG_LENGTH;

        $salt = substr($binary, $saltOffset, self::SALT_LENGTH);
        $iv = substr($binary, $ivOffset, self::IV_LENGTH);
        $tag = substr($binary, $tagOffset, self::TAG_LENGTH);
        $ciphertext = substr($binary, $cipherOffset);

        $masterKey = $this->resolveMasterKey($overrideMasterKey);
        $derivedKey = $this->deriveKey($masterKey, $salt);
        $aad = (string) config('crypto.aad', 'mentora:surat-pengantar:v1');

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $derivedKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $aad
        );

        if ($plaintext === false) {
            throw new InvalidArgumentException(
                'Verifikasi authentication tag AES-256-GCM gagal. Token tidak valid atau telah dimodifikasi.'
            );
        }

        try {
            $data = json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('Payload hasil dekripsi bukan JSON yang valid.', 0, $e);
        }

        if (! is_array($data) || ! isset($data['t'], $data['no'])) {
            throw new InvalidArgumentException('Struktur metadata surat hasil dekripsi tidak lengkap.');
        }

        $decryptMs = round((hrtime(true) - $startNs) / 1_000_000, 3);

        return [
            'payload' => $data,
            'meta' => [
                'version' => 1,
                'algorithm' => 'AES-256-GCM',
                'kdf' => 'HKDF-SHA256',
                'iv_bits' => self::IV_LENGTH * 8,
                'tag_bits' => self::TAG_LENGTH * 8,
                'salt_hex_preview' => substr(bin2hex($salt), 0, 12).'...',
                'iv_hex' => bin2hex($iv),
                'tag_hex_preview' => substr(bin2hex($tag), 0, 16).'...',
                'ciphertext_bytes' => strlen($ciphertext),
                'decrypt_ms' => $decryptMs,
            ],
        ];
    }

    /**
     * Render a crisp SVG QR Code string for the given verification URL.
     */
    public function generateQrSvg(string $content, int $size = 160): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($content);
    }

    /**
     * Render QR Code as a base64 SVG data URI safe for <img> binding.
     */
    public function generateQrDataUri(string $content, int $size = 160): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->generateQrSvg($content, $size));
    }

    private function resolveMasterKey(?string $overrideMasterKey = null): string
    {
        $rawKey = $overrideMasterKey
            ?? (string) config('crypto.surat_master_key')
            ?: (string) config('app.key');

        if ($rawKey === '') {
            throw new RuntimeException('Kunci master kriptografi (SURAT_CRYPTO_KEY / APP_KEY) belum dikonfigurasi.');
        }

        if (str_starts_with($rawKey, 'base64:')) {
            $decoded = base64_decode(substr($rawKey, 7), true);
            if ($decoded === false || $decoded === '') {
                throw new RuntimeException('Format base64 pada kunci master kriptografi tidak valid.');
            }

            return $decoded;
        }

        return $rawKey;
    }

    private function deriveKey(string $masterKey, string $salt): string
    {
        $info = (string) config('crypto.kdf_info', 'mentora-surat-pengantar-v1');

        return hash_hkdf('sha256', $masterKey, 32, $info, $salt);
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

        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
        if ($decoded === false) {
            throw new InvalidArgumentException('Token Base64URL tidak dapat didekode.');
        }

        return $decoded;
    }
}

