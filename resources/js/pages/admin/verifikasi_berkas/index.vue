<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import {
    FileCheck2,
    CheckCircle2,
    XCircle,
    Clock,
    Layers,
    ExternalLink,
    AlertCircle,
    Pencil,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';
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

interface BerkasItem {
    id: number;
    peserta_kelas_id: number;
    mahasiswa_id: number;
    mahasiswa_name: string;
    mahasiswa_nim: string;
    matakuliah_kode: string;
    matakuliah_nama: string;
    dosen_name: string;
    link_berkas: string;
    status: 'pending' | 'verified' | 'not_verified';
    catatan: string | null;
    verified_by_name: string | null;
    created_at: string;
    updated_at: string;
}

const props = defineProps<{
    berkas_list?: BerkasItem[];
    matakuliah_options?: Array<{ id: number; kode: string; nama: string }>;
}>();

const berkasList = computed<BerkasItem[]>(() => props.berkas_list || []);

const selectedStatusFilter = ref<string>('pending');
const selectedMatakuliahFilter = ref<string>('all');

const totalBerkas = computed(() => berkasList.value.length);
const totalPending = computed(() => berkasList.value.filter((b) => b.status === 'pending').length);
const totalVerified = computed(() => berkasList.value.filter((b) => b.status === 'verified').length);
const totalNotVerified = computed(() => berkasList.value.filter((b) => b.status === 'not_verified').length);

const filteredBerkasList = computed<BerkasItem[]>(() => {
    return berkasList.value.filter((b) => {
        if (selectedStatusFilter.value !== 'all') {
            if (b.status !== selectedStatusFilter.value) return false;
        }
        if (selectedMatakuliahFilter.value !== 'all') {
            if (b.matakuliah_nama !== selectedMatakuliahFilter.value) return false;
        }
        return true;
    });
});

const isModalOpen = ref(false);
const selectedBerkas = ref<BerkasItem | null>(null);

const form = useForm({
    status: 'verified' as 'verified' | 'not_verified',
    catatan: '',
});

function openReviewModal(item: BerkasItem) {
    selectedBerkas.value = item;
    form.status = item.status === 'not_verified' ? 'not_verified' : 'verified';
    form.catatan = item.catatan || '';
    isModalOpen.value = true;
}

function submitVerification() {
    if (!selectedBerkas.value) return;

    form.post(`/verifikasi-berkas/${selectedBerkas.value.id}/verify`, {
        onSuccess: () => {
            toast.success('Status verifikasi berkas berhasil diperbarui.');
            isModalOpen.value = false;
        },
        onError: () => {
            toast.error('Gagal memperbarui status verifikasi berkas.');
        },
    });
}

function reviewBerkas(id: number) {
    const item = berkasList.value.find((b) => b.id === id);
    if (item) {
        openReviewModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).reviewBerkas = reviewBerkas;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Operasional', href: '#' },
            { title: 'Verifikasi Berkas', href: '/verifikasi-berkas' },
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
        data: 'mahasiswa_name',
        title: 'Mahasiswa',
        render: (data: string, type: any, row: BerkasItem) => `
            <div class="flex flex-col">
                <span class="font-semibold text-foreground tracking-tight">${row.mahasiswa_name || '-'}</span>
                <span class="text-xs text-muted-foreground font-mono">NIM: ${row.mahasiswa_nim || '-'}</span>
            </div>
        `,
    },
    {
        data: 'matakuliah_nama',
        title: 'Mata Kuliah & Dosen',
        render: (data: string, type: any, row: BerkasItem) => `
            <div class="flex flex-col">
                <span class="font-medium text-foreground text-xs">${row.matakuliah_nama || '-'}</span>
                <span class="text-[11px] text-muted-foreground">Dosen: ${row.dosen_name || '-'}</span>
            </div>
        `,
    },
    {
        data: 'link_berkas',
        title: 'Berkas Dokumen',
        render: (data: string) => `
            <a href="${data}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 text-xs font-medium transition-colors" title="Buka berkas di Google Drive">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                <span>Buka Drive</span>
            </a>
        `,
    },
    {
        data: 'status',
        title: 'Status Verifikasi',
        render: (data: string) => {
            if (data === 'verified') {
                return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">Terverifikasi (ACC)</span>`;
            } else if (data === 'not_verified') {
                return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">Perlu Perbaikan</span>`;
            }
            return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">Menunggu Review</span>`;
        },
    },
    {
        data: 'catatan',
        title: 'Catatan Admin',
        render: (data: string) => `
            <div class="max-w-xs text-xs text-muted-foreground truncate" title="${data || ''}">
                ${data || '<span class="text-muted-foreground/50 italic">-</span>'}
            </div>
        `,
    },
    {
        data: 'updated_at',
        title: 'Pemeriksaan',
        render: (data: string, type: any, row: BerkasItem) => `
            <div class="flex flex-col text-[11px] text-muted-foreground">
                <span>${data || '-'}</span>
                ${row.verified_by_name ? `<span class="text-[10px] text-foreground font-medium">oleh: ${row.verified_by_name}</span>` : ''}
            </div>
        `,
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-right',
        render: (data: any, type: any, row: BerkasItem) => `
            <button onclick="window.reviewBerkas(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors cursor-pointer" title="Review Berkas">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                <span>Review</span>
            </button>
        `,
    },
];

const options = {
    pageLength: 10,
    responsive: true,
    language: {
        search: '',
        searchPlaceholder: 'Cari mahasiswa, NIM, atau catatan...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ berkas',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada data berkas yang sesuai',
        paginate: {
            first: '«',
            previous: '‹',
            next: '›',
            last: '»',
        },
    },
};
</script>

<template>
    <Head title="Verifikasi Berkas Ujian - Sekretariat" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b pb-5">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                        <FileCheck2 class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Verifikasi Berkas Ujian Mahasiswa
                        </h1>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Validasi kelengkapan dokumen prasyarat sidang dan link Google Drive berkas ujian akhir.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metric KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            <div class="p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted-foreground font-medium">Total Berkas Masuk</span>
                    <div class="p-1.5 rounded-md bg-muted text-muted-foreground">
                        <Layers class="h-4 w-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-2xl font-bold text-foreground font-mono">{{ totalBerkas }}</span>
                </div>
            </div>

            <div class="p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted-foreground font-medium">Menunggu Review</span>
                    <div class="p-1.5 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400">
                        <Clock class="h-4 w-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-2xl font-bold text-foreground font-mono">{{ totalPending }}</span>
                </div>
            </div>

            <div class="p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted-foreground font-medium">Terverifikasi (ACC)</span>
                    <div class="p-1.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <CheckCircle2 class="h-4 w-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-2xl font-bold text-foreground font-mono">{{ totalVerified }}</span>
                </div>
            </div>

            <div class="p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted-foreground font-medium">Perlu Perbaikan</span>
                    <div class="p-1.5 rounded-md bg-rose-500/10 text-rose-600 dark:text-rose-400">
                        <XCircle class="h-4 w-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-2xl font-bold text-foreground font-mono">{{ totalNotVerified }}</span>
                </div>
            </div>
        </div>

        <!-- Filter Controls Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3 bg-card p-3 rounded-xl border shadow-xs">
            <div class="flex items-center gap-1.5 p-1 bg-muted/60 rounded-lg border border-border/60">
                <button
                    type="button"
                    @click="selectedStatusFilter = 'pending'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-all cursor-pointer"
                    :class="selectedStatusFilter === 'pending' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                >
                    Menunggu Review ({{ totalPending }})
                </button>
                <button
                    type="button"
                    @click="selectedStatusFilter = 'verified'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-all cursor-pointer"
                    :class="selectedStatusFilter === 'verified' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                >
                    Terverifikasi ({{ totalVerified }})
                </button>
                <button
                    type="button"
                    @click="selectedStatusFilter = 'not_verified'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-all cursor-pointer"
                    :class="selectedStatusFilter === 'not_verified' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                >
                    Perlu Perbaikan ({{ totalNotVerified }})
                </button>
                <button
                    type="button"
                    @click="selectedStatusFilter = 'all'"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-all cursor-pointer"
                    :class="selectedStatusFilter === 'all' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                >
                    Semua ({{ totalBerkas }})
                </button>
            </div>

            <div v-if="props.matakuliah_options && props.matakuliah_options.length > 0" class="flex items-center gap-2">
                <Label class="text-xs font-semibold text-muted-foreground whitespace-nowrap">Mata Kuliah:</Label>
                <select v-model="selectedMatakuliahFilter" class="h-8 rounded-md border border-input bg-background px-2.5 text-xs focus:ring-2 focus:ring-primary focus:outline-none cursor-pointer">
                    <option value="all">Semua Mata Kuliah</option>
                    <option v-for="mk in props.matakuliah_options" :key="mk.id" :value="mk.nama">
                        {{ mk.nama }} ({{ mk.kode }})
                    </option>
                </select>
            </div>
        </div>

        <!-- Table Container -->
        <div class="rounded-xl border bg-card p-4 md:p-6 text-card-foreground shadow-xs">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="filteredBerkasList" :columns="columns" :options="options" class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Verification Modal -->
        <Dialog :open="isModalOpen" @update:open="isModalOpen = $event">
            <DialogContent class="sm:max-w-md p-5 sm:p-6">
                <DialogHeader class="border-b pb-3">
                    <DialogTitle class="flex items-center gap-2 text-lg font-bold">
                        <FileCheck2 class="w-5 h-5 text-primary" />
                        Verifikasi Berkas Ujian
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground">
                        Tinjau link Google Drive dan tetapkan status verifikasi untuk mahasiswa <strong>{{ selectedBerkas?.mahasiswa_name }}</strong>.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitVerification" class="space-y-4 py-3">
                    <!-- Drive Link Reference -->
                    <div class="p-3 rounded-lg bg-muted/40 border border-border/70 text-xs">
                        <div class="text-muted-foreground text-[11px] mb-1">Tautan Berkas Google Drive:</div>
                        <a
                            :href="selectedBerkas?.link_berkas"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-primary hover:underline font-medium break-all flex items-center gap-1.5"
                        >
                            <ExternalLink class="w-3.5 h-3.5 shrink-0" />
                            <span>{{ selectedBerkas?.link_berkas }}</span>
                        </a>
                    </div>

                    <!-- Status Selection -->
                    <div class="space-y-2">
                        <Label class="text-xs font-semibold text-foreground">
                            Status Kelayakan Berkas <span class="text-destructive">*</span>
                        </Label>
                        <div class="grid grid-cols-2 gap-3">
                            <label
                                :class="[
                                    'flex items-center gap-2 p-3 rounded-lg border cursor-pointer transition-all text-xs',
                                    form.status === 'verified'
                                        ? 'border-emerald-500 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-bold shadow-xs'
                                        : 'border-input hover:bg-muted/40 font-medium'
                                ]"
                            >
                                <input type="radio" v-model="form.status" value="verified" class="sr-only" />
                                <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                                <span>Terverifikasi (ACC)</span>
                            </label>

                            <label
                                :class="[
                                    'flex items-center gap-2 p-3 rounded-lg border cursor-pointer transition-all text-xs',
                                    form.status === 'not_verified'
                                        ? 'border-destructive bg-destructive/10 text-destructive font-bold shadow-xs'
                                        : 'border-input hover:bg-muted/40 font-medium'
                                ]"
                            >
                                <input type="radio" v-model="form.status" value="not_verified" class="sr-only" />
                                <XCircle class="w-4 h-4 text-destructive" />
                                <span>Perlu Perbaikan</span>
                            </label>
                        </div>
                    </div>

                    <!-- Catatan Textarea -->
                    <div class="space-y-1">
                        <Label for="catatan" class="text-xs font-semibold text-foreground">
                            Catatan Admin <span class="text-muted-foreground font-normal">(Opsional / Wajib jika Perlu Perbaikan)</span>
                        </Label>
                        <textarea
                            id="catatan"
                            v-model="form.catatan"
                            placeholder="Tuliskan catatan perbaikan atau alasan penolakan jika berkas tidak lengkap..."
                            rows="3"
                            class="w-full p-2.5 text-xs rounded-md border border-input bg-background focus:ring-2 focus:ring-primary focus:outline-none"
                        ></textarea>
                        <span v-if="form.errors.catatan" class="text-[11px] text-destructive">
                            {{ form.errors.catatan }}
                        </span>
                    </div>

                    <DialogFooter class="border-t pt-3 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isModalOpen = false" class="h-8 text-xs cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="h-8 text-xs font-semibold cursor-pointer">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Verifikasi' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
