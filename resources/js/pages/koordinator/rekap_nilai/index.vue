<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    Printer,
    Users,
    CheckCircle2,
    XCircle,
    GraduationCap,
    Clock,
    FileCheck2,
} from '@lucide/vue';

import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

if (typeof DataTable.use === 'function') {
    DataTable.use(DataTablesCore);
} else if ((DataTable as any).default?.use) {
    (DataTable as any).default.use(DataTablesCore);
}

interface PesertaItem {
    id: number;
    name: string;
    npp_nim: string;
    nilai_akhir: number | null;
    status: string | null;
}

interface PengujiItem {
    dosen_id: number;
    name: string;
    npp_nim: string;
    peran: string;
    has_submitted: boolean;
    submitted_count: number;
}

interface ScheduleItem {
    id: number;
    kelompok_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    judul_proyek: string;
    tanggal_ujian?: string | null;
    jam_mulai?: string | null;
    jam_selesai?: string | null;
    ruang?: string | null;
    status_final?: string | null;
    ketua_penguji_name: string;
    tim_penguji: PengujiItem[];
    total_penguji: number;
    submitted_penguji_count: number;
    progress_percent: number;
    nilai_akhir_kelompok: number | null;
    peserta_list: PesertaItem[];
}

const props = defineProps<{
    schedules?: ScheduleItem[];
}>();

const scheduleList = computed<ScheduleItem[]>(() => props.schedules || []);

const totalJadwal = computed(() => scheduleList.value.length);
const totalSelesai = computed(() => scheduleList.value.filter((s) => (s.progress_percent || 0) >= 100).length);
const totalPending = computed(() => totalJadwal.value - totalSelesai.value);
const totalMahasiswa = computed(() =>
    scheduleList.value.reduce((acc, curr) => acc + (curr.peserta_list?.length || 0), 0)
);

const selectedFilter = ref<'all' | 'selesai' | 'pending'>('all');

const filteredSchedules = computed(() => {
    if (selectedFilter.value === 'selesai') {
        return scheduleList.value.filter((s) => (s.progress_percent || 0) >= 100);
    }
    if (selectedFilter.value === 'pending') {
        return scheduleList.value.filter((s) => (s.progress_percent || 0) < 100);
    }
    return scheduleList.value;
});

// Modal State
const isPengujiModalOpen = ref(false);
const selectedSchedule = ref<ScheduleItem | null>(null);

function openPengujiModal(item: ScheduleItem) {
    selectedSchedule.value = item;
    isPengujiModalOpen.value = true;
}

function handleCetakKelompok(jadwalId: number) {
    window.open(`/koordinator/rekap-nilai/${jadwalId}/cetak`, '_blank');
}

function handleCetakIndividu(jadwalId: number, mahasiswaId: number) {
    window.open(`/koordinator/rekap-nilai/${jadwalId}/cetak?mahasiswa_id=${mahasiswaId}`, '_blank');
}

if (typeof window !== 'undefined') {
    (window as any).openPengujiModal = (id: number) => {
        const item = scheduleList.value.find((s) => s.id === id);
        if (item) openPengujiModal(item);
    };
    (window as any).handleCetakKelompok = (id: number) => handleCetakKelompok(id);
    (window as any).handleCetakIndividu = (id: number, mhsId: number) => handleCetakIndividu(id, mhsId);
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Koordinator',
                href: '#',
            },
            {
                title: 'Rekap Nilai Ujian',
                href: '/koordinator/rekap-nilai',
            },
        ],
    },
});

const columns = [
    {
        data: null,
        title: 'No',
        width: '45px',
        orderable: false,
        className: 'text-center text-muted-foreground font-mono text-xs',
        render: (data: any, type: any, row: any, meta: any) => meta.row + 1,
    },
    {
        data: null,
        title: 'Kelompok & Mata Kuliah',
        className: 'min-w-[200px] text-xs',
        render: (data: any, type: any, row: ScheduleItem) => {
            return `
                <div>
                    <div class="font-semibold text-foreground tracking-tight">${row.nama_kelompok}</div>
                    <div class="text-[11px] text-muted-foreground font-mono mt-0.5">${row.matakuliah_nama}</div>
                    <div class="text-[11px] text-muted-foreground line-clamp-1 italic mt-0.5">"${row.judul_proyek}"</div>
                </div>
            `;
        },
    },
    {
        data: null,
        title: 'Peserta & Cetak Individu',
        className: 'min-w-[180px] text-xs',
        render: (data: any, type: any, row: ScheduleItem) => {
            if (!row.peserta_list || row.peserta_list.length === 0) {
                return '<span class="text-muted-foreground text-xs italic">-</span>';
            }
            const listHtml = row.peserta_list.map((mhs) => `
                <div class="flex items-center justify-between text-xs py-1 border-b border-border/40 last:border-0">
                    <div class="flex flex-col">
                        <span class="font-medium text-foreground">${mhs.name}</span>
                        <span class="text-[10px] text-muted-foreground font-mono">${mhs.npp_nim}</span>
                    </div>
                    <button onclick="window.handleCetakIndividu(${row.id}, ${mhs.id})"
                        class="text-[11px] font-medium text-foreground hover:bg-muted px-2 py-0.5 rounded border border-input cursor-pointer"
                        title="Cetak Berita Acara ${mhs.name}">
                        Cetak
                    </button>
                </div>
            `).join('');

            return `<div class="space-y-0.5">${listHtml}</div>`;
        },
    },
    {
        data: null,
        title: 'Nilai Akhir',
        className: 'min-w-[130px] text-xs',
        render: (data: any, type: any, row: ScheduleItem) => {
            if (!row.peserta_list || row.peserta_list.length === 0) {
                return '<span class="text-xs text-muted-foreground">-</span>';
            }

            const scoresHtml = row.peserta_list.map((mhs) => {
                if (mhs.nilai_akhir !== null) {
                    const isLulus = mhs.nilai_akhir >= 60.0;
                    const statusBadge = isLulus
                        ? '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">Lulus</span>'
                        : '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-destructive/10 text-destructive">Tidak Lulus</span>';

                    return `
                        <div class="flex items-center justify-between text-xs py-1 border-b border-border/40 last:border-0 gap-2">
                            <span class="font-medium text-foreground font-mono">${mhs.nilai_akhir}</span>
                            ${statusBadge}
                        </div>
                    `;
                }
                return `
                    <div class="flex items-center justify-between text-xs py-1 border-b border-border/40 last:border-0 gap-2">
                        <span class="text-muted-foreground font-mono">-</span>
                        <span class="text-[10px] text-muted-foreground">Menunggu</span>
                    </div>
                `;
            }).join('');

            return `<div class="space-y-0.5">${scoresHtml}</div>`;
        },
    },
    {
        data: null,
        title: 'Input Penguji',
        className: 'min-w-[150px] text-xs',
        render: (data: any, type: any, row: ScheduleItem) => {
            const pct = row.progress_percent || 0;
            return `
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-foreground">${row.submitted_penguji_count}/${row.total_penguji} Dosen</span>
                        <span class="font-mono text-[11px] text-muted-foreground">${pct}%</span>
                    </div>
                    <div class="w-full h-1.5 bg-muted rounded-full overflow-hidden">
                        <div class="h-full bg-primary transition-all duration-300 rounded-full" style="width: ${pct}%"></div>
                    </div>
                </div>
            `;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-right',
        render: (data: any, type: any, row: ScheduleItem) => {
            return `
                <div class="flex items-center justify-end gap-1.5">
                    <button onclick="window.openPengujiModal(${row.id})"
                        class="inline-flex items-center px-2 py-1 text-xs font-medium rounded border border-input bg-background hover:bg-muted text-foreground transition-colors cursor-pointer"
                        title="Lihat status dosen penguji">
                        Status Dosen
                    </button>
                    <button onclick="window.handleCetakKelompok(${row.id})"
                        class="inline-flex items-center px-2 py-1 text-xs font-medium rounded bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer"
                        title="Cetak Berita Acara Kelompok">
                        Cetak Berita Acara
                    </button>
                </div>
            `;
        },
    },
];

const datatableOptions = {
    responsive: true,
    pageLength: 10,
    language: {
        search: '',
        searchPlaceholder: 'Cari kelompok, mata kuliah...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
        paginate: {
            first: '«',
            previous: '‹',
            next: '›',
            last: '»',
        },
        emptyTable: 'Tidak ada data rekap nilai yang ditemukan.',
    },
};
</script>

<template>
    <Head title="Rekap Nilai Ujian" />

    <div class="flex flex-col gap-4 p-4 md:p-6 w-full">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <FileCheck2 class="h-5 w-5 text-primary" />
                    <span>Rekap Nilai Akhir</span>
                    <span class="text-xs font-normal text-muted-foreground">({{ totalJadwal }} jadwal • {{ totalMahasiswa }} mahasiswa)</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Pantau progress input nilai dari seluruh dewan penguji dan cetak berita acara ujian.
                </p>
            </div>
        </div>

        <!-- Filter Tabs Strip (Anti-AI-Slop: Replaces 4 giant cards) -->
        <div class="flex items-center gap-1 border-b border-border pb-2 text-xs">
            <button
                type="button"
                @click="selectedFilter = 'all'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer',
                    selectedFilter === 'all'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Semua Jadwal <span class="ml-1 text-[11px] text-muted-foreground">({{ totalJadwal }})</span>
            </button>
            <button
                type="button"
                @click="selectedFilter = 'selesai'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer',
                    selectedFilter === 'selesai'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Penilaian Lengkap <span class="ml-1 text-[11px] text-muted-foreground">({{ totalSelesai }})</span>
            </button>
            <button
                type="button"
                @click="selectedFilter = 'pending'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer',
                    selectedFilter === 'pending'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Menunggu Input <span class="ml-1 text-[11px] text-muted-foreground">({{ totalPending }})</span>
            </button>
        </div>

        <!-- DataTables Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="filteredSchedules" :columns="columns" :options="datatableOptions" class="w-full align-middle text-xs" />
            </div>
        </div>

        <!-- Modal Detail Status Penguji -->
        <Dialog v-model:open="isPengujiModalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Status Penilaian Dosen Penguji</DialogTitle>
                    <DialogDescription>
                        Rincian status input nilai dewan penguji untuk kelompok ini.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedSchedule" class="space-y-3 py-2 text-xs">
                    <div class="p-3 bg-muted/40 rounded-lg space-y-1">
                        <div class="font-bold text-foreground">{{ selectedSchedule.nama_kelompok }}</div>
                        <div class="text-muted-foreground">{{ selectedSchedule.matakuliah_nama }}</div>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="dosen in selectedSchedule.tim_penguji"
                            :key="dosen.dosen_id"
                            class="flex items-center justify-between p-2.5 rounded-lg border bg-card"
                        >
                            <div>
                                <div class="font-medium text-foreground">{{ dosen.name }}</div>
                                <div class="text-[11px] text-muted-foreground font-mono">
                                    {{ dosen.npp_nim }} • <span class="capitalize">{{ dosen.peran }}</span>
                                </div>
                            </div>
                            <span
                                v-if="dosen.has_submitted"
                                class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" /> Sudah Input
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400 bg-amber-500/10 px-2 py-0.5 rounded"
                            >
                                <Clock class="h-3.5 w-3.5" /> Belum Input
                            </span>
                        </div>
                    </div>
                </div>

                <DialogFooter class="border-t pt-3 flex justify-end">
                    <Button variant="outline" size="sm" @click="isPengujiModalOpen = false">
                        Tutup
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
