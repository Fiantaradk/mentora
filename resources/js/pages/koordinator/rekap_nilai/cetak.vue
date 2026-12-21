<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Printer, ArrowLeft } from '@lucide/vue';

interface DetailNilaiItem {
    nama_matakuliah?: string | null;
    nama_grup_komponen: string;
    bobots: number;
    nama_sub_komponen: string;
    bobot: number;
    skor: number;
    nilai_terbobot: number;
}

interface PenilaiItem {
    npp: string;
    nama: string;
    role: string;
    nilai: number;
    ttd?: string | null;
    catatan: string;
    detail_nilai: DetailNilaiItem[];
}

interface DataUjian {
    jadwal_id: number;
    nama_matkul: string;
    prodi?: string;
    nama_mahasiswa: string;
    npp_nim: string;
    tempat_lahir?: string | null;
    tanggal_lahir?: string | null;
    judul_proyek: string;
    tgl_ujian: string;
    ruang: string;
    catatan_final?: string | null;
}

interface TtdDekan {
    nama_lengkap: string;
    npp_nim: string;
    ttd_digital?: string | null;
}

interface ReportCardItem {
    data_ujian: DataUjian;
    rekap_nilai: PenilaiItem[];
    rumus_pembagi: number;
    rumus_text?: string;
    skema_penilaian?: string;
    bobot_pembimbing?: number;
    bobot_penguji?: number;
    nilai_akhir: number;
    status_lulus: string;
    ada_komponen_pembimbing?: boolean;
}

const props = defineProps<{
    report_cards?: ReportCardItem[];
    student_records?: ReportCardItem[];
    data_ujian?: DataUjian;
    rekap_nilai?: PenilaiItem[];
    ada_komponen_pembimbing?: boolean;
    skema_penilaian?: string;
    bobot_pembimbing?: number;
    bobot_penguji?: number;
    rumus_pembagi?: number;
    rumus_text?: string;
    nilai_akhir?: number;
    status_lulus?: string;
    ttd_dekan: TtdDekan;
    nama_kelompok?: string;
}>();

defineOptions({
    layout: undefined,
});

function handlePrint() {
    window.print();
}

function handleBack() {
    if (window.opener) {
        window.close();
    } else {
        window.history.back();
    }
}

function getHariIndonesia(dateStr: string | null | undefined): string {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) return dateStr;
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    return days[date.getDay()] ?? dateStr;
}

function formatTanggalIndo(dateStr: string | null | undefined): string {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) return dateStr;
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }).format(date);
}

function getTempatTanggalLahir(data: DataUjian): string {
    const tglStr = formatTanggalIndo(data.tanggal_lahir);
    return `${data.tempat_lahir ?? '-'} / ${tglStr}`;
}

const normalizedStudentRecords = computed<ReportCardItem[]>(() => {
    if (props.report_cards && props.report_cards.length > 0) {
        return props.report_cards;
    }
    if (props.student_records && props.student_records.length > 0) {
        return props.student_records;
    }
    if (props.data_ujian && props.rekap_nilai) {
        return [
            {
                data_ujian: props.data_ujian,
                rekap_nilai: props.rekap_nilai,
                ada_komponen_pembimbing: props.ada_komponen_pembimbing ?? true,
                skema_penilaian: props.skema_penilaian,
                bobot_pembimbing: props.bobot_pembimbing,
                bobot_penguji: props.bobot_penguji,
                rumus_pembagi: props.rumus_pembagi ?? 1,
                rumus_text: props.rumus_text,
                nilai_akhir: props.nilai_akhir ?? 0,
                status_lulus: props.status_lulus ?? 'LULUS',
            },
        ];
    }
    return [];
});

const dekanTtdSrc = computed(() => `/profile/ttd?t=${Date.now()}`);

function getRoleLabel(roleStr: string): string {
    const role = (roleStr || '').toLowerCase().trim();
    if (role === 'ketua') return 'Penguji 1';
    if (role === 'penguji 1') return 'Penguji 2';
    if (role === 'penguji 2') return 'Penguji 3';
    if (role === 'pembimbing') return 'Pembimbing';
    return roleStr;
}

function getGroupedDetail(details: DetailNilaiItem[]) {
    const groups: { [key: string]: { nama_matakuliah?: string | null; bobot: number; items: DetailNilaiItem[] } } = {};
    (details || []).forEach((d) => {
        const key = d.nama_matakuliah ? `${d.nama_matakuliah} - ${d.nama_grup_komponen}` : d.nama_grup_komponen;
        if (!groups[key]) {
            groups[key] = { nama_matakuliah: d.nama_matakuliah, bobot: d.bobots, items: [] };
        }
        groups[key].items.push(d);
    });
    return groups;
}

function calculateExaminerTotalScore(details: DetailNilaiItem[]): number {
    return (details || []).reduce((sum, item) => sum + item.nilai_terbobot, 0);
}

function getSortedForSignature(rekap: PenilaiItem[]): PenilaiItem[] {
    const priority: Record<string, number> = { anggota: 1, ketua: 2 };
    return [...rekap].sort((a, b) => {
        const pa = priority[(a.role || '').toLowerCase().trim()] ?? 99;
        const pb = priority[(b.role || '').toLowerCase().trim()] ?? 99;
        return pa - pb;
    });
}
</script>

<template>
    <Head :title="`Berita Acara Ujian - ${normalizedStudentRecords[0]?.data_ujian?.nama_mahasiswa ?? ''}`" />

    <div class="min-h-screen bg-slate-800 p-0 sm:p-6 print:bg-white print:p-0 flex flex-col items-center">
        <!-- Floating Actions Toolbar (Hidden on print) -->
        <div class="no-print fixed top-5 right-5 z-50 flex items-center gap-2 bg-slate-900/90 backdrop-blur-md text-white p-2.5 rounded-xl shadow-2xl border border-slate-700">
            <button
                @click="handleBack"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg transition-colors cursor-pointer"
            >
                <ArrowLeft class="w-4 h-4" />
                <span>Kembali</span>
            </button>
            <button
                @click="handlePrint"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors cursor-pointer shadow-md"
            >
                <Printer class="w-4 h-4" />
                <span>Cetak PDF</span>
            </button>
        </div>

        <div class="container bg-white shadow-2xl print:shadow-none max-w-[210mm] w-full">
            <!-- LOOP UNTUK SETIAP MAHASISWA -->
            <template v-for="(record, rIdx) in normalizedStudentRecords" :key="'record_' + rIdx">
                <!-- LOOP HALAMAN PENILAIAN PER PENILAI -->
                <template v-for="(penilai, pIdx) in record.rekap_nilai" :key="penilai.npp + '_' + pIdx">
                    <div
                        v-if="record.ada_komponen_pembimbing || penilai.role.toLowerCase() !== 'pembimbing'"
                        class="page bg-white p-[8mm_6mm] print:p-[5mm_5mm] mb-8 print:mb-0 relative min-h-[297mm] box-border text-black flex flex-col justify-between"
                    >
                        <div>
                            <!-- Header Code -->
                            <div class="header-code text-[9pt] text-black text-right mb-1 font-mono">FM-UDINUS-BM-05-03.01/R1</div>

                            <!-- Header Kop Udinus -->
                            <div class="flex border-b border-black pb-2 mb-2">
                                <img src="/image/logo.png" width="10%" height="10%" alt="Logo Udinus" class="shrink-0 object-contain max-h-[55px]" />
                                <div class="header text-center flex-1 ml-4">
                                    <div class="header-title text-[11pt] font-bold text-black uppercase leading-tight">
                                        FORM PENILAIAN UJIAN {{ record.data_ujian.nama_matkul.toUpperCase() }}
                                    </div>
                                    <div class="header-subtitle text-[11pt] font-bold text-black leading-tight">
                                        PROGRAM STUDI {{ (record.data_ujian.prodi || 'TEKNIK INDUSTRI S-1').toUpperCase() }} FAKULTAS TEKNOLOGI CERDAS
                                    </div>
                                    <div class="header-subtitle text-[11pt] font-bold text-black leading-tight">
                                        UNIVERSITAS DIAN NUSWANTORO SEMARANG
                                    </div>
                                    <div class="header-address text-[10pt] text-black mt-1 leading-tight">
                                        Jl. Nakula I No. 5-11 Semarang 50131, Telp. (024) 8657-9476, Fax: (024) 3569-684
                                    </div>
                                </div>
                            </div>

                            <!-- Info Mahasiswa -->
                            <div class="info-section my-2 text-[10pt]">
                                <div class="info-row flex leading-snug">
                                    <span class="info-label w-[130px] shrink-0">Nama Mahasiswa</span>
                                    <span class="info-colon w-[15px]">:</span>
                                    <span class="info-value flex-1 font-bold uppercase">{{ record.data_ujian.nama_mahasiswa }}</span>
                                </div>
                                <div class="info-row flex leading-snug">
                                    <span class="info-label w-[130px] shrink-0">NIM</span>
                                    <span class="info-colon w-[15px]">:</span>
                                    <span class="info-value flex-1 font-mono">{{ record.data_ujian.npp_nim }}</span>
                                </div>
                                <div class="info-row flex leading-snug">
                                    <span class="info-label w-[130px] shrink-0">Judul Proyek</span>
                                    <span class="info-colon w-[15px]">:</span>
                                    <span class="info-value flex-1">{{ record.data_ujian.judul_proyek }}</span>
                                </div>
                                <div class="info-row flex leading-snug font-semibold">
                                    <span class="info-label w-[130px] shrink-0">Hari/ Tanggal</span>
                                    <span class="info-colon w-[15px]">:</span>
                                    <span class="info-value flex-1">{{ getHariIndonesia(record.data_ujian.tgl_ujian).toUpperCase() }} / {{ formatTanggalIndo(record.data_ujian.tgl_ujian) }}</span>
                                </div>
                                <div class="info-row flex leading-snug">
                                    <span class="info-label w-[130px] shrink-0">Tempat</span>
                                    <span class="info-colon w-[15px]">:</span>
                                    <span class="info-value flex-1">{{ record.data_ujian.ruang }}</span>
                                </div>
                                <div class="info-row flex leading-snug font-semibold">
                                    <span class="info-label w-[130px] shrink-0">{{ getRoleLabel(penilai.role) }}</span>
                                    <span class="info-colon w-[15px]">:</span>
                                    <span class="info-value flex-1">{{ penilai.nama }}</span>
                                </div>
                            </div>

                            <!-- Tabel Komponen Penilaian -->
                            <table class="w-full border-collapse my-2 text-[10pt] border border-black">
                                <thead>
                                    <tr class="bg-white">
                                        <th class="border border-black py-1 px-1 text-center font-bold" style="width: 35px;">No.</th>
                                        <th class="border border-black py-1 px-1.5 text-center font-bold">Komponen Nilai</th>
                                        <th class="border border-black py-1 px-1 text-center font-bold" style="width: 65px;">Bobot (%)</th>
                                        <th class="border border-black py-1 px-1 text-center font-bold" style="width: 60px;">Skor</th>
                                        <th class="border border-black py-1 px-1 text-center font-bold" style="width: 90px;">Nilai<br>(Bobot x Skor)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template v-for="(groupData, groupName, gIdx) in getGroupedDetail(penilai.detail_nilai)" :key="groupName">
                                        <!-- Baris Header Komponen Utama -->
                                        <tr>
                                            <td class="border border-black py-1 px-1 text-center align-top" :rowspan="groupData.items.length + 1">
                                                {{ gIdx + 1 }}
                                            </td>
                                            <td class="border border-black py-1 px-1.5 font-bold" colspan="4">
                                                {{ groupName }} ({{ Number(groupData.bobot).toFixed(0) }}%)
                                            </td>
                                        </tr>
                                        <!-- Baris Sub-Komponen -->
                                        <tr v-for="item in groupData.items" :key="item.nama_sub_komponen">
                                            <td class="border border-black py-1 px-1.5">{{ item.nama_sub_komponen }}</td>
                                            <td class="border border-black py-1 px-1 text-center">{{ Number(item.bobot).toFixed(1) }}</td>
                                            <td class="border border-black py-1 px-1 text-center">{{ Number(item.skor).toFixed(1) }}</td>
                                            <td class="border border-black py-1 px-1 text-center font-semibold">{{ Number(item.nilai_terbobot).toFixed(1) }}</td>
                                        </tr>
                                    </template>

                                    <!-- Row Total Nilai -->
                                    <tr class="font-bold bg-white">
                                        <td colspan="4" class="border border-black py-1 px-2 text-right pr-4">Total Nilai</td>
                                        <td class="border border-black py-1 px-1 text-center">{{ calculateExaminerTotalScore(penilai.detail_nilai).toFixed(1) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="border-none"></td>
                                        <td class="border-none py-1" colspan="4">
                                            <b>
                                                NILAI {{ getRoleLabel(penilai.role).toUpperCase() }} = (Total Nilai : 4) = {{ (calculateExaminerTotalScore(penilai.detail_nilai) / 4).toFixed(2) }}
                                            </b>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- Catatan Section -->
                            <div class="notes-section my-2 text-[10pt]">
                                <span class="font-bold">Catatan:</span>
                                <span> {{ penilai.catatan && penilai.catatan !== '-' ? penilai.catatan : '-' }}</span>
                            </div>

                            <!-- Keterangan Skor Legend -->
                            <div class="score-legend p-2 bg-white border border-black text-[10pt] my-2">
                                <div class="legend-title font-bold mb-1">Keterangan Skor (Skala 1-4):</div>
                                <div class="legend-grid grid grid-cols-2 gap-1">
                                    <div>4 : Sangat Baik</div>
                                    <div>2 : Kurang</div>
                                    <div>3 : Baik</div>
                                    <div>1 : Sangat Kurang</div>
                                </div>
                            </div>
                        </div>

                        <!-- TTD Section Penilai (Flexbox justify-end, NO float-right) -->
                        <div class="flex justify-end mt-2 pt-2 break-inside-avoid print:break-inside-avoid">
                            <div class="ttd-container text-left w-[220px] text-[10pt] break-inside-avoid print:break-inside-avoid">
                                <div class="ttd-jabatan">Semarang, {{ formatTanggalIndo(record.data_ujian.tgl_ujian) }}</div>
                                <div class="ttd-fakultas font-bold capitalize">{{ getRoleLabel(penilai.role) }}</div>
                                <div class="h-[45px] my-1 flex items-center justify-center">
                                    <img v-if="penilai.ttd" :src="penilai.ttd" alt="TTD Penilai" class="max-h-[60px] max-w-[110px] object-contain" />
                                    <div v-else class="h-[35px]"></div>
                                </div>
                                <div class="ttd-nama font-bold underline">{{ penilai.nama }}</div>
                                <div class="ttd-npp text-[10pt]">NPP. {{ penilai.npp }}</div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- HALAMAN BERITA ACARA UJIAN (RANGKUMAN) -->
                <div class="page bg-white p-[8mm_6mm] print:p-[5mm_5mm] relative min-h-[297mm] box-border text-black flex flex-col justify-between mb-8 print:mb-0">
                    <div>
                        <!-- Header Code -->
                        <div class="header-code text-[9pt] text-black text-right mb-1 font-mono">FM-UDINUS-BM-05-03.01/R1</div>

                        <!-- Header Kop Udinus -->
                        <div class="flex border-b border-black pb-2 mb-2">
                            <img src="/image/logo.png" width="10%" height="10%" alt="Logo Udinus" class="shrink-0 object-contain max-h-[55px]" />
                            <div class="header text-center flex-1 ml-4">
                                <div class="header-title text-[11pt] font-bold text-black uppercase leading-tight">
                                    BERITA ACARA UJIAN {{ record.data_ujian.nama_matkul.toUpperCase() }}
                                </div>
                                <div class="header-subtitle text-[11pt] font-bold text-black leading-tight">
                                    PROGRAM STUDI {{ (record.data_ujian.prodi || 'TEKNIK INDUSTRI S-1').toUpperCase() }} FAKULTAS TEKNOLOGI CERDAS
                                </div>
                                <div class="header-subtitle text-[11pt] font-bold text-black leading-tight">
                                    UNIVERSITAS DIAN NUSWANTORO SEMARANG
                                </div>
                                <div class="header-address text-[10pt] text-black mt-1 leading-tight">
                                    Jl. Nakula I No. 5-11 Semarang 50131, Telp. (024) 8657-9476, Fax: (024) 3569-684
                                </div>
                            </div>
                        </div>

                        <!-- Info Section -->
                        <div class="info-section my-2 text-[10pt]">
                            <div class="info-row flex leading-snug">
                                <span class="info-label w-[140px] shrink-0">Nama Mahasiswa</span>
                                <span class="info-colon w-[15px]">:</span>
                                <span class="info-value flex-1 font-bold uppercase">{{ record.data_ujian.nama_mahasiswa }}</span>
                            </div>
                            <div class="info-row flex leading-snug">
                                <span class="info-label w-[140px] shrink-0">NIM</span>
                                <span class="info-colon w-[15px]">:</span>
                                <span class="info-value flex-1 font-mono">{{ record.data_ujian.npp_nim }}</span>
                            </div>
                            <div class="info-row flex leading-snug">
                                <span class="info-label w-[140px] shrink-0">Tempat/ Tgl. Lahir</span>
                                <span class="info-colon w-[15px]">:</span>
                                <span class="info-value flex-1 font-bold uppercase">{{ getTempatTanggalLahir(record.data_ujian) }}</span>
                            </div>
                            <div class="info-row flex leading-snug">
                                <span class="info-label w-[140px] shrink-0">Judul Proyek</span>
                                <span class="info-colon w-[15px]">:</span>
                                <span class="info-value flex-1">{{ record.data_ujian.judul_proyek }}</span>
                            </div>
                            <div class="info-row flex leading-snug font-semibold">
                                <span class="info-label w-[140px] shrink-0">Waktu Ujian</span>
                                <span class="info-colon w-[15px]">:</span>
                                <span class="info-value flex-1">{{ getHariIndonesia(record.data_ujian.tgl_ujian).toUpperCase() }} / {{ formatTanggalIndo(record.data_ujian.tgl_ujian) }}</span>
                            </div>
                        </div>

                        <!-- Rekap Penilai Table -->
                        <table class="w-full border-collapse my-2 text-[10pt] border border-black">
                            <thead>
                                <tr class="bg-white">
                                    <th class="border border-black py-1 px-2 text-center font-bold">Posisi</th>
                                    <th class="border border-black py-1 px-2 text-left font-bold">Nama Penguji/Pembimbing</th>
                                    <th class="border border-black py-1 px-2 text-center font-bold" style="width: 90px;">Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="p in record.rekap_nilai" :key="p.npp + '_' + p.role" class="capitalize">
                                    <td class="border border-black py-1 px-2 text-center">
                                        {{ getRoleLabel(p.role) }}
                                        <span v-if="record.skema_penilaian === 'combined_100'" class="text-[9pt] font-normal">
                                            ({{ p.role.toLowerCase() === 'pembimbing' ? (record.bobot_pembimbing ?? 0) : (record.bobot_penguji ?? 0) }}%)
                                        </span>
                                    </td>
                                    <td class="border border-black py-1 px-2 font-bold">{{ p.nama }}</td>
                                    <td class="border border-black py-1 px-2 text-center font-semibold">{{ Number(p.nilai).toFixed(2) }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Calculation Formula -->
                        <div class="text-[10pt] text-black my-1">
                            <div>Nilai Ujian Akhir</div>
                            <div class="font-semibold">
                                <template v-if="record.rumus_text">
                                    Nilai = {{ record.rumus_text }}
                                </template>
                                <template v-else>
                                    Nilai = ( {{ record.rekap_nilai.map((p) => Number(p.nilai).toFixed(1)).join(' + ') }} ) / {{ record.rumus_pembagi }} = {{ Number(record.nilai_akhir).toFixed(2) }}
                                </template>
                            </div>
                        </div>

                        <!-- Range Legend -->
                        <div class="score-legend p-2 bg-white border border-black text-[10pt] my-2">
                            <div class="legend-title font-bold mb-0.5">Range Nilai (D dan E dinyatakan TIDAK LULUS)</div>
                            <div class="text-[10pt]">
                                <strong>A:</strong> 85-100 &nbsp;&nbsp; <strong>AB:</strong> 80-84 &nbsp;&nbsp; <strong>B:</strong> 70-79 &nbsp;&nbsp;
                                <strong>BC:</strong> 65-69 &nbsp;&nbsp; <strong>C:</strong> 60-64 &nbsp;&nbsp; <strong>D:</strong> 50-59 &nbsp;&nbsp; <strong>E:</strong> 0-49
                            </div>
                        </div>

                        <!-- Status Decision -->
                        <div class="mb-2 text-[10pt]">
                            <div class="flex">
                                <span class="w-[80px] shrink-0">KEPUTUSAN</span>
                                <span>: <b class="uppercase font-bold">{{ record.status_lulus }}</b></span>
                            </div>
                        </div>

                        <!-- Catatan Ujian Section -->
                        <div class="notes-section my-2 text-[10pt]">
                            <div class="notes-title text-[11pt] font-bold mb-1">Catatan Ujian</div>
                            <div class="flex flex-col space-y-0.5">
                                <div v-for="p in record.rekap_nilai" :key="'note_' + p.npp" class="flex items-start">
                                    <span class="w-[100px] shrink-0 font-semibold">{{ getRoleLabel(p.role) }}</span>
                                    <span class="flex-1">: {{ p.catatan && p.catatan !== '-' ? p.catatan : '-' }}</span>
                                </div>
                                <div v-if="record.data_ujian.catatan_final" class="flex items-start">
                                    <span class="w-[100px] shrink-0 font-semibold">Catatan Final</span>
                                    <span class="flex-1">: {{ record.data_ujian.catatan_final }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Legal Statement & Date -->
                        <div class="text-[10pt] text-justify my-1">
                            Berita Acara ini dibuat dengan sebenarnya, dan jika dikemudian hari ditemukan adanya kesalahan,
                            maka akan dilakukan perubahan seperlunya.
                        </div>
                    </div>

                    <!-- Combined Signatures Wrapper Block (Anti-Cut) -->
                    <div class="signature-block pt-1">
                        <!-- Examiners Signature Section -->
                        <div class="text-center text-[10pt] text-black my-1">
                            Semarang, {{ formatTanggalIndo(record.data_ujian.tgl_ujian) }}
                        </div>
                        <div class="signature-section flex justify-between flex-wrap">
                            <template v-for="p in getSortedForSignature(record.rekap_nilai)" :key="'ttd_' + p.npp">
                                <div
                                    v-if="['ketua', 'penguji 1', 'penguji 2'].includes(p.role.toLowerCase().trim())"
                                    class="signature-box text-center flex-1 min-w-[180px] m-1"
                                >
                                    <div class="capitalize font-semibold mb-1 text-[10pt]">
                                        {{ getRoleLabel(p.role) }}
                                    </div>
                                    <div class="h-[45px] my-1 flex items-center justify-center">
                                        <img v-if="p.ttd" :src="p.ttd" alt="TTD Penilai" class="max-h-[60px] max-w-[110px] object-contain" />
                                        <div v-else class="h-[35px]"></div>
                                    </div>
                                    <div class="signature-name font-bold mt-1 text-[10pt]">{{ p.nama }}</div>
                                    <div class="signature-npp text-[10pt]">NPP. {{ p.npp }}</div>
                                </div>
                            </template>
                        </div>

                        <!-- Dekan Signature Section -->
                        <div class="dekan-signature text-center mt-3 text-[10pt] break-inside-avoid print:break-inside-avoid">
                            <div class="mb-1">Mengetahui</div>
                            <div class="font-bold mb-0.5">Dekan Fakultas Teknologi Cerdas</div>
                            <div class="mb-0.5">Universitas Dian Nuswantoro</div>
                            <div class="h-[50px] my-1 flex items-center justify-center">
                                <img
                                    v-if="props.ttd_dekan?.ttd_digital"
                                    :src="props.ttd_dekan.ttd_digital"
                                    alt="Tanda Tangan Dekan"
                                    class="max-h-[65px] max-w-[110px] object-contain"
                                />
                                <img
                                    v-else
                                    src="/image/ttd_dekan.png"
                                    alt="Tanda Tangan Dekan"
                                    class="max-h-[65px] max-w-[110px] object-contain"
                                />
                            </div>
                            <div class="signature-name font-bold mt-1 text-[10pt]">Prof. Ir. Heru Agus Santoso, Ph.D., IPM., ASEAN Eng.</div>
                            <div class="signature-npp text-[10pt]">NPP. 0686.11.1998.165</div>
                        </div>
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
        background: white !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .container {
        box-shadow: none !important;
        max-width: 100% !important;
        width: 100% !important;
    }

    .page {
        box-sizing: border-box !important;
        width: 210mm !important;
        min-height: 297mm !important;
        height: auto !important;
        max-height: none !important;
        padding: 5mm 5mm !important;
        margin: 0 !important;
        overflow: visible !important;
        page-break-after: always !important;
        break-after: page !important;
    }

    tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    thead {
        display: table-header-group !important;
    }

    .signature-section,
    .signature-box,
    .ttd-container,
    .dekan-signature,
    .notes-section,
    .score-legend {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    th,
    td {
        background: white !important;
        color: #000 !important;
        border: 1px solid #000 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .score-legend {
        background: white !important;
        border: 1px solid #000 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

@page {
    size: A4 portrait;
    margin: 0;
}

.page {
    box-sizing: border-box;
    width: 210mm;
    min-height: 297mm;
    height: auto;
    padding: 8mm 6mm;
    background: white;
    position: relative;
    overflow: visible;
    font-family: 'Calibri', Times, serif;
}
</style>
