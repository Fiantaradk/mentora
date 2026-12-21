<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Printer, X } from '@lucide/vue';

interface PengajuanProps {
    id: number;
    nama_mahasiswa: string;
    nim_mahasiswa: string;
    prodi?: string;
    nama_perusahaan: string;
    tgl_mulai_aktual: string | null;
    tgl_selesai_aktual: string | null;
    rencana_tgl_mulai: string | null;
    rencana_tgl_selesai: string | null;
}

interface KpA2Item {
    id: number;
    nama_mk: string;
    kelompok: string;
    nama_dosen: string;
}

interface SignaturesProps {
    ttd_koordinator?: string | null;
    ttd_mhs?: string | null;
}

const props = defineProps<{
    pengajuan: PengajuanProps;
    kp_a2_list: KpA2Item[];
    koordinator_name?: string;
    signatures?: SignaturesProps;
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

function formatDate(dateStr: string | null): string {
    if (!dateStr) return '___________';
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) return dateStr;
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(date);
}

const todayFormatted = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

const tglMulai = props.pengajuan.tgl_mulai_aktual || props.pengajuan.rencana_tgl_mulai;
const tglSelesai = props.pengajuan.tgl_selesai_aktual || props.pengajuan.rencana_tgl_selesai;
</script>

<template>
    <Head :title="`KP-A2 - Surat Keterangan Izin Perkuliahan - ${pengajuan.nama_mahasiswa}`" />

    <div class="min-h-screen bg-neutral-800 p-0 sm:p-6 print:bg-white print:p-0 flex flex-col items-center">
        <!-- Floating Actions Toolbar (Hidden on print) -->
        <div class="no-print fixed top-5 right-5 z-50 flex items-center gap-2 bg-slate-900/90 backdrop-blur-md text-white p-2.5 rounded-xl shadow-2xl border border-slate-700">
            <button
                @click="handlePrint"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-primary text-primary-foreground hover:bg-primary/90 rounded-lg transition-colors cursor-pointer shadow-md"
            >
                <Printer class="w-4 h-4" />
                <span>Cetak / Print</span>
            </button>
            <button
                @click="handleClose"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-slate-700 hover:bg-slate-600 text-white rounded-lg transition-colors cursor-pointer"
            >
                <X class="w-4 h-4" />
                <span>Tutup</span>
            </button>
        </div>

        <!-- PAPER CONTAINER -->
        <div class="paper-container bg-white text-black font-serif shadow-2xl">
            <!-- HEADER (Flexbox: Left logo & text, Right KP-A2 badge) -->
            <div class="header-kop flex items-center justify-between pb-1">
                <div class="flex items-center gap-3">
                    <div class="w-16 h-16 shrink-0">
                        <img src="/image/logo.png" alt="Logo UDINUS" class="w-full h-full object-contain" />
                    </div>
                    <div class="kop-text">
                        <div class="text-xs font-bold leading-tight tracking-wide">PROGRAM STUDI {{ (pengajuan.prodi || 'TEKNIK INDUSTRI S-1').toUpperCase() }}</div>
                        <div class="text-base font-bold leading-tight tracking-wider">FAKULTAS TEKNOLOGI CERDAS</div>
                        <div class="text-xs font-bold leading-snug">UNIVERSITAS DIAN NUSWANTORO</div>
                    </div>
                </div>
                <div class="kode-form border-2 border-black px-3 py-0.5 text-sm font-bold tracking-wider self-start mt-1">
                    KP-A2
                </div>
            </div>

            <!-- Double Divider Line Kop Surat -->
            <div class="border-t-2 border-b border-black h-1 my-2"></div>

            <!-- JUDUL -->
            <div class="judul text-center font-bold text-sm underline mb-3 tracking-wide">
                SURAT KETERANGAN IZIN PERKULIAHAN
            </div>

            <!-- INTRO -->
            <p class="intro text-xs mb-2.5 leading-relaxed">Menerangkan bahwa mahasiswa di bawah ini sedang melaksanakan tugas Kerja Praktek :</p>

            <!-- FIELD DETAILS -->
            <div class="space-y-1 text-xs mb-3">
                <div class="flex items-baseline">
                    <span class="w-36 shrink-0 font-medium">Nama</span>
                    <span class="w-3 text-center">:</span>
                    <span class="flex-1 font-semibold uppercase px-1">{{ pengajuan.nama_mahasiswa }}</span>
                </div>
                <div class="flex items-baseline">
                    <span class="w-36 shrink-0 font-medium">NIM</span>
                    <span class="w-3 text-center">:</span>
                    <span class="flex-1 font-semibold px-1">{{ pengajuan.nim_mahasiswa }}</span>
                </div>
                <div class="flex items-baseline">
                    <span class="w-36 shrink-0 font-medium">Program Studi</span>
                    <span class="w-3 text-center">:</span>
                    <span class="flex-1 font-semibold px-1">{{ pengajuan.prodi || 'Teknik Industri S-1' }}</span>
                </div>
                <div class="flex items-baseline">
                    <span class="w-36 shrink-0 font-medium">Lokasi Kerja Praktek</span>
                    <span class="w-3 text-center">:</span>
                    <span class="flex-1 font-semibold px-1">{{ pengajuan.nama_perusahaan }}</span>
                </div>
                <div class="flex items-baseline">
                    <span class="w-36 shrink-0 font-medium">Waktu Pelaksanaan</span>
                    <span class="w-3 text-center">:</span>
                    <span class="px-1 font-semibold">{{ formatDate(tglMulai) }}</span>
                    <span class="mx-2 font-normal">s/d</span>
                    <span class="px-1 font-semibold">{{ formatDate(tglSelesai) }}</span>
                </div>
            </div>

            <!-- KALIMAT MATA KULIAH -->
            <p class="text-xs mb-2 leading-relaxed">Ijin untuk tidak mengikuti perkuliahan pada mata kuliah berikut ini :</p>

            <!-- TABEL MATA KULIAH -->
            <table class="mk-tbl w-full border-collapse border border-black text-xs mb-3">
                <thead>
                    <tr class="bg-gray-100/50 print:bg-transparent">
                        <th class="border border-black p-1.5 w-[36px] text-center font-bold">No</th>
                        <th class="border border-black p-1.5 w-[42%] text-center font-bold">Nama Mata Kuliah</th>
                        <th class="border border-black p-1.5 w-[14%] text-center font-bold">Kelompok</th>
                        <th class="border border-black p-1.5 w-[40%] text-center font-bold">Dosen</th>
                    </tr>
                </thead>
                <tbody>
                    <template v-if="kp_a2_list && kp_a2_list.length > 0">
                        <tr v-for="(mk, idx) in kp_a2_list" :key="mk.id || idx">
                            <td class="border border-black p-1.5 text-center">{{ idx + 1 }}</td>
                            <td class="border border-black p-1.5 font-medium">{{ mk.nama_mk }}</td>
                            <td class="border border-black p-1.5 text-center font-semibold">{{ mk.kelompok }}</td>
                            <td class="border border-black p-1.5">{{ mk.nama_dosen }}</td>
                        </tr>
                    </template>
                    <template v-else>
                        <tr v-for="i in 8" :key="i">
                            <td class="border border-black p-1.5 text-center text-muted-foreground">{{ i }}</td>
                            <td class="border border-black p-1.5">&nbsp;</td>
                            <td class="border border-black p-1.5">&nbsp;</td>
                            <td class="border border-black p-1.5">&nbsp;</td>
                        </tr>
                    </template>
                </tbody>
            </table>

            <!-- CATATAN -->
            <p class="catatan text-[11px] mb-6 italic">*dilampiri Surat Keterangan sedang Kerja Praktek dari instansi/perusahaan.</p>

            <!-- TANDA TANGAN SECTION -->
            <div class="ttd-section flex justify-between text-xs mt-6">
                <div class="ttd-block w-5/12">
                    <p>Mengetahui,</p>
                    <p>Koordinator Kerja Praktek</p>
                    <div class="h-16 flex items-center justify-start">
                    </div>
                    <div class="font-bold underline">{{ koordinator_name || 'Safarudin Ramdhani, ST, M.T' }}</div>
                </div>
                <div class="ttd-block w-5/12 text-center">
                    <p>Semarang, {{ todayFormatted }}</p>
                    <p>Mahasiswa</p>
                    <div class="h-16 flex items-center justify-center">
                        <img v-if="signatures?.ttd_mhs" :src="signatures.ttd_mhs" alt="TTD Mahasiswa" class="max-h-14 max-w-[120px] object-contain" />
                    </div>
                    <div class="font-bold underline uppercase">
                        {{ pengajuan.nama_mahasiswa }}
                    </div>
                    <div class="text-[11px] font-normal">NIM. {{ pengajuan.nim_mahasiswa }}</div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.paper-container {
    width: 210mm;
    min-height: 297mm;
    padding: 15mm 20mm 20mm;
    box-sizing: border-box;
    font-family: 'Times New Roman', Times, serif !important;
}

.paper-container * {
    font-family: 'Times New Roman', Times, serif !important;
}

@media print {
    .no-print {
        display: none !important;
    }

    html, body {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .paper-container {
        width: 210mm !important;
        max-width: 210mm !important;
        min-height: auto !important;
        padding: 12mm 18mm 18mm !important;
        margin: 0 auto !important;
        box-shadow: none !important;
        box-sizing: border-box !important;
        page-break-after: avoid !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    tr, .ttd-section, .ttd-block {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}

@page {
    size: A4 portrait;
    margin: 0;
}
</style>
