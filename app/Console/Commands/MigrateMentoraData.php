<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class MigrateMentoraData extends Command
{
    protected $signature = 'migrate:mentora-data {--source=sisfoftu_kpta : Source database name}';
    protected $description = 'Migrate data from mentora.sql database into new mentora2.0 schema';

    public function handle()
    {
        $sourceDbName = $this->option('source');
        $this->info("Starting migration from '{$sourceDbName}' to default database...");

        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $username = config('database.connections.mysql.username', 'root');
        $password = config('database.connections.mysql.password', '');

        try {
            $sourcePdo = new PDO("mysql:host={$host};port={$port};dbname={$sourceDbName};charset=utf8mb4", $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (\Exception $e) {
            $this->error("Failed to connect to source database '{$sourceDbName}': " . $e->getMessage());
            return 1;
        }

        $targetPdo = DB::connection()->getPdo();
        $targetPdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

        $tablesToTruncate = [
            'academic_info', 'anggota_kelompok', 'berkas_ujian', 'digital_sign',
            'dokumen_ujians', 'form_kp', 'kp_approval', 'kp_a2', 'jadwal_ujian',
            'penguji_ujian', 'peserta_ujian', 'penilaian_ujian', 'judul_proyek',
            'kelas', 'kelompok', 'komponen_bimbingan', 'komponen_penilaian',
            'sub_komponen_penilaian', 'logbook', 'logbook_review', 'lokasi_kp',
            'mahasiswa', 'matakuliah', 'periode_akademik', 'peserta_kelas',
            'registrasi_mk', 'roles', 'user_role', 'seminar', 'users'
        ];

        $this->info("Truncating target tables...");
        foreach ($tablesToTruncate as $table) {
            $targetPdo->exec("TRUNCATE TABLE `{$table}`;");
        }

        $targetPdo->beginTransaction();

        // 1. Roles
        $this->info("Migrating roles...");
        $stmt = $sourcePdo->query("SELECT * FROM roles");
        $roles = $stmt->fetchAll();
        $insertRole = $targetPdo->prepare("INSERT INTO roles (id, name, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        foreach ($roles as $r) {
            $insertRole->execute([$r['id'], $r['nama_role']]);
        }

        // 2. Users & Digital Sign
        $this->info("Migrating users & digital sign...");
        $stmt = $sourcePdo->query("SELECT * FROM users");
        $users = $stmt->fetchAll();

        $userMap = []; // npp_nim => new_user_id
        $insertUser = $targetPdo->prepare("INSERT INTO users (npp_nim, phone, name, email, password, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
        $insertSign = $targetPdo->prepare("INSERT INTO digital_sign (user_id, signature) VALUES (?, ?)");

        foreach ($users as $u) {
            $email = trim($u['email'] ?? '');
            if ($email === '') {
                $email = null;
            }
            $phone = $u['no_telp'] ?? null;
            $password = $u['password_hash'] ?? '';
            
            $insertUser->execute([
                $u['npp_nim'],
                $phone,
                $u['nama_lengkap'],
                $email,
                $password
            ]);

            $newUserId = (int)$targetPdo->lastInsertId();
            $userMap[$u['npp_nim']] = $newUserId;

            if (!empty($u['ttd_digital'])) {
                $insertSign->execute([$newUserId, $u['ttd_digital']]);
            }
        }
        $this->info("Migrated " . count($userMap) . " users.");

        // 3. User Roles
        $this->info("Migrating user_role...");
        $stmt = $sourcePdo->query("SELECT * FROM user_roles");
        $userRoles = $stmt->fetchAll();
        $insertUserRole = $targetPdo->prepare("INSERT INTO user_role (user_id, role_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        foreach ($userRoles as $ur) {
            $uId = $userMap[$ur['user_id']] ?? null;
            if ($uId) {
                $insertUserRole->execute([$uId, $ur['role_id']]);
            }
        }

        // 4. Mahasiswa & Academic Info
        $this->info("Migrating mahasiswa & academic_info...");
        $stmt = $sourcePdo->query("SELECT * FROM mahasiswa");
        $mahasiswaList = $stmt->fetchAll();

        $mahasiswaMap = []; // npp_nim => new_mahasiswa_id
        $insertMhs = $targetPdo->prepare("INSERT INTO mahasiswa (user_id, pembimbing_id, tempat_lahir, tanggal_lahir, profile) VALUES (?, ?, ?, ?, ?)");
        $insertAcad = $targetPdo->prepare("INSERT INTO academic_info (mahasiswa_id, semester, sks, ipk, lulus_statistika, ambil_metopel, ambil_ppt_2) VALUES (?, ?, ?, ?, ?, ?, ?)");

        foreach ($mahasiswaList as $m) {
            $uId = $userMap[$m['npp_nim']] ?? null;
            if (!$uId) continue;

            $pembimbingId = isset($m['dosen_pembimbing_ta_id']) ? ($userMap[$m['dosen_pembimbing_ta_id']] ?? null) : null;
            $tglLahir = (!empty($m['tanggal_lahir']) && $m['tanggal_lahir'] !== '0000-00-00') ? $m['tanggal_lahir'] : null;

            $insertMhs->execute([
                $uId,
                $pembimbingId,
                $m['tempat_lahir'] ?? null,
                $tglLahir,
                $m['foto_profile'] ?? null
            ]);

            $newMhsId = (int)$targetPdo->lastInsertId();
            $mahasiswaMap[$m['npp_nim']] = $newMhsId;

            $insertAcad->execute([
                $newMhsId,
                $m['semester'] ?? null,
                $m['total_sks'] ?? null,
                $m['ipk'] ?? null,
                (int)($m['status_lulus_statistik'] ?? 0),
                (int)($m['status_ambil_metopel'] ?? 0),
                (int)($m['status_ambil_ppt_2'] ?? 0)
            ]);
        }

        // 5. Matakuliah
        $this->info("Migrating matakuliah...");
        $stmt = $sourcePdo->query("SELECT * FROM mata_kuliah");
        $mkList = $stmt->fetchAll();
        $insertMk = $targetPdo->prepare("INSERT INTO matakuliah (id, kode, nama, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        foreach ($mkList as $mk) {
            $insertMk->execute([$mk['id'], $mk['kode_matkul'], $mk['nama_matkul']]);
        }

        // 6. Periode Akademik
        $this->info("Migrating periode_akademik...");
        $stmt = $sourcePdo->query("SELECT * FROM periode_akademik");
        $periodeList = $stmt->fetchAll();
        $insertPeriode = $targetPdo->prepare("INSERT INTO periode_akademik (id, tahun_ajaran, semester, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
        foreach ($periodeList as $p) {
            $insertPeriode->execute([$p['id'], $p['tahun_ajaran'], $p['semester'], (int)($p['is_active'] ?? 0)]);
        }

        // 7. Lokasi KP
        $this->info("Migrating lokasi_kp...");
        $stmt = $sourcePdo->query("SELECT * FROM lokasi_kp");
        $lokasiList = $stmt->fetchAll();
        $insertLokasi = $targetPdo->prepare("INSERT INTO lokasi_kp (id, nama_perusahaan, alamat, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        foreach ($lokasiList as $l) {
            $insertLokasi->execute([$l['id'], $l['nama_perusahaan'], $l['alamat']]);
        }

        // 8. Komponen Bimbingan
        $this->info("Migrating komponen_bimbingan...");
        $stmt = $sourcePdo->query("SELECT * FROM komponen_bimbingan");
        $kbList = $stmt->fetchAll();
        $insertKb = $targetPdo->prepare("INSERT INTO komponen_bimbingan (id, matakuliah_id, komponen, urutan, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
        foreach ($kbList as $kb) {
            $insertKb->execute([
                $kb['id'],
                $kb['matakuliah_id'],
                $kb['nama_komponen'] ?? $kb['komponen'] ?? '',
                $kb['urutan'] ?? null
            ]);
        }

        // 9. Komponen Penilaian & Sub Komponen
        $this->info("Migrating komponen_penilaian & sub_komponen_penilaian...");
        $stmt = $sourcePdo->query("SELECT * FROM komponen_penilaian");
        $kpList = $stmt->fetchAll();
        $insertKp = $targetPdo->prepare("INSERT INTO komponen_penilaian (id, matakuliah_id, komponen, kategori_penilai, bobot, urutan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
        foreach ($kpList as $kp) {
            $insertKp->execute([
                $kp['id'],
                $kp['matakuliah_id'],
                $kp['nama_grup_komponen'] ?? $kp['komponen'] ?? '',
                $kp['kategori_penilai'],
                (int)($kp['bobot'] ?? 0),
                $kp['urutan'] ?? null
            ]);
        }

        $stmt = $sourcePdo->query("SELECT * FROM sub_komponen_penilaian");
        $subKpList = $stmt->fetchAll();
        $insertSubKp = $targetPdo->prepare("INSERT INTO sub_komponen_penilaian (id, komponen_penilaian_id, sub_komponen, bobot, urutan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
        $subKpParentMap = []; // sub_id => parent_komponen_id
        foreach ($subKpList as $skp) {
            $parentCompId = $skp['komponen_id'] ?? $skp['komponen_penilaian_id'];
            $insertSubKp->execute([
                $skp['id'],
                $parentCompId,
                $skp['nama_sub_komponen'] ?? $skp['sub_komponen'] ?? '',
                (int)($skp['bobot'] ?? 0),
                $skp['urutan'] ?? null
            ]);
            $subKpParentMap[$skp['id']] = $parentCompId;
        }

        // 10. Kelas
        $this->info("Migrating kelas...");
        $stmt = $sourcePdo->query("SELECT * FROM kelas");
        $kelasList = $stmt->fetchAll();
        $insertKelas = $targetPdo->prepare("INSERT INTO kelas (id, matakuliah_id, periode_id, koordinator_id, dosen_id, tipe_kelas, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
        foreach ($kelasList as $k) {
            $dosenId = $userMap[$k['user_id_dosen']] ?? null;
            $koorId = !empty($k['user_id_koordinator']) ? ($userMap[$k['user_id_koordinator']] ?? $dosenId) : $dosenId;
            if (!$dosenId) continue;
            if (!$koorId) $koorId = $dosenId;

            $insertKelas->execute([
                $k['id'],
                $k['matakuliah_id'],
                $k['periode_id'],
                $koorId,
                $dosenId,
                $k['tipe_kelas'] ?? 'Grup'
            ]);
        }

        // 11. Peserta Kelas
        $this->info("Migrating peserta_kelas...");
        $stmt = $sourcePdo->query("SELECT * FROM peserta_kelas");
        $pkList = $stmt->fetchAll();
        $pesertaKelasMap = []; // old_pk_id => user_id
        $insertPk = $targetPdo->prepare("INSERT INTO peserta_kelas (id, kelas_id, mahasiswa_id, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        foreach ($pkList as $pk) {
            $mhsUserId = $userMap[$pk['user_id_mahasiswa']] ?? null;
            if (!$mhsUserId) continue;
            $insertPk->execute([$pk['id'], $pk['kelas_id'], $mhsUserId]);
            $pesertaKelasMap[$pk['id']] = $mhsUserId;
        }

        // 12. Kelompok & Judul Proyek
        $this->info("Migrating kelompok & judul_proyek...");
        $stmt = $sourcePdo->query("SELECT * FROM kelompok");
        $kelompokList = $stmt->fetchAll();
        $insertKelompok = $targetPdo->prepare("INSERT INTO kelompok (id, kelas_id, nama_kelompok, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        foreach ($kelompokList as $kel) {
            $insertKelompok->execute([$kel['id'], $kel['kelas_id'], $kel['nama_kelompok']]);
        }

        $stmt = $sourcePdo->query("SELECT * FROM proyek");
        $proyekList = $stmt->fetchAll();
        $insertProyek = $targetPdo->prepare("INSERT INTO judul_proyek (id, kelompok_id, judul_proyek, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        foreach ($proyekList as $pro) {
            $insertProyek->execute([$pro['id'], $pro['kelompok_id'], $pro['judul_proyek']]);
        }

        // 13. Anggota Kelompok
        $this->info("Migrating anggota_kelompok...");
        $stmt = $sourcePdo->query("SELECT * FROM anggota_kelompok");
        $akList = $stmt->fetchAll();
        $insertAk = $targetPdo->prepare("INSERT INTO anggota_kelompok (id, kelompok_id, mahasiswa_id, jadwal_id, ikut_ujian, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
        foreach ($akList as $ak) {
            $mhsUserId = $pesertaKelasMap[$ak['peserta_kelas_id']] ?? null;
            if (!$mhsUserId) continue;
            $insertAk->execute([
                $ak['id'],
                $ak['kelompok_id'],
                $mhsUserId,
                $ak['jadwal_ujian_id'] ?? null,
                1
            ]);
        }

        // 14. Registrasi MK
        $this->info("Migrating registrasi_mk...");
        $stmt = $sourcePdo->query("SELECT * FROM registrasi_matakuliah");
        $regList = $stmt->fetchAll();
        $insertReg = $targetPdo->prepare("INSERT INTO registrasi_mk (id, user_id, matakuliah_id, periode_id, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
        foreach ($regList as $reg) {
            $uId = $userMap[$reg['user_id_mahasiswa']] ?? null;
            if (!$uId) continue;
            $insertReg->execute([$reg['id'], $uId, $reg['matakuliah_id'], $reg['periode_id']]);
        }

        // 15. Logbook & Logbook Review
        $this->info("Migrating logbook & logbook_review...");
        // Logbook entry map: entry_id => new_logbook_id array
        $logbookEntryMap = [];

        $stmt = $sourcePdo->query("
            SELECT le.*, la.user_id_mahasiswa 
            FROM logbook_entry le 
            LEFT JOIN logbook_anggota la ON la.logbook_entry_id = le.id
        ");
        $logbookEntries = $stmt->fetchAll();

        $insertLogbook = $targetPdo->prepare("INSERT INTO logbook (kelompok_id, bimbingan_id, deskripsi, link_drive, mahasiswa_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        
        foreach ($logbookEntries as $le) {
            $mhsUserId = isset($le['user_id_mahasiswa']) ? ($userMap[$le['user_id_mahasiswa']] ?? null) : null;
            if (!$mhsUserId) continue;

            $insertLogbook->execute([
                $le['kelompok_id'],
                $le['komponen_bimbingan_id'],
                $le['deskripsi_progress'],
                $le['link_drive'] ?? '',
                $mhsUserId,
                $le['tgl_submit'] ?? date('Y-m-d H:i:s')
            ]);

            $newLogbookId = (int)$targetPdo->lastInsertId();
            $logbookEntryMap[$le['id']][] = $newLogbookId;
        }

        $stmt = $sourcePdo->query("SELECT * FROM logbook_review");
        $logbookReviews = $stmt->fetchAll();
        $insertLr = $targetPdo->prepare("INSERT INTO logbook_review (logbook_id, dosen_id, catatan, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW())");

        foreach ($logbookReviews as $lr) {
            $dosenId = $userMap[$lr['user_id_dosen']] ?? null;
            if (!$dosenId) continue;

            $mappedLogbookIds = $logbookEntryMap[$lr['logbook_entry_id']] ?? [];
            foreach ($mappedLogbookIds as $lId) {
                $statusStr = strtolower($lr['status_verifikasi'] ?? 'pending');
                if (!in_array($statusStr, ['pending', 'diterima', 'revisi'])) {
                    $statusStr = 'pending';
                }
                $insertLr->execute([
                    $lId,
                    $dosenId,
                    $lr['catatan_dosen'] ?? null,
                    $statusStr,
                    $lr['tgl_review'] ?? date('Y-m-d H:i:s')
                ]);
            }
        }

        // 16. Jadwal Ujian, Penguji Ujian, Peserta Ujian
        $this->info("Migrating jadwal_ujian, penguji_ujian, peserta_ujian...");
        // Get old penguji_ujian for chairman lookup
        $stmt = $sourcePdo->query("SELECT * FROM penguji_ujian");
        $allPenguji = $stmt->fetchAll();

        $ketuaMap = []; // jadwal_id => chairman_dosen_id
        foreach ($allPenguji as $p) {
            if (in_array(strtolower($p['role_penguji']), ['ketua', 'penguji 1'])) {
                if (!isset($ketuaMap[$p['jadwal_ujian_id']])) {
                    $ketuaMap[$p['jadwal_ujian_id']] = $userMap[$p['user_id_penguji']] ?? null;
                }
            }
        }

        $stmt = $sourcePdo->query("SELECT * FROM jadwal_ujian");
        $jadwalList = $stmt->fetchAll();
        $insertJadwal = $targetPdo->prepare("
            INSERT INTO jadwal_ujian (id, kelompok_id, koordinator_id, ketua_penguji_id, tanggal_ujian, jam_mulai, jam_selesai, ruang, status, tipe_ujian, status_final, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', NOW(), NOW())
        ");

        foreach ($jadwalList as $j) {
            $koorId = $userMap[$j['plot_oleh_koordinator_id']] ?? null;
            if (!$koorId) {
                // fallback to any koordinator or admin user
                $koorId = reset($userMap);
            }
            $ketuaId = $ketuaMap[$j['id']] ?? null;

            $statusAkses = (int)($j['status_akses'] ?? 0);
            $statusStr = $statusAkses === 1 ? 'aktif' : ($statusAkses === 2 ? 'non_aktif' : 'auto');
            $tipeStr = ((int)($j['is_utama'] ?? 1) === 1) ? 'utama' : 'susulan';

            $insertJadwal->execute([
                $j['id'],
                $j['kelompok_id'],
                $koorId,
                $ketuaId,
                $j['tgl_ujian'],
                $j['jam_mulai'],
                $j['jam_selesai'],
                $j['ruang'] ?? '-',
                $statusStr,
                $tipeStr
            ]);
        }

        $insertPenguji = $targetPdo->prepare("INSERT INTO penguji_ujian (jadwal_ujian_id, dosen_id, peran, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        foreach ($allPenguji as $p) {
            $dosenId = $userMap[$p['user_id_penguji']] ?? null;
            if ($dosenId) {
                $insertPenguji->execute([
                    $p['jadwal_ujian_id'],
                    $dosenId,
                    $p['role_penguji']
                ]);
            }
        }

        // Populate peserta_ujian based on anggota_kelompok for each jadwal_ujian
        $insertPesertaUjian = $targetPdo->prepare("INSERT INTO peserta_ujian (jadwal_ujian_id, mahasiswa_user_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        $stmt = $targetPdo->query("SELECT DISTINCT jadwal_id, mahasiswa_id FROM anggota_kelompok WHERE jadwal_id IS NOT NULL");
        $akJadwalList = $stmt->fetchAll();
        foreach ($akJadwalList as $akj) {
            $insertPesertaUjian->execute([$akj['jadwal_id'], $akj['mahasiswa_id']]);
        }

        // 17. Nilai Ujian -> Penilaian Ujian
        $this->info("Migrating nilai_ujian to penilaian_ujian...");
        $stmt = $sourcePdo->query("SELECT * FROM nilai_ujian");
        $nilaiList = $stmt->fetchAll();
        $insertPenilaian = $targetPdo->prepare("
            INSERT INTO penilaian_ujian (jadwal_ujian_id, dosen_id, mahasiswa_user_id, komponen_penilaian_id, sub_komponen_penilaian_id, nilai, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        foreach ($nilaiList as $n) {
            $dosenId = $userMap[$n['user_id_penguji']] ?? null;
            $mhsUserId = $userMap[$n['user_id_mahasiswa']] ?? null;
            $subId = $n['sub_komponen_id'];
            $komponenId = $subKpParentMap[$subId] ?? null;

            if ($dosenId && $mhsUserId && $komponenId) {
                $insertPenilaian->execute([
                    $n['jadwal_ujian_id'],
                    $dosenId,
                    $mhsUserId,
                    $komponenId,
                    $subId,
                    $n['skor']
                ]);
            }
        }

        // 18. Form KP, Approval, KP A2
        $this->info("Migrating form_kp, kp_approval, kp_a2...");
        $stmt = $sourcePdo->query("SELECT * FROM form_kp");
        $formKpList = $stmt->fetchAll();

        $insertFormKp = $targetPdo->prepare("
            INSERT INTO form_kp (
                id, mahasiswa_id, matakuliah_id, periode_id, sks_snapshot, ipk, lokasi_kp_id,
                rencana_topik, rencana_tgl_mulai, rencana_tgl_selesai, dosen_wali_id, pembimbing_id,
                koordinator_id, admin_id, nomor_surat, status_diterima_perusahaan, tanggal_lapor,
                tanggal_mulai_aktual, tanggal_selesai_aktual, bukti_balasan_perusahaan,
                tanggal_penerbitan_surat, notified_at, status, kelompok_id, contact_person, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        foreach ($formKpList as $fkp) {
            $mhsUserId = $userMap[$fkp['mhs_id']] ?? null;
            $dosenWaliId = $userMap[$fkp['dosen_wali_id']] ?? null;
            $pembimbingId = !empty($fkp['dosen_pembimbing_id']) ? ($userMap[$fkp['dosen_pembimbing_id']] ?? null) : null;
            $koorId = !empty($fkp['koordinator_kp_id']) ? ($userMap[$fkp['koordinator_kp_id']] ?? null) : null;
            $adminId = !empty($fkp['sekertariat_id']) ? ($userMap[$fkp['sekertariat_id']] ?? null) : null;

            if (!$mhsUserId || !$dosenWaliId) continue;
            if (!$koorId) $koorId = $dosenWaliId;

            // Map status penerimaan
            $statusPerusahaanRaw = strtoupper($fkp['status_penerimaan_perusahaan'] ?? '');
            $statusPerusahaan = ($statusPerusahaanRaw === 'DITERIMA') ? 'DITERIMA' : (($statusPerusahaanRaw === 'DITOLAK') ? 'DITOLAK' : 'MENUNGGU');

            // Map status pengajuan
            $statusRaw = $fkp['status_pengajuan'] ?? '';
            $statusEnum = match($statusRaw) {
                'Menunggu Dosen Wali' => 'MENUNGGU_DOSEN_WALI',
                'Menunggu Koordinator' => 'MENUNGGU_KOORDINATOR',
                'Menunggu Dosen Pembimbing' => 'MENUNGGU_DOSEN_PEMBIMBING',
                'Menunggu Sekertariat' => 'MENUNGGU_SEKERTARIAT',
                'Menunggu Balasan Perusahaan' => 'MENUNGGU_BALASAN_PERUSAHAAN',
                'Selesai' => 'SELESAI',
                'Ditolak' => 'DITOLAK',
                default => 'MENUNGGU_DOSEN_WALI'
            };

            $tglPenerbitan = (!empty($fkp['tgl_penerbitan_surat']) && $fkp['tgl_penerbitan_surat'] !== '0000-00-00 00:00:00') ? substr($fkp['tgl_penerbitan_surat'], 0, 10) : null;

            $insertFormKp->execute([
                $fkp['id'],
                $mhsUserId,
                $fkp['mk_id'] ?? 3,
                $fkp['periode_id'],
                $fkp['sks'],
                $fkp['ipk'],
                $fkp['lokasi_kp_id'],
                $fkp['rencana_topik'],
                $fkp['rencana_tgl_mulai'],
                $fkp['rencana_tgl_selesai'],
                $dosenWaliId,
                $pembimbingId,
                $koorId,
                $adminId,
                $fkp['no_surat_permohonan'] ?? null,
                $statusPerusahaan,
                $fkp['tgl_lapor_status'] ?? null,
                $fkp['tanggal_mulai_aktual'] ?? $fkp['tgl_mulai_aktual'] ?? null,
                $fkp['tanggal_selesai_aktual'] ?? $fkp['tgl_selesai_aktual'] ?? null,
                $fkp['bukti_status_perusahaan'] ?? null,
                $tglPenerbitan,
                $fkp['notified_at'] ?? null,
                $statusEnum,
                $fkp['kelompok_fiktif_id'] ?? null,
                $fkp['contact_person'] ?? null
            ]);
        }

        $stmt = $sourcePdo->query("SELECT * FROM form_kp_approval");
        $approvalList = $stmt->fetchAll();
        $insertApproval = $targetPdo->prepare("
            INSERT INTO kp_approval (id, form_kp_id, reviewer_id, stage, status, catatan, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        foreach ($approvalList as $app) {
            $revId = $userMap[$app['reviewer_id']] ?? null;
            if (!$revId) {
                // if reviewer was system or invalid user, fallback to admin or first user
                $revId = reset($userMap);
            }

            $roleRaw = strtolower($app['reviewer_role'] ?? '');
            $stage = match($roleRaw) {
                'dosen wali' => 'DOSEN_WALI',
                'koordinator' => 'KOORDINATOR',
                'pembimbing' => 'DOSEN_PEMBIMBING',
                default => 'ADMIN'
            };

            $statusRaw = strtolower($app['status'] ?? '');
            $status = match($statusRaw) {
                'approve' => 'DISETUJUI',
                'reject' => 'DITOLAK',
                default => 'MENUNGGU'
            };

            $insertApproval->execute([
                $app['id'],
                $app['form_kp_id'],
                $revId,
                $stage,
                $status,
                $app['catatan'] ?? null,
                $app['created_at'] ?? date('Y-m-d H:i:s')
            ]);
        }

        $stmt = $sourcePdo->query("SELECT * FROM kp_a2");
        $kpA2List = $stmt->fetchAll();
        $insertKpA2 = $targetPdo->prepare("INSERT INTO kp_a2 (id, form_kp_id, nama_mk, kelompok, nama_dosen, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
        foreach ($kpA2List as $a2) {
            $insertKpA2->execute([
                $a2['id'],
                $a2['id_form_kp'] ?? $a2['form_kp_id'],
                $a2['nama_mk'],
                $a2['kelompok'],
                $a2['nama_dosen']
            ]);
        }

        // 19. Seminar
        $this->info("Migrating form_seminar to seminar...");
        $stmt = $sourcePdo->query("SELECT * FROM form_seminar");
        $seminarList = $stmt->fetchAll();
        $insertSeminar = $targetPdo->prepare("
            INSERT INTO seminar (id, mahasiswa_id, matakuliah_id, periode_id, kelompok_id, judul_seminar, link_seminar, status_publikasi, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($seminarList as $sem) {
            $mhsUserId = $userMap[$sem['mahasiswa_user_id']] ?? null;
            if (!$mhsUserId || empty($sem['kelompok_fiktif_id'])) continue;

            $insertSeminar->execute([
                $sem['id'],
                $mhsUserId,
                $sem['matakuliah_id'],
                $sem['periode_id'],
                $sem['kelompok_fiktif_id'],
                $sem['judul_seminar'],
                $sem['link_seminar'],
                (int)($sem['status_publikasi'] ?? 0),
                $sem['created_at'] ?? date('Y-m-d H:i:s'),
                $sem['updated_at'] ?? date('Y-m-d H:i:s')
            ]);
        }

        // 20. Dokumen Ujians
        $this->info("Migrating dokumen_laporan to dokumen_ujians...");
        $stmt = $sourcePdo->query("SELECT * FROM dokumen_laporan");
        $docList = $stmt->fetchAll();

        // Pre-build student map for jadwal_id
        $jadwalMhsMap = [];
        $stmtMap = $targetPdo->query("SELECT jadwal_id, mahasiswa_id FROM anggota_kelompok WHERE jadwal_id IS NOT NULL");
        foreach ($stmtMap->fetchAll() as $row) {
            $jadwalMhsMap[$row['jadwal_id']] = (int)$row['mahasiswa_id'];
        }
        $stmtMap2 = $targetPdo->query("
            SELECT ju.id as jadwal_id, ak.mahasiswa_id 
            FROM jadwal_ujian ju 
            JOIN anggota_kelompok ak ON ak.kelompok_id = ju.kelompok_id
        ");
        foreach ($stmtMap2->fetchAll() as $row) {
            if (!isset($jadwalMhsMap[$row['jadwal_id']])) {
                $jadwalMhsMap[$row['jadwal_id']] = (int)$row['mahasiswa_id'];
            }
        }

        $insertDoc = $targetPdo->prepare("
            INSERT INTO dokumen_ujians (
                id, jadwal_id, mahasiswa_user_id, judul, tipe_kelas, periode_id, prodi,
                file_pdf, lembar_pengesahan, file_doc, link, dokumen_pendukung, verify, verify_publish,
                created_at, updated_at, deleted_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($docList as $doc) {
            $mhsUserId = $jadwalMhsMap[$doc['jadwal_id']] ?? reset($userMap);

            $insertDoc->execute([
                $doc['id'],
                $doc['jadwal_id'],
                $mhsUserId,
                $doc['judul'],
                $doc['tipe_kelas'],
                $doc['periode_id'],
                $doc['prodi'],
                $doc['file_pdf'] ?? null,
                $doc['lembar_pengesahan'] ?? null,
                $doc['file_doc'] ?? null,
                $doc['link'] ?? null,
                $doc['dokumen_pendukung'] ?? null,
                (int)($doc['verify'] ?? 0),
                (int)($doc['verify_publish'] ?? 0),
                $doc['created_at'] ?? date('Y-m-d H:i:s'),
                $doc['updated_at'] ?? date('Y-m-d H:i:s'),
                $doc['deleted_at'] ?? null
            ]);
        }

        // 21. Berkas Ujian
        $this->info("Migrating berkas_ujian...");
        $stmt = $sourcePdo->query("SELECT * FROM berkas_ujian");
        $berkasList = $stmt->fetchAll();

        $insertBerkas = $targetPdo->prepare("
            INSERT INTO berkas_ujian (id, peserta_kelas_id, link_berkas, status, catatan, verified_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($berkasList as $b) {
            if (empty($b['peserta_kelas_id']) || !isset($pesertaKelasMap[$b['peserta_kelas_id']])) continue;

            $verifiedBy = !empty($b['verifikasi_oleh_admin_id']) ? ($userMap[$b['verifikasi_oleh_admin_id']] ?? null) : null;
            $statusRaw = $b['status_admin'] ?? 'Pending';
            $status = match($statusRaw) {
                'Lengkap' => 'verified',
                'Tidak Lengkap' => 'not_verified',
                default => 'pending'
            };

            $insertBerkas->execute([
                $b['id'],
                $b['peserta_kelas_id'],
                $b['link_berkas'] ?? '',
                $status,
                $b['catatan_admin'] ?? null,
                $verifiedBy,
                $b['created_at'] ?? date('Y-m-d H:i:s'),
                $b['updated_at'] ?? date('Y-m-d H:i:s')
            ]);
        }

        $targetPdo->commit();
        $targetPdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

        $this->info("\n Data migration completed successfully!");
        return 0;
    }
}
