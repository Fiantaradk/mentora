<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Printer, X } from '@lucide/vue';

interface FormMbkmProps {
    id: number;
    nim: string;
    nama: string;
    prodi: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    dosen_wali_name?: string;
    dosen_wali_npp?: string;
    dosen_wali_ttd?: string;
    pembimbing_name?: string;
    pembimbing_npp?: string;
    pembimbing_ttd?: string;
    status: string;
    created_at: string;
    updated_at?: string;
    periode_label: string;
}

const props = defineProps<{
    form_mbkm: FormMbkmProps;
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

// Prefer Dosen Pembimbing if assigned, otherwise Dosen Wali
const dosenNama = props.form_mbkm.pembimbing_name && props.form_mbkm.pembimbing_name !== '-'
    ? props.form_mbkm.pembimbing_name
    : (props.form_mbkm.dosen_wali_name && props.form_mbkm.dosen_wali_name !== '-' ? props.form_mbkm.dosen_wali_name : '');

const dosenNpp = props.form_mbkm.pembimbing_npp && props.form_mbkm.pembimbing_npp !== '-'
    ? props.form_mbkm.pembimbing_npp
    : (props.form_mbkm.dosen_wali_npp && props.form_mbkm.dosen_wali_npp !== '-' ? props.form_mbkm.dosen_wali_npp : '');

const dosenTtd = props.form_mbkm.pembimbing_ttd
    ? props.form_mbkm.pembimbing_ttd
    : (props.form_mbkm.dosen_wali_ttd ? props.form_mbkm.dosen_wali_ttd : '');

const printDate = props.form_mbkm.updated_at && props.form_mbkm.updated_at !== '-'
    ? props.form_mbkm.updated_at
    : props.form_mbkm.created_at;
</script>

<template>
    <Head :title="`Formulir Rekomendasi MBKM - ${form_mbkm.nama}`" />

    <div class="min-h-screen bg-neutral-800 p-0 sm:p-6 print:bg-white print:p-0 flex flex-col items-center">
        <!-- Floating Actions Toolbar (Hidden on print) -->
        <div class="no-print fixed top-5 right-5 z-50 flex items-center gap-2 bg-slate-900/90 backdrop-blur-md text-white p-2.5 rounded-xl shadow-2xl border border-slate-700">
            <button
                @click="handlePrint"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors cursor-pointer shadow-md"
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
        <div class="paper-container bg-white text-black font-serif shadow-2xl relative print:shadow-none print:w-full print:p-0">
            
            <!-- HEADER TABLE KOP RESMI -->
            <table class="w-full border-2 border-black border-collapse text-black mb-10">
                <tbody>
                    <tr>
                        <!-- Left Cell: Logo UDINUS -->
                        <td class="w-1/4 border border-black p-3 text-center align-middle">
                            <div class="flex flex-col items-center justify-center">
                                <img src="/image/logo.png" alt="Logo UDINUS" class="h-20 w-auto object-contain" />
                            </div>
                        </td>
                        <!-- Right Cell: Title & Document Metadata -->
                        <td class="w-3/4 border border-black p-0 align-top">
                            <div class="p-3.5 text-center border-b border-black">
                                <h1 class="text-base font-bold tracking-wide uppercase leading-tight">
                                    FORMULIR REKOMENDASI PEMBIMBING AKADEMIK
                                </h1>
                                <h2 class="text-base font-bold tracking-wide uppercase leading-tight mt-1">
                                    PROGRAM MAGANG BERDAMPAK
                                </h2>
                            </div>
                            <table class="w-full border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-black font-normal">
                                        <th class="border-r border-black p-1.5 font-normal text-center w-1/4">Tanggal Terbit</th>
                                        <th class="border-r border-black p-1.5 font-normal text-center w-1/4">Halaman</th>
                                        <th class="border-r border-black p-1.5 font-normal text-center w-1/4">No. Dokumen</th>
                                        <th class="p-1.5 font-normal text-center w-1/4">Revisi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="border-r border-black p-1.5 text-center">22 JULI 2021</td>
                                        <td class="border-r border-black p-1.5 text-center">1/1</td>
                                        <td class="border-r border-black p-1.5 text-center">FM-UDINUS-MBKM-04</td>
                                        <td class="p-1.5 text-center">00</td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- BODY SURAT -->
            <div class="space-y-6 text-sm text-black leading-relaxed font-serif px-1">
                <!-- Section 1: Identitas Dosen -->
                <div>
                    <p class="mb-3">Yang bertandatangan di bawah ini</p>
                    <table class="w-full text-sm font-serif border-separate border-spacing-y-2">
                        <tbody>
                            <tr>
                                <td class="w-44 align-top">Nama</td>
                                <td class="w-4 align-top">:</td>
                                <td class="align-top font-normal">
                                    <template v-if="dosenNama">
                                        {{ dosenNama }}
                                    </template>
                                    <template v-else>
                                        <span class="tracking-widest">.....................................................................................</span>
                                    </template>
                                </td>
                            </tr>
                            <tr>
                                <td class="w-44 align-top">NPP/NIDN</td>
                                <td class="w-4 align-top">:</td>
                                <td class="align-top font-normal">
                                    <template v-if="dosenNpp">
                                        {{ dosenNpp }}
                                    </template>
                                    <template v-else>
                                        <span class="tracking-widest">....................................................................................</span>
                                    </template>
                                </td>
                            </tr>
                            <tr>
                                <td class="w-44 align-top">Prodi/Fakultas</td>
                                <td class="w-4 align-top">:</td>
                                <td class="align-top font-normal">
                                    <template v-if="form_mbkm.prodi">
                                        {{ form_mbkm.prodi }}/Fakultas Teknologi Cerdas
                                    </template>
                                    <template v-else>
                                        <span class="tracking-widest">........................................./.........................................</span>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Section 2: Identitas Mahasiswa -->
                <div class="pt-2">
                    <p class="mb-3">Memberikan rekomendasi bimbingan akademik saya</p>
                    <table class="w-full text-sm font-serif border-separate border-spacing-y-2">
                        <tbody>
                            <tr>
                                <td class="w-44 align-top">Nama Mahasiswa</td>
                                <td class="w-4 align-top">:</td>
                                <td class="align-top font-normal">
                                    <template v-if="form_mbkm.nama">
                                        {{ form_mbkm.nama }}
                                    </template>
                                    <template v-else>
                                        <span class="tracking-widest">....................................................................................</span>
                                    </template>
                                </td>
                            </tr>
                            <tr>
                                <td class="w-44 align-top">NIM</td>
                                <td class="w-4 align-top">:</td>
                                <td class="align-top font-normal">
                                    <template v-if="form_mbkm.nim">
                                        {{ form_mbkm.nim }}
                                    </template>
                                    <template v-else>
                                        <span class="tracking-widest">........................................................................................</span>
                                    </template>
                                </td>
                            </tr>
                            <tr>
                                <td class="w-44 align-top">Prodi/ Fakultas</td>
                                <td class="w-4 align-top">:</td>
                                <td class="align-top font-normal">
                                    <template v-if="form_mbkm.prodi">
                                        {{ form_mbkm.prodi }}/ Fakultas Teknologi Cerdas
                                    </template>
                                    <template v-else>
                                        <span class="tracking-widest">........................................./................................................</span>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Section 3: Keterangan Program Magang Berdampak -->
                <div class="pt-4">
                    <p class="leading-loose">
                        Untuk mengikuti program Magang Berdampak di <span v-if="form_mbkm.nama_perusahaan && form_mbkm.nama_perusahaan !== '-'" class="font-normal  px-0">{{ form_mbkm.nama_perusahaan }}</span><span v-else class="tracking-widest">..........................</span>
                       <span v-if="form_mbkm.alamat_perusahaan && form_mbkm.alamat_perusahaan !== '-'" class="font-normal  px-1">{{ form_mbkm.alamat_perusahaan }}</span><span v-else class="tracking-widest">.................................</span>
                    </p>
                </div>
            </div>

            <!-- TANDA TANGAN DOSEN -->
            <div class="mt-24 flex justify-end px-2">
                <div class="w-80 text-center text-sm font-serif space-y-1">
                    <p>Semarang, <span v-if="printDate" class="font-normal">{{ printDate }}</span><span v-else class="tracking-wider">............................</span></p>
                    <p class="font-normal mt-1">Dosen Pembimbing Akademik</p>
                    
                    <div class="h-28 flex items-center justify-center">
                        <img v-if="dosenTtd" :src="dosenTtd" alt="Tanda Tangan Dosen" class="max-h-24 max-w-full object-contain" />
                    </div>

                    <div>
                        <p class="font-normal inline-block pb-0.5 border-b border-black min-w-[220px]">
                            <template v-if="dosenNama">
                                {{ dosenNama }}
                            </template>
                            <template v-else>
                                <span class="tracking-widest">........................................................</span>
                            </template>
                        </p>
                    </div>
                    <div>
                        <p class="text-sm pt-1">
                            NPP<span class="inline-block w-2"></span><template v-if="dosenNpp">{{ dosenNpp }}</template><template v-else><span class="tracking-widest">.................................................</span></template>
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
.paper-container,
.paper-container * {
    font-family: 'Times New Roman', Times, serif !important;
}

.paper-container {
    width: 210mm;
    min-height: 297mm;
    padding: 20mm 20mm 20mm;
    box-sizing: border-box;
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
        padding: 15mm 15mm !important;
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
    @page {
        size: A4 portrait;
        margin: 0;
    }
}
</style>
