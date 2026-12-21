# Mentora — Modul Enkripsi & Verifikasi Surat Pengantar KP/MBKM

Aplikasi web **Mentora** (Fakultas Teknologi Cerdas, Universitas Dian Nuswantoro) berbasis **Laravel** dan **Vue.js (Inertia)** dengan fitur keamanan **Authenticated Encryption (`AES-256-GCM`)** dan **derivasi kunci (`HKDF-SHA256`)** untuk melindungi **token QR Code verifikasi keaslian surat pengantar Kerja Praktik (KP) dan MBKM**.

> **Proyek Capstone UAS Mata Kuliah Kriptografi — Semester 5**
> - **Tim:** Mentora
> - **Anggota:** Elfiantara Dwi Kurniawan (`A11.2026.16750`)
> - **Jalur Proyek:** Implementasi Kriptografi pada Aplikasi

---

## Fitur Kriptografi Utama

1. **Derivasi Kunci per Token (`HKDF-SHA256`)**
   Setiap kali surat dicetak/dibuat tokennya, `SuratCryptoService` membangkitkan `salt` acak 16 byte dan menurunkan kunci enkripsi 256-bit unik dari *master key* server (`SURAT_CRYPTO_KEY` atau fallback `APP_KEY`).
2. **Enkripsi Terautentikasi (`AES-256-GCM` / AEAD)**
   Payload JSON metadata surat dienkripsi menggunakan `IV/nonce` acak 96-bit, `AAD` (`mentora:surat-pengantar:v1`), dan menghasilkan `Authentication Tag` 128-bit untuk menjamin **kerahasiaan payload**, **keutuhan data**, dan **keaslian penerbit**.
3. **Format Token Biner Base64URL**
   `VERSION (1B) || SALT (16B) || IV (12B) || TAG (16B) || CIPHERTEXT`
4. **QR Code Verifikasi Publik Tanpa Gerbang Login**
   Perusahaan mitra cukup memindai QR Code (mis. Google Lens / kamera ponsel) untuk membuka `/verifikasi-surat?token=...`. Server memverifikasi tag `AES-256-GCM`, mendekripsi payload, dan mencocokkan konsistensi terhadap database (`jumlah_data`, `nomor_surat`, `nama_perusahaan`, `daftar_nim`, dan `tgl_penerbitan`).
5. **Perlindungan Tambahan**
   - *Rate limiting*: `throttle:30,1` (`GET /verifikasi-surat`) dan `throttle:15,1` (`POST /verifikasi-surat`).
   - Panel **Rincian Teknis Verifikasi Kriptografi** (terlipat secara bawaan) yang menampilkan algoritma, KDF, IV hex, preview tag/salt, ukuran ciphertext, waktu dekripsi, dan hasil pencocokan database — tanpa pernah membocorkan kunci master.

---

## Berkas Kriptografi Utama

- `config/crypto.php` — Konfigurasi *master key*, cipher, `kdf_info`, dan `aad`.
- `app/Services/SuratCryptoService.php` — Enkripsi, dekripsi, validasi format, HKDF-SHA256, dan generator QR SVG.
- `app/Services/PenerbitanSuratKpService.php` & `PenerbitanSuratMbkmService.php` — Integrasi pembuatan token dan QR pada cetak surat KP/MBKM.
- `app/Http/Controllers/VerifikasiSuratController.php` — Endpoint publik `/verifikasi-surat` dan evaluator konsistensi database.
- `resources/js/pages/admin/penerbitan_surat/cetak.vue` & `cetak_mbkm.vue` — Tampilan cetak surat KP/MBKM beserta QR Code.
- `resources/js/pages/verifikasi_surat/show.vue` — Antarmuka verifikasi publik & rincian teknis kriptografi.
- `tests/Unit/SuratCryptoServiceTest.php` — Pengujian unit enkripsi/dekripsi, IV/salt unik, tamper dasar, kunci salah, QR SVG, dan rute publik.
- `tests/Unit/VerifikasiSuratSecurityTest.php` — Pengujian keamanan lanjutan (tamper 1-bit semua segmen biner, mismatch AAD, input malformed, *DB drift*, *rate limiting*, dan non-leakage master key).

---

## Kebutuhan Perangkat & Dependensi

- **PHP** `^8.3` dengan ekstensi `openssl`, `mbstring`, `pdo_sqlite` / `pdo_mysql`, `json`
- **Composer** `2.x`
- **Node.js** `20+` & **npm**
- **Database:** MySQL / MariaDB (aplikasi) dan SQLite in-memory `:memory:` (pengujian PHPUnit)
- **Dependensi PHP penting:**
  - `laravel/framework` `^13.17`
  - `laravel/fortify` `^1.37.2`
  - `bacon/bacon-qr-code` *(terpasang secara transitif melalui `laravel/fortify`; disarankan dicantumkan langsung pada `composer.json` untuk pengembangan produksi)*
- **Dependensi Frontend:** Vue 3, Inertia.js v3, Tailwind CSS v4, `@lucide/vue`

---

## Instalasi dan Menjalankan Aplikasi

1. **Instal dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

2. **Siapkan berkas lingkungan (`.env`)**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Konfigurasi Kunci Kriptografi Surat (Opsional tetapi Disarankan)**
   Tambahkan kunci khusus pada `.env` (jangan pernah di-commit ke GitHub!):
   ```bash
   # Contoh membangkitkan kunci 256-bit acak baru:
   php -r "echo 'SURAT_CRYPTO_KEY=base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
   ```
   Apabila `SURAT_CRYPTO_KEY` belum diisi, sistem secara otomatis menggunakan fallback `APP_KEY`.

4. **Jalankan migrasi & build aset** *(jangan gunakan `migrate:fresh` pada database berisi data penting)*
   ```bash
   php artisan migrate
   npm run build
   ```

5. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```
   Akses halaman verifikasi publik di `http://127.0.0.1:8000/verifikasi-surat`.

---

## Menjalankan Pengujian Otomatis

Seluruh pengujian kriptografi menggunakan konfigurasi SQLite in-memory (`phpunit.xml`) sehingga aman dan tidak menyentuh database utama:

```bash
php artisan test tests/Unit/SuratCryptoServiceTest.php tests/Unit/VerifikasiSuratSecurityTest.php
```

Atau dengan format *testdox*:

```bash
php vendor/bin/phpunit --testdox tests/Unit/SuratCryptoServiceTest.php tests/Unit/VerifikasiSuratSecurityTest.php
```

---

## Prototipe Antarmuka Tugas 4

Prototipe HTML statis (tanpa backend) untuk halaman penerbitan surat, pratinjau surat ber-QR, dan simulasi verifikasi publik tersedia di:
- `public/tugas kripto/prototipe_tugas4/index.html`
- `public/tugas kripto/prototipe_tugas4/cetak.html`
- `public/tugas kripto/prototipe_tugas4/verifikasi.html`

---

## Keterbatasan yang Diketahui

1. **Perubahan Ruang Lingkup vs Proposal Awal (Tugas 3):** Enkripsi `AES-256-GCM` diterapkan pada **token QR verifikasi metadata surat**, bukan penyimpanan berkas PDF terenkripsi *at-rest*, karena surat dicetak langsung melalui *print view* Vue.
2. **Sifat Simetris (`AES-256-GCM`):** Tidak menyediakan verifikasi *offline* publik atau *non-repudiation* matematis penuh sebagaimana tanda tangan digital asimetris (`Ed25519`/`RSA`).
3. **Bearer Token Publik:** Karena `/verifikasi-surat` terbuka bagi perusahaan tanpa login/PIN, siapa pun yang memperoleh foto/salinan QR utuh dapat melihat informasi surat pada halaman verifikasi.
4. **Kepadatan QR Code Kelompok Besar:** Surat kelompok dengan puluhan mahasiswa menghasilkan URL token lebih panjang sehingga waktu render SVG QR meningkat dan matriks QR menjadi lebih padat.
5. **Dependensi Transitif QR:** `bacon/bacon-qr-code` saat ini tersedia secara transitif melalui `laravel/fortify`.

