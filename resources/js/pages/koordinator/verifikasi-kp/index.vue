<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import {
    FileCheck,
    CheckCircle2,
    XCircle,
    Clock,
    UserCheck,
    Building2,
    Calendar,
    User,
    ExternalLink,
    Info,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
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

interface DosenOption {
    id: number;
    name: string;
    npp_nim: string;
    label: string;
}

interface AcademicInfo {
    semester: number | string;
    ipk: string;
    sks: number | string;
    lulus_statistika: boolean;
    ambil_metopel: boolean;
}

interface ApprovalDetail {
    reviewer_name: string;
    status: string;
    catatan: string | null;
    updated_at: string;
}

interface KpApplication {
    id: number;
    mahasiswa_id: number;
    mahasiswa_name: string;
    npp_nim: string;
    academic_info: AcademicInfo;
    matakuliah_kode: string;
    matakuliah_nama: string;
    periode_label: string;
    dosen_wali_id: number | null;
    dosen_wali_name: string;
    pembimbing_id: number | null;
    pembimbing_name: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    rencana_topik: string;
    rencana_tgl_mulai: string;
    rencana_tgl_selesai: string;
    contact_person: string;
    status_diterima_perusahaan?: string | null;
    tanggal_lapor?: string | null;
    tanggal_mulai_aktual?: string | null;
    tanggal_selesai_aktual?: string | null;
    bukti_balasan_perusahaan?: string | null;
    status: string;
    status_label: string;
    created_at: string;
    dosen_wali_approval: ApprovalDetail | null;
    koordinator_approval: ApprovalDetail | null;
    pembimbing_approval: ApprovalDetail | null;
}

interface Stats {
    total: number;
    pending: number;
    approved: number;
}

const props = defineProps<{
    applications?: KpApplication[];
    dosen_options?: DosenOption[];
    stats?: Stats;
}>();

const applicationsList = computed<KpApplication[]>(() => props.applications || []);
const dosenOptions = computed<DosenOption[]>(() => props.dosen_options || []);

// Status filter default: MENUNGGU_KOORDINATOR
const selectedStatusFilter = ref<string>('MENUNGGU_KOORDINATOR');

const selectedApp = ref<KpApplication | null>(null);
const isModalOpen = ref(false);

const verifyForm = useForm({
    status: 'DISETUJUI' as 'DISETUJUI' | 'DITOLAK',
    catatan: '',
    pembimbing_id: '' as string | number,
});

const filteredApplications = computed(() => {
    return applicationsList.value.filter((app) => {
        if (selectedStatusFilter.value !== 'all') {
            if (selectedStatusFilter.value === 'MENUNGGU_KOORDINATOR') {
                if (app.status !== 'MENUNGGU_KOORDINATOR') return false;
            } else if (selectedStatusFilter.value === 'DISETUJUI') {
                const approvedStatuses = ['DISETUJUI', 'ONPROCESS', 'SURAT_DITERBITKAN', 'SURAT_DITANDATANGANI', 'MENUNGGU_BALASAN_PERUSAHAAN', 'AKTIF', 'SELESAI'];
                if (!approvedStatuses.includes((app.status || '').toUpperCase())) return false;
            } else if (selectedStatusFilter.value === 'DITOLAK') {
                if (app.status !== 'DITOLAK') return false;
            }
        }
        return true;
    });
});

function openVerifyModal(app: KpApplication) {
    selectedApp.value = app;
    verifyForm.status = app.koordinator_approval?.status === 'DITOLAK' ? 'DITOLAK' : 'DISETUJUI';
    verifyForm.catatan = app.koordinator_approval?.catatan || '';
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

    verifyForm.post(`/koordinator/verifikasi-kp/${selectedApp.value.id}`, {
        onSuccess: () => {
            closeModal();
            toast.success('Verifikasi pengajuan KP berhasil disimpan.');
        },
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            toast.error(firstErr || 'Gagal menyimpan verifikasi.');
        },
    });
}

if (typeof window !== 'undefined') {
    (window as any).openVerifyModalKp = (id: number) => {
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
                    { title: 'Verifikasi KP (Koordinator)', href: '/koordinator/verifikasi-kp' },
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
        data: 'mahasiswa_name',
        title: 'Mahasiswa',
        className: 'text-xs font-medium',
        render: (data: string, type: any, row: KpApplication) => `
            <div>
                <div class="font-bold text-foreground">${row.mahasiswa_name}</div>
                <div class="text-[11px] text-muted-foreground font-mono">NIM: ${row.npp_nim}</div>
            </div>
        `,
    },
    {
        data: 'matakuliah_nama',
        title: 'Mata Kuliah',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => `
            <div>
                <div class="font-semibold text-foreground">${row.matakuliah_nama}</div>
                <div class="text-[11px] text-muted-foreground">${row.periode_label}</div>
            </div>
        `,
    },
    {
        data: 'nama_perusahaan',
        title: 'Perusahaan / Lokasi',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => `
            <div>
                <div class="font-bold text-foreground">${row.nama_perusahaan}</div>
                <div class="text-[11px] text-muted-foreground line-clamp-1">${row.rencana_topik}</div>
            </div>
        `,
    },
    {
        data: 'dosen_wali_name',
        title: 'Dosen Wali / Pembimbing',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => `
            <div class="text-[11px]">
                <div><span class="text-muted-foreground">Wali:</span> ${row.dosen_wali_name}</div>
                <div><span class="text-muted-foreground">Pembimbing:</span> <strong>${row.pembimbing_name || 'Belum Diplot'}</strong></div>
            </div>
        `,
    },
    {
        data: 'tanggal_mulai_aktual',
        title: 'Tanggal KP Aktual',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => {
            if (row.tanggal_mulai_aktual || row.tanggal_selesai_aktual) {
                return `<div class="text-[11px] font-medium text-foreground">${row.tanggal_mulai_aktual || '-'} s.d. ${row.tanggal_selesai_aktual || '-'}</div>`;
            }
            return `<span class="text-muted-foreground text-[11px]">-</span>`;
        },
    },
    {
        data: 'status',
        title: 'Status',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => {
            const st = (data || row.status || '').toUpperCase();
            if (st === 'MENUNGGU_KOORDINATOR') {
                return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">Menunggu Verifikasi</span>`;
            } else if (st === 'DITOLAK') {
                return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300">Ditolak</span>`;
            } else if (st === 'ONPROCESS') {
                return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300">On Process</span>`;
            }
            return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">${row.status_label || 'Disetujui'}</span>`;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-center',
        render: (data: any, type: any, row: KpApplication) => {
            const isFinished = ['DITOLAK', 'DISETUJUI', 'ONPROCESS', 'SURAT_DITERBITKAN', 'SURAT_DITANDATANGANI', 'AKTIF', 'SELESAI', 'MENUNGGU_BALASAN_PERUSAHAAN'].includes((row.status || '').toUpperCase());
            const btnLabel = isFinished ? 'Lihat Bukti' : 'Detail / Review';
            const btnColor = isFinished ? 'bg-slate-700 hover:bg-slate-800 text-white' : 'bg-primary hover:bg-primary/90 text-primary-foreground';
            return `
                <button onclick="window.openVerifyModalKp(${row.id})" class="px-3.5 py-1 text-xs font-semibold rounded ${btnColor} cursor-pointer">
                    ${btnLabel}
                </button>
            `;
        },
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
        emptyTable: 'Tidak ada pengajuan KP yang sesuai filter.',
    },
};
</script>

<template>
    <Head title="Verifikasi KP (Koordinator)" />

    <div class="flex flex-col gap-5 p-4 md:p-6 mx-auto w-full relative pb-24">
        <!-- Header Section -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b pb-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground flex items-center gap-2">
                    <UserCheck class="w-6 h-6 text-primary" />
                    Verifikasi Pengajuan Kerja Praktek (Koordinator)
                </h1>
                <p class="text-xs text-muted-foreground mt-1">
                    Tinjau kelayakan pengajuan KP mahasiswa dan lakukan pemplotan Dosen Pembimbing KP.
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
                        Detail & Verifikasi Pengajuan KP
                    </DialogTitle>
                    <DialogDescription class="text-xs">
                        Review rincian akademis, perusahaan, serta lakukan pemplotan Dosen Pembimbing KP untuk <strong>{{ selectedApp?.mahasiswa_name }}</strong>.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedApp" class="space-y-4 text-xs py-2">
                    <!-- Academic Info Card -->
                    <div class="p-3 rounded-lg bg-muted/40 border grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div>
                            <span class="text-[10px] text-muted-foreground block">NIM Mahasiswa:</span>
                            <strong class="font-mono">{{ selectedApp.npp_nim }}</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-muted-foreground block">Semester / IPK:</span>
                            <strong>Sem {{ selectedApp.academic_info.semester }} (IPK {{ selectedApp.academic_info.ipk }})</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-muted-foreground block">Total SKS:</span>
                            <strong>{{ selectedApp.academic_info.sks }} SKS</strong>
                        </div>
                        <div>
                            <span class="text-[10px] text-muted-foreground block">Dosen Wali:</span>
                            <strong>{{ selectedApp.dosen_wali_name }}</strong>
                        </div>
                    </div>

                    <!-- Company & Location Details -->
                    <div class="p-3 rounded-lg bg-card border space-y-2">
                        <div class="font-bold text-foreground text-sm flex items-center gap-1.5">
                            <Building2 class="w-4 h-4 text-primary shrink-0" />
                            {{ selectedApp.nama_perusahaan }}
                        </div>
                        <p class="text-muted-foreground text-[11px]">Alamat: {{ selectedApp.alamat_perusahaan }}</p>

                        <div class="pt-2 border-t grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                            <div>
                                <span class="text-muted-foreground block font-semibold">Rencana Topik KP:</span>
                                <span class="font-medium text-foreground">{{ selectedApp.rencana_topik }}</span>
                            </div>
                            <div>
                                <span class="text-muted-foreground block font-semibold">Rencana Periode KP:</span>
                                <span class="font-medium text-foreground">{{ selectedApp.rencana_tgl_mulai }} - {{ selectedApp.rencana_tgl_selesai }}</span>
                            </div>
                        </div>

                        <div v-if="selectedApp.bukti_balasan_perusahaan" class="pt-2 border-t">
                            <span class="text-muted-foreground block font-semibold text-[11px]">Bukti Surat Balasan Perusahaan:</span>
                            <a :href="selectedApp.bukti_balasan_perusahaan" target="_blank" class="text-primary hover:underline font-semibold flex items-center gap-1 mt-0.5">
                                <ExternalLink class="w-3.5 h-3.5" />
                                <span>Lihat Berkas Balasan Perusahaan</span>
                            </a>
                        </div>
                    </div>

                    <!-- Approval Form (hanya tampil jika status MENUNGGU_KOORDINATOR) -->
                    <form v-if="selectedApp.status === 'MENUNGGU_KOORDINATOR'" @submit.prevent="submitVerification" class="p-3 rounded-lg border bg-card space-y-3">
                        <div class="font-bold text-foreground border-b pb-1.5 flex items-center justify-between">
                            <span>Form Verifikasi & Plotting Pembimbing</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full uppercase font-bold bg-amber-100 text-amber-800">
                                {{ selectedApp.status_label }}
                            </span>
                        </div>

                        <!-- Dosen Pembimbing Selection -->
                        <div class="space-y-1.5">
                            <Label for="pembimbing_id" class="text-xs font-semibold">
                                Plotting Dosen Pembimbing KP <span class="text-destructive">*</span>
                            </Label>
                            <select id="pembimbing_id" v-model="verifyForm.pembimbing_id" class="w-full h-8 rounded-md border border-input bg-background px-2.5 text-xs focus:outline-none focus:ring-1 focus:ring-primary">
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
                                    <span>Setujui KP</span>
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
                            <Label for="catatan" class="text-xs font-semibold">Catatan Koordinator (Opsional)</Label>
                            <textarea id="catatan" v-model="verifyForm.catatan" rows="2" placeholder="Tuliskan alasan penolakan atau catatan tambahan..." class="w-full p-2 text-xs rounded border border-input bg-background focus:outline-none focus:ring-1 focus:ring-primary"></textarea>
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

                    <!-- Read Only Summary View (Tampil bila sudah ada bukti/proses verifikasi selesai) -->
                    <div v-else class="p-3 rounded-lg border bg-card space-y-3 text-xs">
                        <div class="font-bold text-foreground border-b pb-1.5 flex items-center justify-between">
                            <span>Status Hasil Verifikasi Koordinator</span>
                            <span :class="[
                                'text-[10px] px-2 py-0.5 rounded-full uppercase font-bold',
                                selectedApp.status === 'DITOLAK' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800'
                            ]">
                                {{ selectedApp.status_label }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            <div>
                                <span class="text-muted-foreground block font-semibold">Dosen Pembimbing KP:</span>
                                <span class="font-semibold text-foreground">{{ selectedApp.pembimbing_name || 'Belum Diplot' }}</span>
                            </div>
                            <div v-if="selectedApp.tanggal_mulai_aktual || selectedApp.tanggal_selesai_aktual">
                                <span class="text-muted-foreground block font-semibold">Tanggal KP Aktual:</span>
                                <span class="font-medium text-foreground">{{ selectedApp.tanggal_mulai_aktual || '-' }} s.d. {{ selectedApp.tanggal_selesai_aktual || '-' }}</span>
                            </div>
                        </div>

                        <div v-if="selectedApp.koordinator_approval?.catatan" class="pt-2 border-t">
                            <span class="text-muted-foreground block font-semibold">Catatan Koordinator:</span>
                            <span class="italic text-foreground">{{ selectedApp.koordinator_approval.catatan }}</span>
                        </div>

                        <DialogFooter class="pt-3 border-t">
                            <Button type="button" size="sm" @click="closeModal" class="h-8 text-xs cursor-pointer bg-slate-800 hover:bg-slate-700 text-white">
                                Tutup
                            </Button>
                        </DialogFooter>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
