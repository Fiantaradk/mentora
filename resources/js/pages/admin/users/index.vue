<script setup lang="ts">
/**
 * ==============================================================================
 * MODUL MANAJEMEN USER - HALAMAN INDEX (DAFTAR USER)
 * ==============================================================================
 */

// 1. IMPORT DEPENDENSI TERKAIT INERTIA & VUE
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

// 2. IMPORT DATATABLES (VUE 3 DATATABLES INTEGRATION)
import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

// 3. IMPORT ICON & KOMPONEN UI (LUCIDE & SHADCN/SONNER)
import {
    Users,
    UserPlus,
    FileSpreadsheet,
    Download,
    Upload,
    GraduationCap,
    UserCheck,
    Shield,
    Layers,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import SearchableSelect, { type OptionItem } from '@/components/SearchableSelect.vue';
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

interface RoleItem {
    id: number;
    name: string;
}

interface Mahasiswa {
    id?: number;
    tempat_lahir?: string;
    tanggal_lahir?: string;
    profile?: string;
}

interface UserItem {
    id: number;
    name: string;
    npp_nim?: string | null;
    phone?: string | null;
    email: string;
    created_at?: string | null;
    mahasiswa?: Mahasiswa | null;
    roles?: RoleItem[];
}

interface PeriodeItem {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active?: boolean;
}

interface MatakuliahItem {
    id: number;
    kode: string;
    nama: string;
}

// ==============================================================================
// 5. PROPS & STATE COMPUTED
// ==============================================================================

const props = defineProps<{
    users?: UserItem[];
    periode?: PeriodeItem[];
    matakuliah?: MatakuliahItem[];
}>();

const userList = computed<UserItem[]>(() => props.users || []);

const selectedRoleFilter = ref<'all' | 'mahasiswa' | 'dosen' | 'admin'>('all');

const filteredUserList = computed<UserItem[]>(() => {
    if (selectedRoleFilter.value === 'all') return userList.value;
    if (selectedRoleFilter.value === 'mahasiswa') {
        return userList.value.filter(
            (u) => u.mahasiswa || u.roles?.some((r) => r.name.toLowerCase() === 'mahasiswa')
        );
    }
    if (selectedRoleFilter.value === 'dosen') {
        return userList.value.filter((u) =>
            u.roles?.some((r) =>
                ['dosen', 'koordinator kp', 'koordinator ta', 'koordinator mbkm', 'kaprodi'].includes(
                    r.name.toLowerCase()
                )
            )
        );
    }
    if (selectedRoleFilter.value === 'admin') {
        return userList.value.filter((u) =>
            u.roles?.some((r) =>
                ['super admin', 'admin'].includes(r.name.toLowerCase())
            )
        );
    }
    return userList.value;
});

// Metric stats
const totalUsers = computed(() => userList.value.length);
const totalMahasiswa = computed(
    () =>
        userList.value.filter(
            (u) => u.mahasiswa || u.roles?.some((r) => r.name.toLowerCase() === 'mahasiswa')
        ).length
);
const totalDosen = computed(
    () =>
        userList.value.filter((u) =>
            u.roles?.some((r) =>
                ['dosen', 'koordinator kp', 'koordinator ta', 'koordinator mbkm', 'kaprodi'].includes(
                    r.name.toLowerCase()
                )
            )
        ).length
);
const totalAdmin = computed(
    () =>
        userList.value.filter((u) =>
            u.roles?.some((r) =>
                ['super admin', 'admin'].includes(r.name.toLowerCase())
            )
        ).length
);

const periodeOptions = computed<OptionItem[]>(() =>
    (props.periode || []).map((p) => ({
        value: p.id,
        label: `${p.tahun_ajaran} (${p.semester})`,
    }))
);

const matakuliahOptions = computed<OptionItem[]>(() =>
    (props.matakuliah || []).map((m) => ({
        value: m.id,
        label: `${m.kode} - ${m.nama}`,
    }))
);

// ==============================================================================
// 6. IMPORT EXCEL MODAL & FORM
// ==============================================================================

const isImportModalOpen = ref(false);

const importForm = useForm({
    file: null as File | null,
    periode_id: '' as string | number,
    matakuliah_id: '' as string | number,
});

function openImportModal() {
    importForm.reset();
    importForm.clearErrors();
    isImportModalOpen.value = true;
}

function handleFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files.length > 0) {
        importForm.file = target.files[0];
    }
}

function submitImport() {
    if (!importForm.file) {
        toast.error('Silakan pilih file Excel terlebih dahulu.');
        return;
    }

    importForm.post('/user/import', {
        forceFormData: true,
        onSuccess: (page) => {
            isImportModalOpen.value = false;
            importForm.reset();
            toast.success(page.props.flash?.success || 'Import data user berhasil.');
        },
        onError: () => {
            toast.error('Gagal mengimport data user. Periksa kembali format file dan input formulir.');
        },
    });
}

// ==============================================================================
// 7. FUNGSI AKSI (DELETE USER VIA GLOBAL WINDOW FOR DATATABLES)
// ==============================================================================

function deleteUser(id: number) {
    const user = userList.value.find((u) => u.id === id);
    const label = user ? `${user.name} (${user.email})` : 'pengguna ini';

    if (confirm(`Apakah Anda yakin ingin menghapus user "${label}"? Seluruh data akses dan relasi akan terhapus.`)) {
        router.delete(`/user/${id}`, {
            onSuccess: () => {
                toast.success('Pengguna berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus pengguna.');
            },
        });
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteUser = deleteUser;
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
                title: 'Manajemen User',
                href: '/user',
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
        data: 'name',
        title: 'Nama Pengguna',
        render: (data: string, type: any, row: UserItem) => `
            <div class="flex flex-col">
                <span class="font-semibold text-foreground tracking-tight">${data || '-'}</span>
                <span class="text-xs text-muted-foreground">${row.email || '-'}</span>
            </div>
        `,
    },
    {
        data: 'npp_nim',
        title: 'NPP / NIM',
        render: (data: string) =>
            data
                ? `<span class="inline-flex items-center px-2 py-0.5 rounded font-mono text-xs font-semibold bg-muted text-foreground border border-border">${data}</span>`
                : '<span class="text-muted-foreground/50 text-xs italic">-</span>',
    },
    {
        data: null,
        title: 'Peran & Hak Akses',
        render: (data: any, type: any, row: UserItem) => {
            if (row.roles && row.roles.length > 0) {
                return row.roles
                    .map((r) => {
                        const name = r.name;
                        const lower = name.toLowerCase();
                        let colorClass = 'bg-muted text-muted-foreground border-border';
                        if (lower.includes('super admin')) {
                            colorClass = 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20';
                        } else if (lower.includes('admin')) {
                            colorClass = 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20';
                        } else if (lower.includes('koordinator')) {
                            colorClass = 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border-indigo-500/20';
                        } else if (lower.includes('dosen')) {
                            colorClass = 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20';
                        } else if (lower.includes('mahasiswa')) {
                            colorClass = 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
                        }
                        return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium border ${colorClass}">${name}</span>`;
                    })
                    .join(' ');
            }
            if (row.mahasiswa) {
                return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">Mahasiswa</span>';
            }
            return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-muted text-muted-foreground border border-border">Staff / Pengguna</span>';
        },
    },
    {
        data: 'created_at',
        title: 'Terdaftar',
        render: (data: string) => {
            if (!data) return '<span class="text-muted-foreground/60 text-xs">-</span>';
            const date = new Date(data);
            return isNaN(date.getTime())
                ? `<span class="text-xs text-muted-foreground">${data}</span>`
                : `<span class="text-xs text-muted-foreground">${date.toLocaleDateString('id-ID', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                })}</span>`;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-right',
        render: (data: any, type: any, row: UserItem) => {
            return `
                <div class="flex items-center justify-end gap-1.5">
                    <a href="/user/${row.id}/edit" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors" title="Edit Akun">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                        <span>Edit</span>
                    </a>
                    <button onclick="window.deleteUser(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md text-destructive hover:bg-destructive/10 border border-destructive/20 transition-colors cursor-pointer" title="Hapus User">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                        <span>Hapus</span>
                    </button>
                </div>
            `;
        },
    },
];

const options = {
    responsive: true,
    pageLength: 10,
    lengthMenu: [
        [10, 25, 50, -1],
        [10, 25, 50, 'Semua'],
    ],
    language: {
        search: '',
        searchPlaceholder: 'Cari nama, NPP/NIM, atau email...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ pengguna',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada data pengguna yang sesuai',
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

    <Head title="Manajemen User & Akun - Master Data" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b pb-5">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                        <Users class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Manajemen User & Hak Akses
                        </h1>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Kelola direktori seluruh akun pengguna, verifikasi data mahasiswa, penugasan dosen, dan
                            administrasi peran.
                        </p>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" class="gap-2 cursor-pointer shadow-xs text-xs" @click="openImportModal">
                    <FileSpreadsheet class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                    Import Excel
                </Button>
                <Button as-child variant="default" class="gap-2 shadow-xs text-xs">
                    <Link href="/user/create">
                        <UserPlus class="h-4 w-4" />
                        Tambah User
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Metric KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            <div class="p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted-foreground font-medium">Total Akun</span>
                    <div class="p-1.5 rounded-md bg-muted text-muted-foreground">
                        <Users class="h-4 w-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-2xl font-bold text-foreground font-mono">{{ totalUsers }}</span>
                </div>
            </div>

            <div class="p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted-foreground font-medium">Mahasiswa</span>
                    <div class="p-1.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <GraduationCap class="h-4 w-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-2xl font-bold text-foreground font-mono">{{ totalMahasiswa }}</span>
                </div>
            </div>

            <div class="p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted-foreground font-medium">Dosen & Koord</span>
                    <div class="p-1.5 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400">
                        <UserCheck class="h-4 w-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-2xl font-bold text-foreground font-mono">{{ totalDosen }}</span>
                </div>
            </div>

            <div class="p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-muted-foreground font-medium">Administrator</span>
                    <div class="p-1.5 rounded-md bg-purple-500/10 text-purple-600 dark:text-purple-400">
                        <Shield class="h-4 w-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-2xl font-bold text-foreground font-mono">{{ totalAdmin }}</span>
                </div>
            </div>
        </div>

        <!-- Filter Segmented Tabs -->
        <div class="flex items-center gap-1.5 p-1 bg-muted/60 rounded-xl border border-border/60 w-fit">
            <button type="button" @click="selectedRoleFilter = 'all'"
                class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer"
                :class="selectedRoleFilter === 'all' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'">
                Semua User ({{ totalUsers }})
            </button>
            <button type="button" @click="selectedRoleFilter = 'mahasiswa'"
                class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer"
                :class="selectedRoleFilter === 'mahasiswa' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'">
                Mahasiswa ({{ totalMahasiswa }})
            </button>
            <button type="button" @click="selectedRoleFilter = 'dosen'"
                class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer"
                :class="selectedRoleFilter === 'dosen' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'">
                Dosen & Koordinator ({{ totalDosen }})
            </button>
            <button type="button" @click="selectedRoleFilter = 'admin'"
                class="px-3 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer"
                :class="selectedRoleFilter === 'admin' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'">
                Admin ({{ totalAdmin }})
            </button>
        </div>

        <!-- DataTables Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="filteredUserList" :columns="columns" :options="options"
                    class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Modal Import Excel Users -->
        <Dialog v-model:open="isImportModalOpen">
            <DialogContent class="sm:max-w-[480px] max-w-[calc(100vw-2rem)] p-5 sm:p-6">
                <DialogHeader class="pb-3 border-b">
                    <DialogTitle class="text-lg font-bold flex items-center gap-2">
                        <FileSpreadsheet class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                        Import User via Excel
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground mt-1">
                        Pilih Periode Akademik dan Matakuliah untuk registrasi mahasiswa otomatis, lalu unggah dokumen
                        spreadsheet.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitImport" class="flex flex-col gap-4 py-3">
                    <!-- Download Template Card -->
                    <div class="bg-muted/40 p-3 rounded-lg border border-border/70 flex items-center justify-between">
                        <div class="text-xs">
                            <span class="font-semibold block text-foreground">Template Format Excel</span>
                            <span class="text-muted-foreground text-[11px]">Unduh file template resmi sistem</span>
                        </div>
                        <Button as-child variant="outline" size="sm" class="gap-1.5 cursor-pointer h-8 text-xs">
                            <a href="/user/template" target="_blank" download>
                                <Download class="h-3.5 w-3.5" />
                                Unduh Template
                            </a>
                        </Button>
                    </div>

                    <!-- Periode Akademik -->
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            Periode Akademik <span class="text-destructive">*</span>
                        </label>
                        <SearchableSelect v-model="importForm.periode_id" :options="periodeOptions"
                            placeholder="Pilih Periode Akademik..." :error="importForm.errors.periode_id" />
                        <p v-if="importForm.errors.periode_id" class="text-[11px] text-destructive">
                            {{ importForm.errors.periode_id }}
                        </p>
                    </div>

                    <!-- Matakuliah -->
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            Matakuliah <span class="text-destructive">*</span>
                        </label>
                        <SearchableSelect v-model="importForm.matakuliah_id" :options="matakuliahOptions"
                            placeholder="Pilih Matakuliah..." :error="importForm.errors.matakuliah_id" />
                        <p v-if="importForm.errors.matakuliah_id" class="text-[11px] text-destructive">
                            {{ importForm.errors.matakuliah_id }}
                        </p>
                    </div>

                    <!-- File Input -->
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            File Spreadsheet (.xlsx, .xls, .csv) <span class="text-destructive">*</span>
                        </label>
                        <input type="file" accept=".xlsx, .xls, .csv" @change="handleFileChange"
                            class="w-full text-xs text-muted-foreground file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-primary-foreground hover:file:bg-primary/90 border border-input rounded-md p-1 bg-background cursor-pointer" />
                        <p v-if="importForm.errors.file" class="text-[11px] text-destructive">
                            {{ importForm.errors.file }}
                        </p>
                    </div>

                    <DialogFooter class="pt-3 border-t flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isImportModalOpen = false"
                            class="cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="importForm.processing"
                            class="cursor-pointer gap-1.5">
                            <Upload class="h-3.5 w-3.5" />
                            {{ importForm.processing ? 'Mengimport...' : 'Mulai Import' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
