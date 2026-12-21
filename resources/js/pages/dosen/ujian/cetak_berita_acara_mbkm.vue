<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Printer, X } from '@lucide/vue';

interface CpmkDetail {
    id: number;
    kode_cpmk: string;
    deskripsi: string;
    bobot: number;
    nilai: number;
}

interface KonversiMkItem {
    id: number;
    kode_mk: string;
    nama_mk: string;
    sks: number;
    dosen_pengampu_name: string;
    dosen_pengampu_npp: string;
    dosen_pengampu_ttd?: string | null;
    nilai_angka: number;
    nilai_huruf: string;
    bobot_mutu: number;
    sks_x_mutu: number;
    status: string;
    cpmk_list: CpmkDetail[];
}

interface StudentRecordMbkm {
    nama_mahasiswa: string;
    npp_nim: string;
    tempat_lahir?: string | null;
    tanggal_lahir?: string | null;
    prodi?: string;
    mitra_perusahaan?: string;
    alamat_mitra?: string;
    konversi_matakuliah: KonversiMkItem[];
    total_sks: number;
    total_sks_x_mutu: number;
    ip_konversi: number;
    status_lulus: string;
}

interface DataUjianMbkm {
    jadwal_id: number;
    nama_matkul: string;
    nama_kelompok: string;
    judul_proyek: string;
    tgl_ujian: string;
    jam_mulai?: string;
    jam_selesai?: string;
    ruang: string;
}

interface TimPengujiItem {
    dosen_id: number;
    name: string;
    npp_nim: string;
    peran: string;
    ttd_digital?: string | null;
}

interface TtdDekan {
    nama_lengkap: string;
    npp_nim: string;
    ttd_digital?: string | null;
}

const props = defineProps<{
    data_ujian: DataUjianMbkm;
    student_records: StudentRecordMbkm[];
    tim_penguji: TimPengujiItem[];
    ttd_dekan: TtdDekan;
}>();

defineOptions({
    layout: undefined,
});

function handlePrint() {
    window.print();
}

function handleClose() {
    if (window.opener) {
        window.close();
    } else {
        window.history.back();
    }
}

function formatTanggalIndo(dateStr: string | null | undefined): string {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) return dateStr;
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }).format(date);
}

function getHariIndonesia(dateStr: string | null | undefined): string {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) return dateStr;
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    return days[date.getDay()] ?? dateStr;
}

function getRoleLabel(roleStr: string): string {
    const role = (roleStr || '').toLowerCase().trim();
    if (role === 'ketua') return 'Ketua Penguji';
    if (role === 'pembimbing') return 'Pembimbing MBKM';
    if (role.startsWith('penguji')) return roleStr.replace('penguji', 'Penguji');
    return roleStr;
}
</script>

<template>
    <Head :title="`Berita Acara Konversi MBKM - ${props.data_ujian.nama_kelompok}`" />

    <div class="min-h-screen bg-neutral-900 p-0 sm:p-6 print:bg-white print:p-0 flex flex-col items-center">
        <!-- Floating Action Buttons -->
        <div class="no-print fixed top-5 right-5 z-50 flex items-center gap-2 bg-slate-900/95 backdrop-blur-md text-white p-2.5 rounded-xl shadow-2xl border border-slate-700">
            <button
                @click="handlePrint"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition-colors cursor-pointer shadow-md"
            >
                <Printer class="w-4 h-4" />
                <span>Cetak Berita Acara</span>
            </button>
            <button
                @click="handleClose"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg transition-colors cursor-pointer"
            >
                <X class="w-4 h-4" />
                <span>Tutup</span>
            </button>
        </div>

        <div class="container bg-white shadow-2xl print:shadow-none max-w-[210mm] w-full">
            <!-- LOOP UNTUK SETIAP MAHASISWA -->
            <template v-for="(record, rIdx) in props.student_records" :key="'mhs_' + rIdx">
                <!-- HALAMAN 1: BERITA ACARA UTAMA KONVERSI SKS -->
                <div class="page bg-white p-[8mm_7mm] print:p-[5mm_5mm] mb-8 print:mb-0 relative min-h-[297mm] box-border text-black flex flex-col justify-between">
                    <div>
                        <!-- Header Dokumen -->
                        <div class="header-code text-[9pt] text-black text-right mb-1 font-mono">FM-UDINUS-MBKM-BA-01/R1</div>

                        <!-- Header Kop Udinus -->
                        <div class="flex border-b-2 border-black pb-2 mb-3">
                            <img src="/image/logo.png" alt="Logo Udinus" class="h-[55px] w-auto shrink-0 object-contain" />
                            <div class="header text-center flex-1 ml-3">
                                <div class="header-title text-[11pt] font-black text-black uppercase leading-tight">
                                    BERITA ACARA EVALUASI & REKAPITULASI KONVERSI SKS MBKM
                                </div>
                                <div class="header-subtitle text-[10pt] font-bold text-black leading-tight mt-0.5">
                                    PROGRAM STUDI {{ (record.prodi || 'TEKNIK INDUSTRI S-1').toUpperCase() }} FAKULTAS TEKNOLOGI CERDAS
                                </div>
                                <div class="header-subtitle text-[10pt] font-bold text-black leading-tight">
                                    UNIVERSITAS DIAN NUSWANTORO SEMARANG
                                </div>
                                <div class="header-address text-[8.5pt] text-neutral-800 mt-1 leading-tight">
                                    Jl. Nakula I No. 5-11 Semarang 50131, Telp. (024) 8657-9476, Fax: (024) 3569-684
                                </div>
                            </div>
                        </div>

                        <!-- Info Section Mahasiswa & Kegiatan -->
                        <div class="info-section my-2 text-[9.5pt] border border-black p-2.5 rounded-sm bg-neutral-50/40">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-1">
                                <div class="flex leading-snug">
                                    <span class="w-[125px] shrink-0 font-medium">Nama Mahasiswa</span>
                                    <span class="w-[12px]">:</span>
                                    <span class="flex-1 font-bold uppercase">{{ record.nama_mahasiswa }}</span>
                                </div>
                                <div class="flex leading-snug">
                                    <span class="w-[125px] shrink-0 font-medium">NIM</span>
                                    <span class="w-[12px]">:</span>
                                    <span class="flex-1 font-mono font-bold">{{ record.npp_nim }}</span>
                                </div>
                                <div class="flex leading-snug">
                                    <span class="w-[125px] shrink-0 font-medium">Tempat, Tgl Lahir</span>
                                    <span class="w-[12px]">:</span>
                                    <span class="flex-1">{{ record.tempat_lahir || '-' }}, {{ formatTanggalIndo(record.tanggal_lahir) }}</span>
                                </div>
                                <div class="flex leading-snug">
                                    <span class="w-[125px] shrink-0 font-medium">Mitra / Perusahaan</span>
                                    <span class="w-[12px]">:</span>
                                    <span class="flex-1 font-semibold">{{ record.mitra_perusahaan || '-' }}</span>
                                </div>
                                <div class="flex leading-snug col-span-2">
                                    <span class="w-[125px] shrink-0 font-medium">Judul Laporan MBKM</span>
                                    <span class="w-[12px]">:</span>
                                    <span class="flex-1 font-semibold">{{ props.data_ujian.judul_proyek }}</span>
                                </div>
                                <div class="flex leading-snug col-span-2 font-medium">
                                    <span class="w-[125px] shrink-0">Waktu & Tempat Ujian</span>
                                    <span class="w-[12px]">:</span>
                                    <span class="flex-1">
                                        {{ getHariIndonesia(props.data_ujian.tgl_ujian) }}, {{ formatTanggalIndo(props.data_ujian.tgl_ujian) }} | Ruang: {{ props.data_ujian.ruang }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Statement Pelaksanaan -->
                        <div class="text-[9.5pt] text-justify my-2 leading-relaxed">
                            Berdasarkan hasil evaluasi dan penilaian Capaian Pembelajaran Mata Kuliah (CPMK) oleh masing-masing Dosen Pengampu terhadap mahasiswa program Merdeka Belajar Kampus Merdeka (MBKM), dengan ini ditetapkan hasil rekapitulasi konversi SKS mata kuliah sebagai berikut:
                        </div>

                        <!-- TABEL REKAPITULASI KONVERSI MATA KULIAH -->
                        <div class="my-2 overflow-x-auto">
                            <table class="w-full border-collapse text-[9pt] border border-black">
                                <thead>
                                    <tr class="bg-neutral-100 font-bold text-center">
                                        <th class="border border-black py-1.5 px-1 w-[30px]">No.</th>
                                        <th class="border border-black py-1.5 px-1.5 w-[85px]">Kode MK</th>
                                        <th class="border border-black py-1.5 px-2 text-left">Mata Kuliah Konversi</th>
                                        <th class="border border-black py-1.5 px-1 w-[40px]">SKS</th>
                                        <th class="border border-black py-1.5 px-2 text-left">Dosen Pengampu</th>
                                        <th class="border border-black py-1.5 px-1.5 w-[65px]">Nilai (1-100)</th>
                                        <th class="border border-black py-1.5 px-1 w-[45px]">Huruf</th>
                                        <th class="border border-black py-1.5 px-1 w-[45px]">Mutu</th>
                                        <th class="border border-black py-1.5 px-1 w-[60px]">SKS × Mutu</th>
                                        <th class="border border-black py-1.5 px-1 w-[75px]">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(mk, idx) in record.konversi_matakuliah" :key="mk.id" class="text-center">
                                        <td class="border border-black py-1 px-1">{{ idx + 1 }}</td>
                                        <td class="border border-black py-1 px-1.5 font-mono font-semibold">{{ mk.kode_mk }}</td>
                                        <td class="border border-black py-1 px-2 text-left font-bold">{{ mk.nama_mk }}</td>
                                        <td class="border border-black py-1 px-1 font-semibold">{{ mk.sks }}</td>
                                        <td class="border border-black py-1 px-2 text-left text-[8.5pt]">
                                            <div>{{ mk.dosen_pengampu_name }}</div>
                                            <div class="text-neutral-500 font-mono text-[7.5pt]">{{ mk.dosen_pengampu_npp }}</div>
                                        </td>
                                        <td class="border border-black py-1 px-1.5 font-bold">{{ Number(mk.nilai_angka).toFixed(2) }}</td>
                                        <td class="border border-black py-1 px-1 font-black">{{ mk.nilai_huruf }}</td>
                                        <td class="border border-black py-1 px-1 font-semibold">{{ Number(mk.bobot_mutu).toFixed(2) }}</td>
                                        <td class="border border-black py-1 px-1 font-semibold">{{ Number(mk.sks_x_mutu).toFixed(2) }}</td>
                                        <td class="border border-black py-1 px-1 font-bold text-[8pt]" :class="mk.status === 'LULUS' ? 'text-black' : 'text-neutral-600'">
                                            {{ mk.status }}
                                        </td>
                                    </tr>
                                    <tr v-if="record.konversi_matakuliah.length === 0">
                                        <td colspan="10" class="border border-black py-3 text-center text-neutral-500 italic">
                                            Belum ada mata kuliah yang di-plot untuk konversi kelompok ini.
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="bg-neutral-100 font-bold text-center border-t-2 border-black">
                                        <td colspan="3" class="border border-black py-1.5 px-2 text-right">TOTAL :</td>
                                        <td class="border border-black py-1.5 px-1 font-black">{{ record.total_sks }} SKS</td>
                                        <td colspan="4" class="border border-black py-1.5 px-2 text-right">JUMLAH (SKS × Mutu) :</td>
                                        <td class="border border-black py-1.5 px-1 font-black">{{ Number(record.total_sks_x_mutu).toFixed(2) }}</td>
                                        <td class="border border-black py-1.5 px-1 text-[8pt]"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Ringkasan IP Konversi & Keputusan -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 my-2 text-[9.5pt]">
                            <div class="border border-black p-2 bg-neutral-50/50">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium">Indeks Prestasi Konversi (IP Konversi):</span>
                                    <span class="font-black font-mono text-[11pt]">{{ Number(record.ip_konversi).toFixed(2) }}</span>
                                </div>
                                <div class="text-[8pt] text-neutral-600 mt-0.5">
                                    Rumus: Total (SKS × Mutu) / Total SKS = {{ Number(record.total_sks_x_mutu).toFixed(2) }} / {{ record.total_sks }}
                                </div>
                            </div>
                            <div class="border border-black p-2 bg-neutral-50/50 flex flex-col justify-center">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold">STATUS KELULUSAN MBKM:</span>
                                    <span class="font-black text-[11pt] uppercase">{{ record.status_lulus }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Legend Range Nilai -->
                        <div class="border border-black p-1.5 text-[8pt] my-2 bg-white leading-tight">
                            <span class="font-bold">Pedoman Konversi Nilai Akademik UDINUS:</span>
                            A: 85.00 - 100 (4.00) &nbsp;|&nbsp;
                            AB: 80.00 - 84.99 (3.50) &nbsp;|&nbsp;
                            B: 70.00 - 79.99 (3.00) &nbsp;|&nbsp;
                            BC: 65.00 - 69.99 (2.50) &nbsp;|&nbsp;
                            C: 60.00 - 64.99 (2.00) &nbsp;|&nbsp;
                            D: 50.00 - 59.99 (1.00) &nbsp;|&nbsp;
                            E: &lt; 50.00 (0.00)
                        </div>

                        <div class="text-[8.5pt] text-justify my-1">
                            Demikian Berita Acara ini dibuat dengan sebenarnya untuk digunakan sebagaimana mestinya dalam proses penerbitan Kartu Hasil Studi (KHS) dan Transkrip Akademik konversi MBKM.
                        </div>
                    </div>

                    <!-- Tanda Tangan Pengesahan (Anti-Cut Signature Block) -->
                    <div class="signature-block pt-2">
                        <div class="text-right text-[9.5pt] mb-2 font-medium">
                            Semarang, {{ formatTanggalIndo(props.data_ujian.tgl_ujian) }}
                        </div>
                        <div class="flex justify-between items-start gap-2 text-center text-[9pt]">
                            <!-- Tim Penguji / Ketua -->
                            <div v-for="p in props.tim_penguji" :key="p.dosen_id" class="flex-1 min-w-[140px]">
                                <div class="font-semibold mb-1">{{ getRoleLabel(p.peran) }}</div>
                                <div class="h-[60px] flex items-center justify-center my-1">
                                    <img v-if="p.ttd_digital" :src="p.ttd_digital" alt="TTD" class="max-h-[55px] max-w-full object-contain" />
                                    <div v-else class="h-[45px]"></div>
                                </div>
                                <div class="font-bold underline text-[8.5pt]">{{ p.name }}</div>
                                <div class="font-mono text-[7.5pt] text-neutral-600">NPP: {{ p.npp_nim }}</div>
                            </div>

                            <!-- Mengetahui Dekan -->
                            <div class="flex-1 min-w-[160px]">
                                <div class="font-semibold mb-1">Mengetahui,<br/>Dekan Fakultas Teknologi Cerdas</div>
                                <div class="h-[60px] flex items-center justify-center my-1">
                                    <img v-if="props.ttd_dekan.ttd_digital" :src="props.ttd_dekan.ttd_digital" alt="TTD Dekan" class="max-h-[55px] max-w-full object-contain" />
                                    <div v-else class="h-[45px]"></div>
                                </div>
                                <div class="font-bold underline text-[8.5pt]">{{ props.ttd_dekan.nama_lengkap }}</div>
                                <div class="font-mono text-[7.5pt] text-neutral-600">NPP: {{ props.ttd_dekan.npp_nim }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- HALAMAN 2: LAMPIRAN RINCIAN NILAI CPMK PER MATA KULIAH -->
                <div class="page bg-white p-[8mm_7mm] print:p-[5mm_5mm] mb-8 print:mb-0 relative min-h-[297mm] box-border text-black flex flex-col justify-between">
                    <div>
                        <!-- Header Lampiran -->
                        <div class="header-code text-[9pt] text-black text-right mb-1 font-mono">LAMPIRAN - FM-UDINUS-MBKM-BA-01/R1</div>
                        <div class="border-b-2 border-black pb-2 mb-3 text-center">
                            <h2 class="text-[11pt] font-black uppercase">
                                LAMPIRAN RINCIAN PENILAIAN CAPAIAN PEMBELAJARAN (CPMK)
                            </h2>
                            <p class="text-[9.5pt] font-semibold text-neutral-800">
                                Mahasiswa: {{ record.nama_mahasiswa }} (NIM: {{ record.npp_nim }}) - {{ record.mitra_perusahaan }}
                            </p>
                        </div>

                        <!-- Loop Setiap Mata Kuliah untuk Detail CPMK -->
                        <div class="space-y-3.5 my-3">
                            <div
                                v-for="(mk, mkIdx) in record.konversi_matakuliah"
                                :key="'detail_mk_' + mk.id"
                                class="border border-black rounded-sm p-3 bg-white"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b pb-1.5 mb-2 gap-1 text-[9pt]">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold px-1.5 py-0.2 rounded bg-neutral-100 text-black border border-black">
                                            {{ mk.kode_mk }}
                                        </span>
                                        <span class="font-black text-[9.5pt]">{{ mk.nama_mk }}</span>
                                        <span class="font-bold">({{ mk.sks }} SKS)</span>
                                    </div>
                                    <div class="text-[8.5pt]">
                                        <span class="font-medium">Dosen Pengampu: </span>
                                        <span class="font-bold">{{ mk.dosen_pengampu_name }}</span>
                                    </div>
                                </div>

                                <!-- Tabel Detail CPMK MK Ini -->
                                <table class="w-full border-collapse text-[8.5pt] border border-black">
                                    <thead>
                                        <tr class="bg-neutral-100 font-bold text-center">
                                            <th class="border border-black py-1 px-1 w-[35px]">No.</th>
                                            <th class="border border-black py-1 px-2 w-[80px]">CPMK</th>
                                            <th class="border border-black py-1 px-2 text-left">Deskripsi Indikator Capaian</th>
                                            <th class="border border-black py-1 px-1.5 w-[70px]">Bobot</th>
                                            <th class="border border-black py-1 px-2 w-[90px]">Nilai (1-100)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(c, cIdx) in mk.cpmk_list" :key="c.id" class="text-center">
                                            <td class="border border-black py-1 px-1">{{ cIdx + 1 }}</td>
                                            <td class="border border-black py-1 px-2 font-bold font-mono">{{ c.kode_cpmk }}</td>
                                            <td class="border border-black py-1 px-2 text-left text-neutral-800 leading-snug">{{ c.deskripsi }}</td>
                                            <td class="border border-black py-1 px-1.5">{{ c.bobot > 0 ? c.bobot + '%' : 'Rata-rata' }}</td>
                                            <td class="border border-black py-1 px-2 font-bold font-mono text-[9pt]">{{ Number(c.nilai).toFixed(2) }}</td>
                                        </tr>
                                        <tr v-if="mk.cpmk_list.length === 0">
                                            <td colspan="5" class="border border-black py-2 text-center text-neutral-500 italic">
                                                Belum ada rincian CPMK yang diinput untuk mata kuliah ini.
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-neutral-50 font-bold text-[9pt]">
                                            <td colspan="4" class="border border-black py-1.5 px-2 text-right">
                                                NILAI AKHIR MATA KULIAH {{ mk.nama_mk.toUpperCase() }} :
                                            </td>
                                            <td class="border border-black py-1.5 px-2 text-center font-black text-black">
                                                {{ Number(mk.nilai_angka).toFixed(2) }} ({{ mk.nilai_huruf }})
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Lampiran -->
                    <div class="signature-block pt-2 border-t text-[8.5pt] flex justify-between items-center text-neutral-600">
                        <div>Sistem Informasi KPTA - Universitas Dian Nuswantoro</div>
                        <div>Halaman Lampiran Nilai CPMK - {{ record.nama_mahasiswa }}</div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>

<style scoped>
@media print {
    .no-print {
        display: none !important;
    }
    body {
        background-color: white !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .page {
        page-break-after: always;
        break-after: page;
        min-height: 297mm;
        box-shadow: none !important;
        border: none !important;
        margin: 0 !important;
    }
}
</style>
