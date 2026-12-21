<script setup lang="ts">
// 1. IMPORT DEPENDENSI TERKAIT INERTIA & VUE
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

// 2. IMPORT DATATABLES (VUE 3 DATATABLES INTEGRATION)
import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

// 3. IMPORT ICON & KOMPONEN UI (LUCIDE & SHADCN/SONNER/DIALOG)
import {
    CalendarDays,
    CalendarPlus,
    CheckCircle2,
    Calendar,
    Layers,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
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

// ==============================================================================
// 4. DEKLARASI INTERFACE / TIPE DATA (TYPESCRIPT)
// ==============================================================================

interface PeriodeItem {
    id: number;
    tahun_ajaran?: string;
    semester?: string | null;
    is_active?: number | string | boolean | null;
}

// ==============================================================================
// 5. PROPS & STATE COMPUTED
// ==============================================================================

const props = defineProps<{
    periode?: PeriodeItem[];
}>();

const periodeList = computed<PeriodeItem[]>(() => props.periode || []);

const activePeriode = computed(() =>
    periodeList.value.find((p) => Number(p.is_active) === 1)
);

const totalPeriode = computed(() => periodeList.value.length);

// ==============================================================================
// 6. MODAL & FORM STATE
// ==============================================================================

const isModalOpen = ref(false);
const isEditMode = ref(false);
const selectedId = ref<number | null>(null);

const form = useForm({
    tahun_ajaran: '',
    semester: '',
    is_active: '0',
});

function openCreateModal() {
    isEditMode.value = false;
    selectedId.value = null;
    form.reset();
    form.is_active = '0';
    form.clearErrors();
    isModalOpen.value = true;
}

function openEditModal(item: PeriodeItem) {
    isEditMode.value = true;
    selectedId.value = item.id;
    form.tahun_ajaran = item.tahun_ajaran || '';
    form.semester = item.semester || '';
    form.is_active = item.is_active !== undefined && item.is_active !== null ? String(Number(item.is_active)) : '0';
    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    if (isEditMode.value && selectedId.value) {
        form.put(`/periode-akademik/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Periode akademik berhasil diperbarui.');
            },
            onError: () => {
                toast.error('Gagal memperbarui periode akademik. Periksa input formulir.');
            },
        });
    } else {
        form.post('/periode-akademik', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Periode akademik berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan periode akademik. Periksa input formulir.');
            },
        });
    }
}

// ==============================================================================
// 7. FUNGSI AKSI (DELETE & EDIT VIA WINDOW GLOBAL FOR DATATABLES)
// ==============================================================================

function deletePeriode(id: number) {
    const item = periodeList.value.find((p) => p.id === id);
    const label = item ? `${item.tahun_ajaran} (${item.semester})` : 'periode ini';

    if (confirm(`Apakah Anda yakin ingin menghapus data ${label}? Tindakan ini tidak dapat dibatalkan.`)) {
        router.delete(`/periode-akademik/${id}`, {
            onSuccess: () => {
                toast.success('Periode akademik berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus periode akademik.');
            },
        });
    }
}

function editPeriode(id: number) {
    const item = periodeList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deletePeriode = deletePeriode;
    (window as any).editPeriode = editPeriode;
}

// ==============================================================================
// 8. OPSI LAYOUT & BREADCRUMBS
// ==============================================================================
defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Master Data',
                href: '#',
            },
            {
                title: 'Periode Akademik',
                href: '/periode-akademik',
            },
        ],
    },
});

// ==============================================================================
// 9. KONFIGURASI KOLOM DATATABLES
// ==============================================================================
const columns = [
    {
        data: null,
        title: 'No',
        width: '50px',
        orderable: false,
        className: 'text-center text-muted-foreground font-mono text-xs',
        render: (data: any, type: any, row: any, meta: any) => meta.row + 1,
    },
    {
        data: 'tahun_ajaran',
        title: 'Tahun Ajaran',
        render: (data: string) => `
            <div class="flex items-center gap-2">
                <span class="font-semibold text-foreground tracking-tight">${data || '-'}</span>
            </div>
        `,
    },
    {
        data: 'semester',
        title: 'Semester',
        render: (data: string) => {
            if (!data) return '<span class="text-muted-foreground/60">-</span>';
            const isGanjil = data.toLowerCase().includes('ganjil');
            const isGenap = data.toLowerCase().includes('genap');
            const colorCls = isGanjil
                ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20'
                : isGenap
                    ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20'
                    : 'bg-muted text-muted-foreground border-border';
            return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium border ${colorCls}">${data}</span>`;
        },
    },
    {
        data: 'is_active',
        title: 'Status Keaktifan',
        render: (data: any) =>
            Number(data) === 1
                ? `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Aktif
                   </span>`
                : `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-muted text-muted-foreground border border-border">
                    Tidak Aktif
                   </span>`,
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-right',
        render: (data: any, type: any, row: PeriodeItem) => {
            return `
                <div class="flex items-center justify-end gap-1.5">
                    <button onclick="window.editPeriode(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors cursor-pointer" title="Edit Periode">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                        <span>Edit</span>
                    </button>
                    <button onclick="window.deletePeriode(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md text-destructive hover:bg-destructive/10 border border-destructive/20 transition-colors cursor-pointer" title="Hapus Periode">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                        <span>Hapus</span>
                    </button>
                </div>
            `;
        },
    },
];

// ==============================================================================
// 10. KONFIGURASI PENGATURAN DATATABLES
// ==============================================================================
const options = {
    responsive: true,
    pageLength: 10,
    lengthMenu: [
        [10, 25, 50, -1],
        [10, 25, 50, 'Semua'],
    ],
    language: {
        search: '',
        searchPlaceholder: 'Cari tahun atau semester...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ periode',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada data periode akademik yang sesuai',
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

    <Head title="Periode Akademik - Master Data" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b pb-5">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                        <CalendarDays class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Periode Akademik
                        </h1>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Kelola tahun ajaran, semester berjalan, dan status keaktifan akademik sistem.
                        </p>
                    </div>
                </div>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer shadow-xs" @click="openCreateModal">
                    <CalendarPlus class="h-4 w-4" />
                    Tambah Periode
                </Button>
            </div>
        </div>

        <!-- Metric KPI Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="p-3 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    <CheckCircle2 class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-xs text-muted-foreground font-medium block">Periode Aktif Berjalan</span>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-base font-bold text-foreground">
                            {{ activePeriode ? `${activePeriode.tahun_ajaran} (${activePeriode.semester})` : 'Belum ditentukan' }}
                        </span>
                        <Badge v-if="activePeriode" variant="default"
                            class="text-[10px] bg-emerald-600 hover:bg-emerald-600">
                            Live
                        </Badge>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="p-3 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                    <Layers class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-xs text-muted-foreground font-medium block">Total Periode Terdaftar</span>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="text-xl font-bold text-foreground font-mono">
                            {{ totalPeriode }}
                        </span>
                        <span class="text-xs text-muted-foreground">siklus akademik tersimpan</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- DataTables Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="periodeList" :columns="columns" :options="options"
                    class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Modal Form (Tambah & Edit) -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[460px] p-5 sm:p-6">
                <DialogHeader class="border-b pb-3">
                    <DialogTitle class="text-lg font-bold flex items-center gap-2">
                        <Calendar class="h-5 w-5 text-primary" />
                        {{ isEditMode ? 'Edit Periode Akademik' : 'Tambah Periode Akademik' }}
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground">
                        {{ isEditMode ? 'Perbarui rincian tahun ajaran dan status aktif periode.' : 'Masukkan parameter tahun ajaran dan semester akademik baru.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="flex flex-col gap-4 py-3">
                    <div class="space-y-1">
                        <label for="tahun_ajaran" class="block text-xs font-semibold text-foreground">
                            Tahun Ajaran <span class="text-destructive">*</span>
                        </label>
                        <input type="text" id="tahun_ajaran" v-model="form.tahun_ajaran"
                            class="w-full rounded-md border border-input px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-destructive ring-1 ring-destructive': form.errors.tahun_ajaran }"
                            placeholder="Contoh: 2025/2026" />
                        <p class="text-[11px] text-muted-foreground">Format standar: [Tahun Awal]/[Tahun Akhir]</p>
                        <div v-if="form.errors.tahun_ajaran" class="text-xs text-destructive mt-0.5">
                            {{ form.errors.tahun_ajaran }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="semester" class="block text-xs font-semibold text-foreground">
                            Semester <span class="text-destructive">*</span>
                        </label>
                        <select id="semester" v-model="form.semester"
                            class="w-full rounded-md border border-input px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground cursor-pointer"
                            :class="{ 'border-destructive ring-1 ring-destructive': form.errors.semester }">
                            <option value="">-- Pilih Semester --</option>
                            <option value="Ganjil">Ganjil</option>
                            <option value="Genap">Genap</option>
                            <option value="Pendek">Pendek / Antara</option>
                        </select>
                        <div v-if="form.errors.semester" class="text-xs text-destructive mt-0.5">
                            {{ form.errors.semester }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="is_active" class="block text-xs font-semibold text-foreground">
                            Status Keaktifan <span class="text-destructive">*</span>
                        </label>
                        <select id="is_active" v-model="form.is_active"
                            class="w-full rounded-md border border-input px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground cursor-pointer"
                            :class="{ 'border-destructive ring-1 ring-destructive': form.errors.is_active }">
                            <option value="0">Tidak Aktif</option>
                            <option value="1">Aktif (Berjalan Saat Ini)</option>
                        </select>
                        <p class="text-[11px] text-muted-foreground">
                            Catatan: Mengaktifkan periode ini akan menonaktifkan periode lainnya secara otomatis di
                            sistem.
                        </p>
                        <div v-if="form.errors.is_active" class="text-xs text-destructive mt-0.5">
                            {{ form.errors.is_active }}
                        </div>
                    </div>

                    <DialogFooter class="border-t pt-3 mt-2 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isModalOpen = false"
                            class="cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="cursor-pointer">
                            {{ form.processing ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Tambahkan Periode') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
