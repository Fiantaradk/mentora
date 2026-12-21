<?php

namespace Database\Seeders;

use App\Models\KomponenKelayakan;
use App\Models\Matakuliah;
use App\Models\SubKomponenKelayakan;
use Illuminate\Database\Seeder;

class KelayakanTemplateSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Capstone Design I (Perancangan Project Terpadu 1)
        $mk1 = Matakuliah::where('nama', 'like', '%Project Terpadu 1%')->orWhere('id', 1)->first();
        if ($mk1) {
            $this->seedCourseKelayakan($mk1->id, array (
  0 => 
  array (
    'urutan' => 1,
    'nama' => 'Problem Identification',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Objek dan proses yang dikaji telah ditentukan',
        'is_kritis' => false,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Batas sistem/ruang lingkup telah ditentukan',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Masalah berasal dari kondisi nyata',
        'is_kritis' => true,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Tersedia data kuantitatif kondisi aktual',
        'is_kritis' => true,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Sumber data dan periode pengambilan data jelas',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Terdapat target/standar sebagai pembanding',
        'is_kritis' => true,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Gap kondisi aktual terhadap target telah ditunjukkan',
        'is_kritis' => true,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Terdapat analisis data relevan (Pareto/trend/defect/cycle time/downtime/cost/OEE/dll.)',
        'is_kritis' => false,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Dampak masalah terhadap sistem telah dijelaskan',
        'is_kritis' => false,
      ),
      9 => 
      array (
        'urutan' => 10,
        'sub_komponen' => 'Problem statement dirumuskan secara jelas dan terukur',
        'is_kritis' => true,
      ),
    ),
  ),
  1 => 
  array (
    'urutan' => 2,
    'nama' => 'Voice of Customer',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Pengguna/customer utama telah diidentifikasi',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Stakeholder terkait telah diidentifikasi',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Interview dilakukan',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Observasi pengguna/proses dilakukan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Questionnaire digunakan jika relevan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Customer Requirement telah disusun',
        'is_kritis' => true,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'CTQ telah ditentukan',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Prioritas kebutuhan telah ditentukan',
        'is_kritis' => false,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Kebutuhan keselamatan telah dipertimbangkan',
        'is_kritis' => false,
      ),
      9 => 
      array (
        'urutan' => 10,
        'sub_komponen' => 'Kebutuhan maintenance/operasional telah dipertimbangkan',
        'is_kritis' => false,
      ),
    ),
  ),
  2 => 
  array (
    'urutan' => 3,
    'nama' => 'Engineering Requirement',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Customer Requirement diterjemahkan menjadi Engineering Requirement',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Setiap ER memiliki parameter yang dapat diukur',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Setiap ER memiliki target',
        'is_kritis' => true,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Setiap ER memiliki satuan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Toleransi ditentukan jika relevan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Sumber penetapan target tersedia',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Mandatory dan desired requirement dibedakan jika diperlukan',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Metode verification setiap ER telah direncanakan',
        'is_kritis' => true,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Acceptance criteria telah ditentukan',
        'is_kritis' => true,
      ),
      9 => 
      array (
        'urutan' => 10,
        'sub_komponen' => 'Requirement Traceability Matrix tersedia',
        'is_kritis' => true,
      ),
    ),
  ),
  3 => 
  array (
    'urutan' => 4,
    'nama' => 'Benchmarking',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Minimal 3 produk/sistem/proses pembanding tersedia',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Fungsi benchmark dibandingkan',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Kapasitas/performa dibandingkan',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Teknologi/prinsip kerja dibandingkan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Material/komponen dibandingkan jika relevan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Harga/biaya dibandingkan',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Kelebihan setiap benchmark dianalisis',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Kekurangan setiap benchmark dianalisis',
        'is_kritis' => false,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Opportunity for Improvement telah dirumuskan',
        'is_kritis' => false,
      ),
    ),
  ),
  4 => 
  array (
    'urutan' => 5,
    'nama' => 'Concept Generation',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Function decomposition tersedia',
        'is_kritis' => false,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Morphological chart/metode pengembangan alternatif digunakan jika relevan',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Minimal 3 alternatif konsep substantif tersedia',
        'is_kritis' => true,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Dianjurkan 3-5 alternatif',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Setiap konsep memiliki sketsa/model',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Prinsip kerja setiap konsep dijelaskan',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Komponen/fungsi utama setiap konsep dijelaskan',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Kelebihan dan kekurangan setiap konsep dianalisis',
        'is_kritis' => false,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Alternatif berbeda secara substantif, bukan kosmetik',
        'is_kritis' => true,
      ),
    ),
  ),
  5 => 
  array (
    'urutan' => 6,
    'nama' => 'Concept Selection',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Metode pemilihan konsep telah ditentukan',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Menggunakan Pugh/AHP/Weighted Decision Matrix/metode lain yang relevan',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Kriteria berasal dari Engineering Requirement',
        'is_kritis' => true,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Bobot kriteria memiliki dasar',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Semua alternatif dinilai dengan kriteria yang sama',
        'is_kritis' => true,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Perhitungan/hasil pemilihan tersedia',
        'is_kritis' => true,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Konsep terpilih dapat dijelaskan secara objektif',
        'is_kritis' => true,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Kelemahan konsep terpilih telah diidentifikasi',
        'is_kritis' => false,
      ),
    ),
  ),
  6 => 
  array (
    'urutan' => 7,
    'nama' => 'Embodiment / Detailed Design',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Desain rinci tersedia',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'CAD/model/arsitektur sistem tersedia',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Assembly drawing tersedia jika relevan',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Detail drawing tersedia jika relevan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Dimensi utama telah ditentukan',
        'is_kritis' => true,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Toleransi ditentukan pada bagian kritis',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Material/komponen utama telah dipilih',
        'is_kritis' => true,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'BOM/daftar komponen tersedia',
        'is_kritis' => false,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Wiring/control diagram tersedia jika relevan',
        'is_kritis' => false,
      ),
      9 => 
      array (
        'urutan' => 10,
        'sub_komponen' => 'Manufacturing/implementation plan tersedia',
        'is_kritis' => true,
      ),
      10 => 
      array (
        'urutan' => 11,
        'sub_komponen' => 'Maintainability telah dipertimbangkan',
        'is_kritis' => false,
      ),
      11 => 
      array (
        'urutan' => 12,
        'sub_komponen' => 'Safety by design telah dipertimbangkan',
        'is_kritis' => true,
      ),
    ),
  ),
  7 => 
  array (
    'urutan' => 8,
    'nama' => 'Engineering Analysis',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Analisis kekuatan dilakukan jika relevan',
        'is_kritis' => false,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Analisis power/torque dilakukan jika relevan',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Bearing/transmission dianalisis jika relevan',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Thermal analysis dilakukan jika relevan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Fluid analysis dilakukan jika relevan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Electrical analysis dilakukan jika relevan',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Ergonomic analysis dilakukan jika relevan',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Reliability analysis dilakukan jika relevan',
        'is_kritis' => false,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Safety analysis dilakukan',
        'is_kritis' => true,
      ),
      9 => 
      array (
        'urutan' => 10,
        'sub_komponen' => 'Analisis ekonomi awal tersedia',
        'is_kritis' => false,
      ),
      10 => 
      array (
        'urutan' => 11,
        'sub_komponen' => 'Setiap analisis menghasilkan keputusan desain',
        'is_kritis' => true,
      ),
    ),
  ),
  8 => 
  array (
    'urutan' => 9,
    'nama' => 'Preliminary Risk, Economic & Sustainability',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Risiko teknis awal diidentifikasi',
        'is_kritis' => false,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Risiko keselamatan awal diidentifikasi',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Preliminary FMEA/HIRARC tersedia sesuai kebutuhan',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Estimasi investasi awal tersedia',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Estimasi biaya implementasi tersedia',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Dampak energi dipertimbangkan',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Dampak material/limbah dipertimbangkan',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Dampak sosial/operator dipertimbangkan',
        'is_kritis' => false,
      ),
    ),
  ),
  9 => 
  array (
    'urutan' => 10,
    'nama' => 'Verification & Validation Plan',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Verification Plan tersedia',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Setiap ER utama memiliki metode uji',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Alat ukur telah ditentukan',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Jumlah pengulangan telah direncanakan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Acceptance criteria tersedia',
        'is_kritis' => true,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Validation Plan tersedia',
        'is_kritis' => true,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Customer Requirement yang akan divalidasi jelas',
        'is_kritis' => true,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Pengguna/responden validation telah ditentukan',
        'is_kritis' => false,
      ),
    ),
  ),
  10 => 
  array (
    'urutan' => 11,
    'nama' => 'Kesiapan Capstone Design II',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'WBS Semester II tersedia',
        'is_kritis' => false,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Gantt Chart tersedia',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Milestone Semester II tersedia',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Rencana procurement tersedia',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Budget tersedia',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Risk Register proyek tersedia',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Pembagian technical ownership anggota jelas',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Design Transfer Package lengkap',
        'is_kritis' => true,
      ),
    ),
  ),
));
        }

        // 2. Capstone Design II (Perancangan Project Terpadu 2)
        $mk2 = Matakuliah::where('nama', 'like', '%Project Terpadu 2%')->orWhere('id', 2)->first();
        if ($mk2) {
            $this->seedCourseKelayakan($mk2->id, array (
  0 => 
  array (
    'urutan' => 1,
    'nama' => 'Design Baseline & Change Control',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Design Release Capstone I tersedia',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Engineering Requirement versi final tersedia',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Seluruh perubahan desain terdokumentasi',
        'is_kritis' => true,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Alasan perubahan dijelaskan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Dampak perubahan terhadap ER dianalisis',
        'is_kritis' => true,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Dampak biaya/jadwal/risiko dianalisis',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Engineering Change Record tersedia',
        'is_kritis' => false,
      ),
    ),
  ),
  1 => 
  array (
    'urutan' => 2,
    'nama' => 'Prototype / Implementation',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Prototype/pilot/system tersedia',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Fungsi utama dapat dijalankan',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Subsystem telah terintegrasi',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Implementasi sesuai design baseline',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Perbedaan desain-aktual terdokumentasi',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Actual BOM/configuration tersedia',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Prototype aman untuk diuji',
        'is_kritis' => true,
      ),
    ),
  ),
  2 => 
  array (
    'urutan' => 3,
    'nama' => 'Commissioning',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Visual inspection dilakukan',
        'is_kritis' => false,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Subsystem test dilakukan',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'No-load test dilakukan jika relevan',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Integration test dilakukan',
        'is_kritis' => true,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Calibration dilakukan jika diperlukan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Safety check dilakukan',
        'is_kritis' => true,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Commissioning report tersedia',
        'is_kritis' => false,
      ),
    ),
  ),
  3 => 
  array (
    'urutan' => 4,
    'nama' => 'Verification',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Verification Plan digunakan',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Semua mandatory ER telah diuji',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Parameter uji sesuai ER',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Alat ukur sesuai',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Kalibrasi tersedia jika diperlukan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Pengujian berulang dilakukan',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Raw data tersedia',
        'is_kritis' => true,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Nilai actual tersedia',
        'is_kritis' => true,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Error/variation dihitung jika relevan',
        'is_kritis' => false,
      ),
      9 => 
      array (
        'urutan' => 10,
        'sub_komponen' => 'Status Pass/Fail setiap ER jelas',
        'is_kritis' => true,
      ),
      10 => 
      array (
        'urutan' => 11,
        'sub_komponen' => 'Verification Matrix tersedia',
        'is_kritis' => true,
      ),
    ),
  ),
  4 => 
  array (
    'urutan' => 5,
    'nama' => 'Corrective Action & Retest',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Non-conformity dicatat',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Penyebab kegagalan dianalisis',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Corrective action ditentukan',
        'is_kritis' => true,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Perbaikan desain dilakukan jika diperlukan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Retest dilakukan',
        'is_kritis' => true,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Hasil akhir terdokumentasi',
        'is_kritis' => false,
      ),
    ),
  ),
  5 => 
  array (
    'urutan' => 6,
    'nama' => 'Validation',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Validation melibatkan pengguna sebenarnya',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Customer Requirement utama divalidasi',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Skenario penggunaan representatif',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Instrumen validation tersedia',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Acceptance criteria tersedia',
        'is_kritis' => true,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Raw data validation tersedia',
        'is_kritis' => true,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Feedback positif dan negatif dicatat',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Customer Requirement Validation Matrix tersedia',
        'is_kritis' => true,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Bukti penerimaan mitra tersedia',
        'is_kritis' => false,
      ),
    ),
  ),
  6 => 
  array (
    'urutan' => 7,
    'nama' => 'Economic Evaluation',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Investment cost dihitung',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Operating cost dihitung',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Maintenance cost dipertimbangkan',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Economic benefit/saving dihitung',
        'is_kritis' => true,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Payback Period dihitung jika relevan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'ROI/NPV/IRR/BEP digunakan jika relevan',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Life Cycle Cost digunakan jika relevan',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Kesimpulan kelayakan ekonomi tersedia',
        'is_kritis' => true,
      ),
    ),
  ),
  7 => 
  array (
    'urutan' => 8,
    'nama' => 'Risk & Safety',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Hazard/failure mode diidentifikasi',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'FMEA/HIRARC/FTA digunakan sesuai kebutuhan',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Severity/likelihood/risk dianalisis',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Engineering control diterapkan',
        'is_kritis' => true,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Emergency system tersedia jika relevan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Residual risk dinilai kembali',
        'is_kritis' => true,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Tidak terdapat unacceptable critical risk',
        'is_kritis' => true,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'SOP keselamatan tersedia',
        'is_kritis' => false,
      ),
    ),
  ),
  8 => 
  array (
    'urutan' => 9,
    'nama' => 'Sustainability Evaluation',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Konsumsi energi dianalisis',
        'is_kritis' => false,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Material dianalisis',
        'is_kritis' => false,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Limbah dianalisis',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Circular economy dipertimbangkan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Dampak sosial/operator dipertimbangkan',
        'is_kritis' => false,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Kondisi existing dan usulan dibandingkan',
        'is_kritis' => false,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'End-of-life dipertimbangkan jika relevan',
        'is_kritis' => false,
      ),
    ),
  ),
  9 => 
  array (
    'urutan' => 10,
    'nama' => 'Final Technical Documentation',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Final report tersedia',
        'is_kritis' => true,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Final drawing/model tersedia',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Actual BOM tersedia',
        'is_kritis' => false,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Source code/model/simulation file tersedia jika relevan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'SOP tersedia',
        'is_kritis' => true,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Manual penggunaan tersedia',
        'is_kritis' => true,
      ),
      6 => 
      array (
        'urutan' => 7,
        'sub_komponen' => 'Maintenance plan tersedia',
        'is_kritis' => false,
      ),
      7 => 
      array (
        'urutan' => 8,
        'sub_komponen' => 'Spare part list tersedia jika relevan',
        'is_kritis' => false,
      ),
      8 => 
      array (
        'urutan' => 9,
        'sub_komponen' => 'Raw data tersimpan',
        'is_kritis' => true,
      ),
      9 => 
      array (
        'urutan' => 10,
        'sub_komponen' => 'Repository proyek tersedia',
        'is_kritis' => false,
      ),
      10 => 
      array (
        'urutan' => 11,
        'sub_komponen' => 'Dokumentasi foto/video tersedia',
        'is_kritis' => false,
      ),
      11 => 
      array (
        'urutan' => 12,
        'sub_komponen' => 'Berita acara handover tersedia jika dilakukan',
        'is_kritis' => false,
      ),
    ),
  ),
  10 => 
  array (
    'urutan' => 11,
    'nama' => 'Kontribusi dan Akuntabilitas Tim',
    'subs' => 
    array (
      0 => 
      array (
        'urutan' => 1,
        'sub_komponen' => 'Technical ownership setiap anggota jelas',
        'is_kritis' => false,
      ),
      1 => 
      array (
        'urutan' => 2,
        'sub_komponen' => 'Logbook individual tersedia',
        'is_kritis' => true,
      ),
      2 => 
      array (
        'urutan' => 3,
        'sub_komponen' => 'Kontribusi teknis dapat dibuktikan',
        'is_kritis' => true,
      ),
      3 => 
      array (
        'urutan' => 4,
        'sub_komponen' => 'Seluruh anggota memahami sistem keseluruhan',
        'is_kritis' => false,
      ),
      4 => 
      array (
        'urutan' => 5,
        'sub_komponen' => 'Etika dan integritas data terpenuhi',
        'is_kritis' => true,
      ),
      5 => 
      array (
        'urutan' => 6,
        'sub_komponen' => 'Tanggung jawab kepada pengguna/masyarakat dipertimbangkan',
        'is_kritis' => false,
      ),
    ),
  ),
));
        }
    }

    private function seedCourseKelayakan(int $matakuliahId, array $groups): void
    {
        foreach ($groups as $grp) {
            $komponen = KomponenKelayakan::firstOrCreate(
                [
                    'matakuliah_id' => $matakuliahId,
                    'komponen' => $grp['nama'],
                ],
                [
                    'urutan' => $grp['urutan'],
                ]
            );
            if ($komponen->urutan !== $grp['urutan']) {
                $komponen->update(['urutan' => $grp['urutan']]);
            }

            foreach ($grp['subs'] as $sub) {
                SubKomponenKelayakan::firstOrCreate(
                    [
                        'komponen_kelayakan_id' => $komponen->id,
                        'sub_komponen' => $sub['sub_komponen'],
                    ],
                    [
                        'is_kritis' => $sub['is_kritis'],
                        'urutan' => $sub['urutan'],
                    ]
                );
            }
        }
    }
}
