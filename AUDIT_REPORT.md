# Implementation Plan - MBKM Dual Assessment Architecture (Approved)

Merevisi konsep penilaian Ujian MBKM menjadi **2 jenis penilaian yang terpisah**:
1. **Penilaian Utama Ujian MBKM**: Seluruh dosen penguji menilai menggunakan rubrik komponen/subkomponen bawaan **MK MBKM itu sendiri** (skala 1-4). Nilai dari para dosen penguji **dirata-ratakan** untuk menentukan Nilai Ujian MBKM dan status kelulusan (`LAYAK` / `TIDAK LAYAK`).
2. **Nilai Konversi Mata Kuliah MBKM**: Diinput per mata kuliah konversi (skala 1-100) **khusus oleh Ketua Penguji** (untuk keamanan agar tidak bentrok antar penguji). Nilainya **TIDAK DIRATA-RATA** antar penguji, melainkan langsung menjadi nilai konversi resmi. Pada Berita Acara & Rekap, Nilai Angka (1-100) otomatis dikonversi menjadi **Nilai Huruf** (A, B+, B, dst.).

---

## User Approved Decisions

1. **Hak Akses Input Nilai Konversi**: Dibatasi khusus untuk **Ketua Penguji** (atau ditampilkan read-only jika pengguna adalah penguji anggota) untuk menghindari risiko penimpaan nilai antar dosen.
2. **Skala & Konversi Nilai Huruf**: Dosen menginput **Nilai Angka (1-100)**. Pada Berita Acara & Rekap Nilai, sistem secara otomatis mengonversi Nilai Angka menjadi **Nilai Huruf** (misal: `>=85` = A, `>=80` = A-, `>=75` = B+, dst).
3. **Independensi Rubrik**: Penilaian rubrik ujian MBKM menggunakan `KomponenPenilaian` asli milik MK MBKM itu sendiri (skala 1-4, dirata-ratakan).

---

## Proposed Changes

### Database Layer

#### [NEW] [2026_09_16_160000_create_nilai_konversi_mbkms_table.php](file:///d:/laragon2/www/kptav2/database/migrations/2026_09_16_160000_create_nilai_konversi_mbkms_table.php)
- Membuat tabel `nilai_konversi_mbkms`:
  - `id` (Primary Key)
  - `jadwal_ujian_id` (FK to `jadwal_ujians`)
  - `mahasiswa_user_id` (FK to `users`)
  - `matakuliah_id` (FK to `matakuliah`)
  - `dosen_id` (FK to `users`, pencatat nilai)
  - `nilai_angka` (decimal 5,2, misal `85.00`)
  - `catatan` (text, nullable)
  - Unique constraint: `['jadwal_ujian_id', 'mahasiswa_user_id', 'matakuliah_id']`

#### [NEW] [NilaiKonversiMbkm.php](file:///d:/laragon2/www/kptav2/app/Models/NilaiKonversiMbkm.php)
- Model Eloquent `NilaiKonversiMbkm` dengan relasi `jadwalUjian`, `mahasiswa`, `matakuliah`, `dosen`.

---

### Backend Controller Layer

#### [MODIFY] [UjianDosenController.php](file:///d:/laragon2/www/kptav2/app/Http/Controllers/Dosen/UjianDosenController.php)
- Restorasi `getKomponenPenilaianForJadwal()` untuk mengambil komponen bawaan MK MBKM asli (bukan MK konversi).
- `show()`: Pass `komponen_penilaian` asli MK MBKM, list `konversi_matakuliah_list`, dan data `nilai_konversi_mbkm` yang ada.
- `storeNilaiKonversi()` / `storePenilaian()`:
  - Menyimpan penilaian rubrik ujian MBKM asli (skala 1-4, dirata-ratakan).
  - Menyimpan nilai konversi per MK jika user adalah Ketua Penguji (`is_ketua`), validasi skala 1-100.
- `cetakBeritaAcara()`:
  - Sertakan data Nilai Konversi MBKM beserta fungsi konversi otomatis Nilai Angka -> Nilai Huruf untuk dicetak pada Berita Acara & Transkrip Konversi MBKM.

#### [MODIFY] [RekapNilaiKoordinatorController.php](file:///d:/laragon2/www/kptav2/app/Http/Controllers/Koordinator/RekapNilaiKoordinatorController.php)
- Menggunakan komponen asli MK MBKM untuk rata-rata nilai ujian.
- Sertakan data Nilai Konversi MBKM pada `cetak()`.

---

### Frontend Vue Layer

#### [MODIFY] [show.vue](file:///d:/laragon2/www/kptav2/resources/js/pages/dosen/ujian/show.vue)
- Rubrik Ujian MBKM: Menampilkan komponen asli MK MBKM (skala 1-4).
- Section Khusus "Input Nilai Konversi MBKM" (jika kelompok MBKM):
  - Jika `is_ketua` = true: Menampilkan input number (1-100) per mata kuliah konversi & per mahasiswa.
  - Jika `is_ketua` = false: Menampilkan nilai konversi secara read-only (atau pesan bahwa nilai konversi diinput oleh Ketua Penguji).

#### [MODIFY] [cetak_berita_acara.vue](file:///d:/laragon2/www/kptav2/resources/js/pages/dosen/ujian/cetak_berita_acara.vue) & [cetak.vue](file:///d:/laragon2/www/kptav2/resources/js/pages/koordinator/rekap_nilai/cetak.vue)
- Menampilkan Lampiran Transkrip Nilai Konversi MBKM di Berita Acara yang memuat Mata Kuliah Konversi, SKS, Nilai Angka (1-100), dan Nilai Huruf hasil konversi otomatis.

---

## Verification Plan

### Automated Commands
1. Run database migration:
   `php artisan migrate`
2. Run frontend build:
   `npx vite build`

### Manual Verification
1. Login sebagai Dosen (Ketua Penguji) -> Form Penilaian Ujian MBKM:
   - Isi skor rubrik Ujian MBKM (1-4).
   - Isi skor konversi per MK (1-100).
2. Login sebagai Dosen Penguji Anggota:
   - Pastikan rubrik ujian MBKM dapat diisi (1-4).
   - Pastikan section Nilai Konversi MBKM bersifat read-only / terproteksi untuk Ketua Penguji.
3. Cetak Berita Acara:
   - Pastikan Berita Acara memuat Rata-rata Ujian MBKM & Lampiran Transkrip Nilai Konversi MBKM dengan Nilai Angka & Nilai Huruf yang tepat.
