<script setup lang="ts">
// 1. IMPORT DEPENDENSI TERKAIT INERTIA & VUE
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

// 2. IMPORT DATATABLES (VUE 3 DATATABLES INTEGRATION)
import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

// 3. IMPORT ICON & KOMPONEN UI (LUCIDE & SHADCN/SONNER/DIALOG)
import {
    BookOpen,
    Plus,
    UserCheck,
    Layers,
    BookCheck,
    FileSpreadsheet,
    ShieldCheck,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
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

interface ProdiBadge {
    id: number;
    kode: string;
    nama: string;
}

interface MatakuliahItem {
    id: number;
    kode?: string;
    nama?: string | null;
    prodi_badges?: ProdiBadge[];
    assigned_count?: number;
    can_delete?: boolean;
}

// ==============================================================================
// 5. PROPS & STATE COMPUTED
// ==============================================================================

const props = defineProps<{
    matakuliah?: MatakuliahItem[];
    is_koordinator_scope?: boolean;
    managed_prodis?: ProdiBadge[];
}>();

const mkList = computed<MatakuliahItem[]>(() => props.matakuliah || []);

const totalMk = computed(() => mkList.value.length);

const mkWithProdiKoordinator = computed(() =>
    mkList.value.filter((m) => (m.assigned_count ?? 0) > 0).length
);

// ==============================================================================
// 6. MODAL & FORM STATE
// ==============================================================================

const isModalOpen = ref(false);
const isEditMode = ref(false);
const selectedId = ref<number | null>(null);

const form = useForm({
    kode: '',
    nama: '',
});

function openCreateModal() {
    isEditMode.value = false;
    selectedId.value = null;
    form.reset();
    form.clearErrors();
    isModalOpen.value = true;
}

function openEditModal(item: MatakuliahItem) {
    isEditMode.value = true;
    selectedId.value = item.id;
    form.kode = item.kode || '';
    form.nama = item.nama || '';
    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    if (isEditMode.value && selectedId.value) {
        form.put(`/matakuliah/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Mata kuliah berhasil diperbarui.');
            },
            onError: () => {
                toast.error('Gagal memperbarui mata kuliah. Periksa input Anda.');
            },
        });
    } else {
        form.post('/matakuliah', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Mata kuliah berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan mata kuliah. Periksa input Anda.');
            },
        });
    }
}

// ==============================================================================
// 7. FUNGSI AKSI (DELETE & EDIT VIA WINDOW GLOBAL FOR DATATABLES)
// ==============================================================================

function deleteMatakuliah(id: number) {
    const item = mkList.value.find((p) => p.id === id);
    const label = item ? `${item.kode} - ${item.nama}` : 'mata kuliah ini';

    if (confirm(`Apakah Anda yakin ingin menghapus "${label}"? Seluruh konfigurasi komponen evaluasi terkait akan ikut terhapus.`)) {
        router.delete(`/matakuliah/${id}`, {
            onSuccess: () => {
                toast.success('Mata kuliah berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus mata kuliah.');
            },
        });
    }
}

function editMatakuliah(id: number) {
    const item = mkList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteMatakuliah = deleteMatakuliah;
    (window as any).editMatakuliah = editMatakuliah;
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
                title: 'Mata Kuliah',
                href: '/matakuliah',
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
        width: '45px',
        orderable: false,
        className: 'text-center text-muted-foreground font-mono text-xs',
        render: (data: any, type: any, row: any, meta: any) => meta.row + 1,
    },
    {
        data: 'kode',
        title: 'Kode MK',
        render: (data: string) => `
            <span class="inline-flex items-center px-2 py-0.5 rounded font-mono text-xs font-semibold bg-muted text-foreground border border-border">
                ${data || '-'}
            </span>
        `,
    },
    {
        data: 'nama',
        title: 'Nama Mata Kuliah',
        render: (data: string) => `
            <span class="font-semibold text-foreground tracking-tight">${data || '-'}</span>
        `,
    },
    {
        data: 'prodi_badges',
        title: 'Lingkup Prodi',
        render: (data: ProdiBadge[] | undefined) => {
            if (!data || data.length === 0) {
                return '<span class="text-xs text-muted-foreground/60 italic">Belum cocok dengan kode prodi</span>';
            }
            return `<div class="flex flex-wrap gap-1">${data
                .map(
                    (p) =>
                        `<span class="inline-flex items-center px-2 py-0.5 rounded font-mono text-[11px] font-medium bg-primary/10 text-primary border border-primary/20" title="${p.nama}">${p.kode}</span>`
                )
                .join('')}</div>`;
        },
    },
    {
        data: null,
        title: 'Komponen Evaluasi',
        orderable: false,
        className: 'text-left',
        render: (data: any, type: any, row: MatakuliahItem) => {
            return `
                <div class="flex items-center gap-1.5">
                    <a
                        href="/matakuliah/${row.id}/komponen-bimbingan"
                        class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors"
                        title="Atur Komponen Bimbingan"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/></svg>
                        <span>Bimbingan</span>
                    </a>
                    <a
                        href="/matakuliah/${row.id}/komponen-penilaian"
                        class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors"
                        title="Atur Komponen Penilaian"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span>Penilaian</span>
                    </a>
                    <a
                        href="/matakuliah/${row.id}/komponen-kelayakan"
                        class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors"
                        title="Atur Komponen Kelayakan"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-purple-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>Kelayakan</span>
                    </a>
                </div>
            `;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-right',
        render: (data: any, type: any, row: MatakuliahItem) => {
            const deleteBtn = row.can_delete !== false
                ? `<button onclick="window.deleteMatakuliah(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md text-destructive hover:bg-destructive/10 border border-destructive/20 transition-colors cursor-pointer" title="Hapus Mata Kuliah">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                        <span>Hapus</span>
                    </button>`
                : '';

            return `
                <div class="flex items-center justify-end gap-1.5">
                    <button onclick="window.editMatakuliah(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors cursor-pointer" title="Edit Mata Kuliah">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                        <span>Edit</span>
                    </button>
                    ${deleteBtn}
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
        searchPlaceholder: 'Cari kode, nama mata kuliah, atau koordinator...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ mata kuliah',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada data mata kuliah yang sesuai',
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

    <Head title="Master Mata Kuliah - Master Data" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b pb-5">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                        <BookOpen class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Master Mata Kuliah
                        </h1>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Katalog mata kuliah kurikulum dan pengaturan parameter penilaian. Penugasan koordinator diatur per prodi.
                        </p>
                    </div>
                </div>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer shadow-xs" @click="openCreateModal">
                    <Plus class="h-4 w-4" />
                    Tambah Mata Kuliah
                </Button>
            </div>
        </div>

        <!-- Metric KPI Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="p-3 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                    <Layers class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-xs text-muted-foreground font-medium block">Total Mata Kuliah Terdaftar</span>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="text-xl font-bold text-foreground font-mono">
                            {{ totalMk }}
                        </span>
                        <span class="text-xs text-muted-foreground">mata kuliah</span>
                    </div>
                </div>
            </div>

            <div v-if="is_koordinator_scope" class="flex items-center justify-between gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="p-3 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <UserCheck class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <span class="text-xs text-muted-foreground font-medium block">Lingkup Program Studi Anda</span>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                            <span
                                v-for="prodi in managed_prodis"
                                :key="prodi.id"
                                class="inline-flex items-center px-2 py-0.5 rounded font-mono text-xs font-semibold bg-primary/10 text-primary border border-primary/20"
                            >
                                {{ prodi.kode }} - {{ prodi.nama }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="flex items-center justify-between gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="p-3 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <UserCheck class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <span class="text-xs text-muted-foreground font-medium block">Koordinator per Prodi</span>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-xl font-bold text-foreground font-mono">
                                {{ mkWithProdiKoordinator }} / {{ totalMk }}
                            </span>
                            <span class="text-xs text-muted-foreground">MK sudah memiliki koordinator prodi</span>
                        </div>
                    </div>
                </div>
                <Link href="/prodi" class="text-xs font-semibold text-primary hover:underline shrink-0">
                    Atur di Prodi →
                </Link>
            </div>
        </div>

        <!-- DataTables Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="mkList" :columns="columns" :options="options" class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Modal Form (Tambah & Edit) -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[480px] p-5 sm:p-6">
                <DialogHeader class="border-b pb-3">
                    <DialogTitle class="text-lg font-bold flex items-center gap-2">
                        <BookOpen class="h-5 w-5 text-primary" />
                        {{ isEditMode ? 'Edit Mata Kuliah' : 'Tambah Mata Kuliah' }}
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground">
                        {{ isEditMode ? 'Perbarui kode dan nama mata kuliah.' : 'Masukkan data mata kuliah kurikulum baru ke dalam sistem.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="flex flex-col gap-4 py-3">
                    <div class="space-y-1">
                        <label for="kode" class="block text-xs font-semibold text-foreground">
                            Kode Mata Kuliah <span class="text-destructive">*</span>
                        </label>
                        <input type="text" id="kode" v-model="form.kode"
                            class="w-full rounded-md border border-input px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground font-mono"
                            :class="{ 'border-destructive ring-1 ring-destructive': form.errors.kode }"
                            placeholder="Contoh: E11.4301" />
                        <div v-if="form.errors.kode" class="text-xs text-destructive mt-0.5">
                            {{ form.errors.kode }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="nama" class="block text-xs font-semibold text-foreground">
                            Nama Mata Kuliah <span class="text-destructive">*</span>
                        </label>
                        <input type="text" id="nama" v-model="form.nama"
                            class="w-full rounded-md border border-input px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-destructive ring-1 ring-destructive': form.errors.nama }"
                            placeholder="Contoh: Kerja Praktik" />
                        <div v-if="form.errors.nama" class="text-xs text-destructive mt-0.5">
                            {{ form.errors.nama }}
                        </div>
                    </div>

                    <div v-if="is_koordinator_scope" class="rounded-lg bg-muted/50 border border-border/60 p-3 text-[11px] text-muted-foreground">
                        Kode mata kuliah baru harus diawali kode Program Studi yang Anda kelola:
                        <strong class="text-foreground font-mono">
                            {{ (managed_prodis || []).map((p) => p.kode).join(', ') }}
                        </strong>.
                    </div>
                    <div v-else class="rounded-lg bg-muted/50 border border-border/60 p-3 text-[11px] text-muted-foreground">
                        Penugasan dosen koordinator untuk mata kuliah ini diatur per Program Studi melalui menu
                        <Link href="/prodi" class="font-semibold text-primary hover:underline">Program Studi</Link>
                        berdasarkan kode mata kuliah (contoh: <span class="font-mono">E12...</span> untuk Teknik Industri, <span class="font-mono">EF...</span> untuk seluruh prodi kode <span class="font-mono">E</span>).
                    </div>

                    <DialogFooter class="border-t pt-3 mt-2 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isModalOpen = false"
                            class="cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="cursor-pointer">
                            {{ form.processing ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Tambahkan Mata Kuliah') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
