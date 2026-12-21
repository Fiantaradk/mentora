<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Surat Pengantar Cryptography Master Key
    |--------------------------------------------------------------------------
    |
    | Master secret key used by HKDF-SHA256 to derive per-token encryption keys
    | for AES-256-GCM KP/MBKM letter verification tokens. Falls back to APP_KEY
    | when SURAT_CRYPTO_KEY is not explicitly configured.
    |
    */
    'surat_master_key' => env('SURAT_CRYPTO_KEY', env('APP_KEY')),

    'cipher' => 'aes-256-gcm',

    'kdf_info' => 'mentora-surat-pengantar-v1',

    'aad' => 'mentora:surat-pengantar:v1',
];

