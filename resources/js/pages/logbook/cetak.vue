<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Printer, ArrowLeft } from '@lucide/vue';

interface LogbookEntry {
    no: number;
    tanggal: string;
    materi: string;
    keterangan: string;
    catatan_dosen: string;
    status: string;
}

interface PrintData {
    institution_header: {
        line1: string;
        line2: string;
    };
    title: string;
    subtitle: string;
    kode_form?: string | null;
    student: {
        name: string;
        nim: string;
        prodi?: string;
        judul_proyek: string;
    };
    dosen: {
        name: string;
        npp_nim: string;
        signature_url: string | null;
    };
    entries: LogbookEntry[];
    print_date: string;
}

const props = defineProps<PrintData>();

const isKerjaPraktik = computed(() => {
    if (props.kode_form) return true;
    const subtitle = props.subtitle?.toLowerCase() || '';
    return subtitle.includes('kerja praktek') || subtitle.includes('kerja praktik') || subtitle.includes('kp');
});

defineOptions({
    layout: undefined,
});

const handlePrint = () => {
    window.print();
};

const handleBack = () => {
    window.history.back();
};
</script>

<template>
    <Head :title="props.title" />

    <div class="min-h-screen bg-slate-100 p-4 sm:p-8 print:bg-white print:p-0 font-serif">
        <!-- Floating Actions Toolbar (hidden in print) -->
        <div class="no-print max-w-4xl mx-auto mb-6 flex items-center justify-between bg-white p-4 rounded-xl shadow-md border border-slate-200">
            <button
                @click="handleBack"
                class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer"
            >
                <ArrowLeft class="w-4 h-4" />
                Kembali
            </button>
            <div class="flex items-center gap-3">
                <span class="text-xs text-slate-500 hidden sm:inline">Siap untuk dicetak atau disimpan sebagai PDF</span>
                <button
                    @click="handlePrint"
                    class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition-colors cursor-pointer"
                >
                    <Printer class="w-4 h-4" />
                    Cetak / Print PDF
                </button>
            </div>
        </div>

        <!-- Printable Document Area -->
        <div class="max-w-4xl mx-auto bg-white p-8 sm:p-12 shadow-lg print:shadow-none print:p-0 border border-slate-200 print:border-none text-black">
            <!-- Header Institution & Kode Form -->
            <div class="flex items-start justify-between">
                <div class="text-left font-bold text-xl tracking-tight font-serif uppercase">
                    <div>{{ props.institution_header.line1 }}</div>
                    <div>{{ props.institution_header.line2 }}</div>
                </div>
                <div
                    v-if="props.kode_form || isKerjaPraktik"
                    class="border-2 border-black px-4 py-1 text-base sm:text-lg font-bold tracking-wider font-serif uppercase text-center"
                >
                    {{ props.kode_form || 'KP-B3' }}
                </div>
            </div>

            <!-- Double Horizontal Rule -->
            <div class="my-4 border-t-2 border-black"></div>

            <!-- Title -->
            <div class="text-center my-6">
                <h1 class="font-bold text-lg sm:text-xl uppercase tracking-wider font-serif">
                    {{ props.title }}
                </h1>
                <h1 class="font-bold text-md sm:text-lg uppercase tracking-wider font-serif">
                    {{ props.subtitle }}
                </h1>
            </div>

            <!-- Student Metadata -->
            <div class="my-6 text-sm font-serif">
                <table class="w-full border-collapse ">
                    <tbody>
                        <tr>
                            <td class="w-36 py-1 font-bold align-top">NAMA</td>
                            <td class="w-4 py-1 align-top">:</td>
                            <td class="py-1 uppercase font-semibold align-top">{{ props.student.name }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 font-bold align-top">NIM</td>
                            <td class="py-1 align-top">:</td>
                            <td class="py-1 align-top">{{ props.student.nim }}</td>
                        </tr>
                        <tr v-if="props.student.prodi">
                            <td class="py-1 font-bold align-top">PROGRAM STUDI</td>
                            <td class="py-1 align-top">:</td>
                            <td class="py-1 uppercase align-top">{{ props.student.prodi }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 font-bold align-top">JUDUL PROYEK</td>
                            <td class="py-1 align-top">:</td>
                            <td class="py-1 uppercase align-top">{{ props.student.judul_proyek }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Table Logbook -->
            <div class="my-6">
                <table class="w-full border-collapse border border-black text-sm font-serif">
                    <thead>
                        <tr class="bg-gray-200 print:bg-gray-200">
                            <th class="border border-black px-2 py-2 text-center font-bold w-12">No.</th>
                            <th class="border border-black px-3 py-2 text-center font-bold w-28">Tanggal</th>
                            <th class="border border-black px-3 py-2 text-center font-bold w-48">Materi / Pokok Pembahasan</th>
                            <th class="border border-black px-3 py-2 text-center font-bold">Keterangan</th>
                            <th class="border border-black px-3 py-2 text-center font-bold">Catatan Dosen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="entry in props.entries" :key="entry.no">
                            <td class="border border-black px-2 py-2.5 text-center align-top">{{ entry.no }}</td>
                            <td class="border border-black px-3 py-2.5 text-center align-top whitespace-nowrap">{{ entry.tanggal }}</td>
                            <td class="border border-black px-3 py-2.5 align-top font-semibold">{{ entry.materi }}</td>
                            <td class="border border-black px-3 py-2.5 align-top whitespace-pre-wrap">{{ entry.keterangan }}</td>
                            <td class="border border-black px-3 py-2.5 align-top whitespace-pre-wrap">{{ entry.catatan_dosen }}</td>
                        </tr>
                        <tr v-if="props.entries.length === 0">
                            <td colspan="5" class="border border-black px-3 py-4 text-center text-slate-500 italic">
                                Belum ada riwayat bimbingan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Digital Signature Section (Bottom Right) -->
            <div class="mt-12 flex justify-end font-serif text-sm">
                <div class="w-72 text-left">
                    <p class="mb-1">Semarang, {{ props.print_date }}</p>
                    <p class="mb-2">Dosen Pembimbing,</p>

                    <!-- Digital Signature Container -->
                    <div class="h-24 flex items-center justify-start my-2">
                        <img
                            v-if="props.dosen.signature_url"
                            :src="props.dosen.signature_url"
                            alt="Tanda Tangan Digital Dosen"
                            class="max-h-20 max-w-full object-contain"
                        />
                        <div v-else class="h-20 w-44 border border-dashed border-gray-300 rounded flex items-center justify-center text-xs text-gray-400 italic print:border-none">
                            (Tanda Tangan Digital)
                        </div>
                    </div>

                    <p class="font-bold underline uppercase">{{ props.dosen.name }}</p>
                    <p class="text-xs text-gray-800">NPP: {{ props.dosen.npp_nim }}</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.font-serif,
.font-serif * {
    font-family: 'Times New Roman', Times, serif !important;
}

@media print {
    .no-print {
        display: none !important;
    }
    body,
    body *,
    .font-serif,
    .font-serif * {
        background-color: white !important;
        color: black !important;
        font-family: 'Times New Roman', Times, serif !important;
    }
    @page {
        size: A4 portrait;
        margin: 1.5cm;
    }
}
</style>
