<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Printer, X } from '@lucide/vue';

interface TimPengujiItem {
    dosen_id: number;
    name: string;
    npp_nim?: string;
    peran: string;
}

interface RekapScheduleItem {
    id: string;
    raw_id: number;
    type: 'ujian' | 'kelayakan';
    type_label: string;
    kelompok_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    periode_label?: string;
    is_active_periode?: boolean;
    judul_proyek: string;
    anggota_str: string;
    tanggal_ujian: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    status_final: string;
    tim_penguji: TimPengujiItem[];
}

interface KoordinatorInfo {
    name: string;
    npp_nim: string;
}

const props = defineProps<{
    schedules_ujian: RekapScheduleItem[];
    schedules_kelayakan: RekapScheduleItem[];
    koordinator_info: KoordinatorInfo;
    page_title?: string;
    is_admin?: boolean;
    prodi?: string;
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

function formatPeranLabel(peran: string) {
    if (!peran) return '';
    if (peran === 'ketua') return 'Ketua Penguji';
    if (peran === 'pembimbing') return 'Pembimbing';
    return peran.split(' ').map((w) => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
}

function formatStatusHasil(status: string) {
    const s = (status || '').toLowerCase();
    if (s === 'layak' || s === 'lulus') return 'LULUS / LAYAK';
    if (s === 'tidak_layak' || s === 'tidak_lulus') return 'TIDAK LAYAK';
    return 'TERJADWAL';
}

const todayFormatted = formatTanggalIndo(new Date().toISOString().slice(0, 10));
</script>

<template>
    <Head title="Cetak Rekap Jadwal Ujian & Uji Kelayakan" />

    <div class="min-h-screen bg-slate-800 p-0 sm:p-6 print:bg-white print:p-0 flex flex-col items-center">
        <!-- Floating Actions Toolbar (Hidden on print) -->
        <div class="no-print fixed top-5 right-5 z-50 flex items-center gap-2 bg-slate-900/90 backdrop-blur-md text-white p-2.5 rounded-xl shadow-2xl border border-slate-700">
            <button
                @click="handlePrint"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition-colors cursor-pointer shadow-md"
            >
                <Printer class="w-4 h-4" />
                <span>Cetak PDF</span>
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
            <!-- HALAMAN 1: REKAPITULASI JADWAL UJI KELAYAKAN -->
            <div v-if="props.schedules_kelayakan.length > 0" class="page bg-white p-[10mm_6mm] mb-8 print:mb-0 relative min-h-[297mm] box-border text-black">
                <!-- Header Code & Kop -->
                <div class="header-code text-[9pt] font-mono text-right mb-2"></div>
                <div class="flex border-b border-black pb-2.5 mb-4">
                    <img src="/image/logo.png" width="12%" height="12%" alt="Logo Udinus" class="shrink-0 object-contain" />
                    <div class="text-center flex-1 ml-0">
                        <div class="text-[12pt] font-bold uppercase">REKAPITULASI JADWAL UJI KELAYAKAN</div>
                        <div class="text-[11pt] font-bold">PROGRAM STUDI {{ (props.prodi || 'TEKNIK INDUSTRI S-1').toUpperCase() }} FAKULTAS TEKNOLOGI CERDAS</div>
                        <div class="text-[11pt] font-bold">UNIVERSITAS DIAN NUSWANTORO SEMARANG</div>
                        <div class="text-[9pt] mt-1">Jl. Nakula I No. 5-11 Semarang 50131, Telp. (024) 8657-9476</div>
                    </div>
                </div>

                <div class="text-[10pt] mb-3 flex justify-between">
                    <div><strong>Tanggal Cetak:</strong> {{ todayFormatted }}</div>
                    <div><strong>Total Data:</strong> {{ props.schedules_kelayakan.length }} Jadwal Uji Kelayakan</div>
                </div>

                <!-- Table -->
                <table class="w-full border-collapse text-[10pt] border border-black mb-6">
                    <thead>
                        <tr class="bg-white">
                            <th class="border border-black p-1.5 text-center font-bold" style="width: 30px;">No.</th>
                            <th class="border border-black p-1.5 text-center font-bold" style="width: 100px;">Tanggal & Waktu</th>
                            <th class="border border-black p-1.5 text-left font-bold" style="width: 130px;">Kelompok & Matkul</th>
                            <th class="border border-black p-1.5 text-left font-bold">Judul & Mahasiswa</th>
                            <th class="border border-black p-1.5 text-center font-bold" style="width: 75px;">Ruang</th>
                            <th class="border border-black p-1.5 text-left font-bold">Tim Penguji</th>
                            <th class="border border-black p-1.5 text-center font-bold" style="width: 85px;">Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, idx) in props.schedules_kelayakan" :key="item.id">
                            <td class="border border-black p-1.5 text-center align-top">{{ idx + 1 }}</td>
                            <td class="border border-black p-1.5 align-top whitespace-nowrap">
                                <div>{{ formatTanggalIndo(item.tanggal_ujian) }}</div>
                                <div class="text-[9pt] text-slate-700">{{ item.jam_mulai }} - {{ item.jam_selesai }}</div>
                            </td>
                            <td class="border border-black p-1.5 align-top">
                                <div class="font-bold">{{ item.nama_kelompok }}</div>
                                <div class="text-[9pt]">{{ item.matakuliah_nama }}</div>
                            </td>
                            <td class="border border-black p-1.5 align-top">
                                <div class="font-semibold">{{ item.judul_proyek }}</div>
                                <div class="text-[9pt] mt-0.5">{{ item.anggota_str }}</div>
                            </td>
                            <td class="border border-black p-1.5 text-center align-top font-semibold">{{ item.ruang }}</td>
                            <td class="border border-black p-1.5 align-top">
                                <div v-for="tp in item.tim_penguji" :key="tp.dosen_id" class="text-[9pt]">
                                    • {{ formatPeranLabel(tp.peran) }}: {{ tp.name }}
                                </div>
                            </td>
                            <td class="border border-black p-1.5 text-center align-top font-bold uppercase text-[9pt]">
                                {{ formatStatusHasil(item.status_final) }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Signature Koordinator -->
                <div class="ttd-section float-right text-left mt-4 w-[220px]">
                    <div>Semarang, {{ todayFormatted }}</div>
                    <div class="font-bold mt-1">Koordinator Uji Kelayakan</div>
                    <div class="h-[60px]"></div>
                    <div class="font-bold underline">{{ props.koordinator_info.name }}</div>
                    <div class="text-[10pt]">NPP. {{ props.koordinator_info.npp_nim }}</div>
                </div>

                <div class="page-break"></div>
            </div>

            <!-- HALAMAN 2: REKAPITULASI JADWAL UJIAN FINAL / KP / MBKM -->
            <div v-if="props.schedules_ujian.length > 0" class="page bg-white p-[10mm_6mm] relative min-h-[297mm] box-border text-black">
                <!-- Header Code & Kop -->
                <div class="header-code text-[9pt] font-mono text-right mb-2">FM-UDINUS-BM-05-03.01/R1</div>
                <div class="flex border-b border-black pb-2.5 mb-4">
                    <img src="/image/logo.png" width="12%" height="12%" alt="Logo Udinus" class="shrink-0 object-contain" />
                    <div class="text-center flex-1 ml-4">
                        <div class="text-[12pt] font-bold uppercase">REKAPITULASI JADWAL UJIAN FINAL / KP / MBKM</div>
                        <div class="text-[11pt] font-bold">PROGRAM STUDI {{ (props.prodi || 'TEKNIK INDUSTRI S-1').toUpperCase() }} FAKULTAS TEKNOLOGI CERDAS</div>
                        <div class="text-[11pt] font-bold">UNIVERSITAS DIAN NUSWANTORO SEMARANG</div>
                        <div class="text-[9pt] mt-1">Jl. Nakula I No. 5-11 Semarang 50131, Telp. (024) 8657-9476</div>
                    </div>
                </div>

                <div class="text-[10pt] mb-3 flex justify-between">
                    <div><strong>Tanggal Cetak:</strong> {{ todayFormatted }}</div>
                    <div><strong>Total Data:</strong> {{ props.schedules_ujian.length }} Jadwal Ujian Final</div>
                </div>

                <!-- Table -->
                <table class="w-full border-collapse text-[10pt] border border-black mb-6">
                    <thead>
                        <tr class="bg-white">
                            <th class="border border-black p-1.5 text-center font-bold" style="width: 30px;">No.</th>
                            <th class="border border-black p-1.5 text-center font-bold" style="width: 100px;">Tanggal & Waktu</th>
                            <th class="border border-black p-1.5 text-left font-bold" style="width: 130px;">Kelompok & Matkul</th>
                            <th class="border border-black p-1.5 text-left font-bold">Judul & Mahasiswa</th>
                            <th class="border border-black p-1.5 text-center font-bold" style="width: 75px;">Ruang</th>
                            <th class="border border-black p-1.5 text-left font-bold">Tim Penguji</th>
                            <th class="border border-black p-1.5 text-center font-bold" style="width: 85px;">Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, idx) in props.schedules_ujian" :key="item.id">
                            <td class="border border-black p-1.5 text-center align-top">{{ idx + 1 }}</td>
                            <td class="border border-black p-1.5 align-top whitespace-nowrap">
                                <div>{{ formatTanggalIndo(item.tanggal_ujian) }}</div>
                                <div class="text-[9pt] text-slate-700">{{ item.jam_mulai }} - {{ item.jam_selesai }}</div>
                            </td>
                            <td class="border border-black p-1.5 align-top">
                                <div class="font-bold">{{ item.nama_kelompok }}</div>
                                <div class="text-[9pt]">{{ item.matakuliah_nama }}</div>
                            </td>
                            <td class="border border-black p-1.5 align-top">
                                <div class="font-semibold">{{ item.judul_proyek }}</div>
                                <div class="text-[9pt] mt-0.5">{{ item.anggota_str }}</div>
                            </td>
                            <td class="border border-black p-1.5 text-center align-top font-semibold">{{ item.ruang }}</td>
                            <td class="border border-black p-1.5 align-top">
                                <div v-for="tp in item.tim_penguji" :key="tp.dosen_id" class="text-[9pt]">
                                    • {{ formatPeranLabel(tp.peran) }}: {{ tp.name }}
                                </div>
                            </td>
                            <td class="border border-black p-1.5 text-center align-top font-bold uppercase text-[9pt]">
                                {{ formatStatusHasil(item.status_final) }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Signature Koordinator -->
                <div class="ttd-section float-right text-left mt-4 w-[220px]">
                    <div>Semarang, {{ todayFormatted }}</div>
                    <div class="font-bold mt-1">Koordinator Penjadwalan Ujian</div>
                    <div class="h-[60px]"></div>
                    <div class="font-bold underline">{{ props.koordinator_info.name }}</div>
                    <div class="text-[10pt]">NPP. {{ props.koordinator_info.npp_nim }}</div>
                </div>
            </div>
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
        padding: 7mm 6mm !important;
        margin: 0 !important;
        overflow: hidden !important;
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

    .ttd-section {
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

    .page-break {
        page-break-after: always !important;
        break-after: page !important;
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
    padding: 7mm 6mm;
    background: white;
    position: relative;
    font-family: 'Calibri', Times, serif;
}
</style>
