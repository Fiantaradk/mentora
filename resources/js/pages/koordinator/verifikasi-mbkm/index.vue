<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import AppLayout from '@/layouts/AppLayout.vue';
import {
    Briefcase,
    Building2,
    CheckCircle2,
    Clock,
    ExternalLink,
    FileCheck,
    UserCheck,
    XCircle,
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

interface OptionItem {
    id: number;
    name: string;
    npp_nim: string;
    label: string;
}

interface MbkmAppItem {
    id: number;
    mahasiswa_id: number;
    nim: string;
    nama: string;
    phone?: string | null;
    prodi: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    dosen_wali_id: number | null;
    dosen_wali_name: string;
    pembimbing_id: number | null;
    pembimbing_name: string;
    link_berkas_gdrive: string | null;
    status: string;
    status_label: string;
    catatan_dosen_wali: string | null;
    catatan_koordinator: string | null;
    periode_label: string;
    created_at: string;
}

interface StatsProps {
    total: number;
    pending: number;
    approved: number;
    rejected: number;
}

const props = defineProps<{
    applications?: MbkmAppItem[];
    dosen_options?: OptionItem[];
    stats?: StatsProps;
}>();

const applicationsList = computed<MbkmAppItem[]>(() => props.applications || []);
const dosenOptions = computed<OptionItem[]>(() => props.dosen_options || []);

// Status filter default: MENUNGGU_KOORDINATOR
const selectedStatusFilter = ref<string>('MENUNGGU_KOORDINATOR');

const selectedApp = ref<MbkmAppItem | null>(null);
const isModalOpen = ref(false);

const verifyForm = useForm({
    status: 'DISETUJUI',
    pembimbing_id: '' as string | number,
    catatan: '',
});

const filteredApplications = computed(() => {
    return applicationsList.value.filter((app) => {
        if (selectedStatusFilter.value !== 'all') {
            if (selectedStatusFilter.value === 'MENUNGGU_KOORDINATOR') {
                if (app.status !== 'MENUNGGU_KOORDINATOR') return false;
            } else if (selectedStatusFilter.value === 'DISETUJUI') {
                if (app.status !== 'DISETUJUI') return false;
            } else if (selectedStatusFilter.value === 'DITOLAK') {
                if (app.status !== 'DITOLAK') return false;
            }
        }
        return true;
    });
});

function openVerifyModal(app: MbkmAppItem) {
    selectedApp.value = app;
    verifyForm.status = app.status === 'DITOLAK' ? 'DITOLAK' : 'DISETUJUI';
    verifyForm.catatan = app.catatan_koordinator || '';
    verifyForm.pembimbing_id = app.pembimbing_id || app.dosen_wali_id || '';
    isModalOpen.value = true;
}

function closeModal() {
    isModalOpen.value = false;
    selectedApp.value = null;
    verifyForm.reset();
}

function submitVerification() {
    if (!selectedApp.value) return;

    verifyForm.post(`/koordinator/verifikasi-mbkm/${selectedApp.value.id}`, {
        onSuccess: () => {
            closeModal();
            toast.success('Verifikasi berkas & pemplotan Dosen Pembimbing MBKM berhasil disimpan.');
        },
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            toast.error(firstErr || 'Gagal menyimpan verifikasi MBKM.');
        },
    });
}

if (typeof window !== 'undefined') {
    (window as any).openVerifyModalMbkm = (id: number) => {
        const app = applicationsList.value.find((a) => a.id === id);
        if (app) openVerifyModal(app);
    };
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Verifikasi MBKM (Koordinator)', href: '/koordinator/verifikasi-mbkm' },
                ],
            },
            () => page,
        ),
});

const columns = [
    {
        data: null,
        title: '#',
        width: '40px',
        orderable: false,
        className: 'text-center text-muted-foreground font-mono text-xs',
        render: (data: any, type: any, row: any, meta: any) => meta.row + 1,
    },
    {
        data: 'nama',
        title: 'Mahasiswa',
        className: 'text-xs font-medium',
        render: (data: string, type: any, row: MbkmAppItem) => `
            <div>
                <div class="font-bold text-foreground">${row.nama}</div>
                <div class="text-[11px] text-muted-foreground font-mono">NIM: ${row.nim} (${row.prodi || 'MBKM'})</div>
                <div class="text-[11px] text-muted-foreground font-mono">No. HP: ${row.phone || '-'}</div>
            </div>
        `,
    },
    {
        data: 'nama_perusahaan',
        title: 'Perusahaan / Mitran MBKM',
        className: 'text-xs',
        render: (data: string, type: any, row: MbkmAppItem) => `
            <div>
                <div class="font-bold text-foreground">${row.nama_perusahaan}</div>
                <div class="text-[11px] text-muted-foreground line-clamp-1">${row.alamat_perusahaan || '-'}</div>
            </div>
        `,
    },
    {
        data: 'pembimbing_name',
        title: 'Dosen Wali / Pembimbing',
        className: 'text-xs',
        render: (data: string, type: any, row: MbkmAppItem) => `
            <div class="text-[11px]">
                <div><span class="text-muted-foreground">Wali:</span> ${row.dosen_wali_name}</div>
                <div><span class="text-muted-foreground">Pembimbing:</span> <strong>${row.pembimbing_name || 'Belum Diplot'}</strong></div>
            </div>
        `,
    },
    {
        data: 'status',
        title: 'Status',
        className: 'text-xs',
        render: (data: string, type: any, row: MbkmAppItem) => {
            if (data === 'MENUNGGU_KOORDINATOR') {
                return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">Menunggu Verifikasi</span>`;
            } else if (data === 'DITOLAK') {
                return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300">Ditolak</span>`;
            }
            return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">${row.status_label || 'Disetujui'}</span>`;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-center',
        render: (data: any, type: any, row: MbkmAppItem) => `
            <button onclick="window.openVerifyModalMbkm(${row.id})" class="px-2.5 py-1 text-xs font-semibold rounded bg-primary text-primary-foreground hover:bg-primary/90 cursor-pointer">
                Detail / Review
            </button>
        `,
    },
];

const options = {
    pageLength: 10,
    responsive: true,
    order: [[1, 'asc']],
    language: {
        search: 'Cari data:',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
        paginate: {
            first: 'Awal',
            last: 'Akhir',
            next: '›',
            previous: '‹',
        },
        emptyTable: 'Tidak ada pengajuan MBKM yang sesuai filter.',
    },
};
</script>

<template>
    <Head title="Verifikasi MBKM (Koordinator)" />

    <div class="flex flex-col gap-5 p-4 md:p-6 mx-auto w-full relative pb-24">
        <!-- Header Section -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b pb-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground flex items-center gap-2">
                    <Briefcase class="w-6 h-6 text-primary" />
                    Verifikasi Pengajuan MBKM (Koordinator)
                </h1>
                <p class="text-xs text-muted-foreground mt-1">
                    Tinjau berkas MBKM mahasiswa dan lakukan pemplotan Dosen Pembimbing MBKM.
                </p>
            </div>

            <!-- Stats -->
            <div class="flex items-center gap-2 text-xs">
                <span class="px-3 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 text-amber-800 dark:text-amber-200 font-medium">
                    Menunggu Verifikasi: <strong>{{ stats?.pending || 0 }}</strong>
                </span>
                <span class="px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 text-emerald-800 dark:text-emerald-200 font-medium">
                    Disetujui: <strong>{{ stats?.approved || 0 }}</strong>
                </span>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 bg-card p-3 rounded-lg border">
            <div class="flex items-center gap-3">
                <Label class="text-xs font-semibold whitespace-nowrap">Filter Status:</Label>
                <select v-model="selectedStatusFilter" class="h-8 rounded-md border border-input bg-background px-2.5 text-xs focus:outline-none focus:ring-1 focus:ring-primary">
                    <option value="MENUNGGU_KOORDINATOR">Menunggu Verifikasi (Default)</option>
                    <option value="DISETUJUI">Disetujui</option>
                    <option value="DITOLAK">Ditolak</option>
                    <option value="all">Semua Status</option>
                </select>
            </div>
        </div>

        <!-- Table Container -->
        <div class="rounded-xl border bg-card p-3 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="filteredApplications" :columns="columns" :options="options"
                    class="w-full align-middle text-xs" />
            </div>
        </div>

        <!-- Modal Detail & Verifikasi -->
        <Dialog :open="isModalOpen" @update:open="isModalOpen = $event">
            <DialogContent class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-base font-bold">
                        <FileCheck class="w-5 h-5 text-primary" />
                        Detail & Verifikasi Pengajuan MBKM
                    </DialogTitle>
                    <DialogDescription class="text-xs">
                        Review berkas Google Drive dan tentukan Dosen Pembimbing MBKM untuk <strong>{{ selectedApp?.nama }}</strong>.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedApp" class="space-y-4 text-xs py-2">
                    <!-- Mahasiswa & Info Card -->
                    <div class="p-3 rounded-lg bg-muted/40 border grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div>
                            <span class="text-[10px] text-muted-foreground block">NIM & Prodi:</span>
                            <strong class="font-mono">{{ selectedApp.nim }} ({{ selectedApp.prodi }})</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-muted-foreground block">No. HP:</span>
                            <strong class="font-mono">{{ selectedApp.phone || '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-muted-foreground block">Dosen Wali:</span>
                            <strong>{{ selectedApp.dosen_wali_name }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-muted-foreground block">Periode Akademik:</span>
                            <strong>{{ selectedApp.periode_label }}</strong>
                        </div>
                    </div>

                    <!-- Company & Drive Link -->
                    <div class="p-3 rounded-lg bg-card border space-y-2">
                        <div class="font-bold text-foreground text-sm flex items-center gap-1.5">
                            <Building2 class="w-4 h-4 text-primary shrink-0" />
                            {{ selectedApp.nama_perusahaan }}
                        </div>
                        <p class="text-muted-foreground text-[11px]">Alamat: {{ selectedApp.alamat_perusahaan || '-' }}</p>

                        <div v-if="selectedApp.link_berkas_gdrive" class="pt-2 border-t">
                            <span class="text-muted-foreground block font-semibold text-[11px]">Link Berkas Google Drive MBKM:</span>
                            <a :href="selectedApp.link_berkas_gdrive" target="_blank" class="text-primary hover:underline font-semibold flex items-center gap-1 mt-0.5 break-all">
                                <ExternalLink class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ selectedApp.link_berkas_gdrive }}</span>
                            </a>
                        </div>
                    </div>

                    <!-- Approval Form -->
                    <form @submit.prevent="submitVerification" class="p-3 rounded-lg border bg-card space-y-3">
                        <div class="font-bold text-foreground border-b pb-1.5 flex items-center justify-between">
                            <span>Form Verifikasi & Plotting Pembimbing MBKM</span>
                            <span :class="['text-[10px] px-2 py-0.5 rounded-full uppercase font-bold', selectedApp.status === 'DISETUJUI' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800']">
                                {{ selectedApp.status_label }}
                            </span>
                        </div>

                        <!-- Dosen Pembimbing Selection -->
                        <div class="space-y-1.5">
                            <Label for="mbkm_pembimbing_id" class="text-xs font-semibold">
                                Plotting Dosen Pembimbing MBKM <span class="text-destructive">*</span>
                            </Label>
                            <select id="mbkm_pembimbing_id" v-model="verifyForm.pembimbing_id" class="w-full h-8 rounded-md border border-input bg-background px-2.5 text-xs focus:outline-none focus:ring-1 focus:ring-primary">
                                <option value="">-- Pilih Dosen Pembimbing --</option>
                                <option v-for="dosen in dosenOptions" :key="dosen.id" :value="dosen.id">
                                    {{ dosen.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Status Selection -->
                        <div class="space-y-1.5">
                            <Label class="text-xs font-semibold">Keputusan Verifikasi <span class="text-destructive">*</span></Label>
                            <div class="grid grid-cols-2 gap-3">
                                <label :class="[
                                    'flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition-all text-xs font-medium',
                                    verifyForm.status === 'DISETUJUI'
                                        ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30 text-emerald-900 dark:text-emerald-200 font-bold'
                                        : 'border-input hover:bg-accent'
                                ]">
                                    <input type="radio" v-model="verifyForm.status" value="DISETUJUI" class="sr-only" />
                                    <CheckCircle2 class="w-4 h-4 text-emerald-600" />
                                    <span>Setujui MBKM</span>
                                </label>

                                <label :class="[
                                    'flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition-all text-xs font-medium',
                                    verifyForm.status === 'DITOLAK'
                                        ? 'border-rose-500 bg-rose-50/50 dark:bg-rose-950/30 text-rose-900 dark:text-rose-200 font-bold'
                                        : 'border-input hover:bg-accent'
                                ]">
                                    <input type="radio" v-model="verifyForm.status" value="DITOLAK" class="sr-only" />
                                    <XCircle class="w-4 h-4 text-rose-600" />
                                    <span>Tolak Pengajuan</span>
                                </label>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="space-y-1.5">
                            <Label for="catatan_mbkm" class="text-xs font-semibold">Catatan Koordinator (Opsional)</Label>
                            <textarea id="catatan_mbkm" v-model="verifyForm.catatan" rows="2" placeholder="Tuliskan alasan penolakan atau catatan tambahan..." class="w-full p-2 text-xs rounded border border-input bg-background focus:outline-none focus:ring-1 focus:ring-primary"></textarea>
                        </div>

                        <DialogFooter class="pt-2">
                            <Button type="button" variant="outline" size="sm" @click="closeModal" class="h-8 text-xs cursor-pointer">
                                Batal
                            </Button>
                            <Button type="submit" size="sm" :disabled="verifyForm.processing" class="h-8 text-xs cursor-pointer">
                                {{ verifyForm.processing ? 'Menyimpan...' : 'Simpan Verifikasi' }}
                            </Button>
                        </DialogFooter>
                    </form>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
