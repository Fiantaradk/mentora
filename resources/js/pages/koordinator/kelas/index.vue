<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import {
    School,
    Plus,
    FileSpreadsheet,
    Download,
    Upload,
    Users,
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

interface KelasItem {
    id: number;
    matakuliah_id: number;
    matakuliah: string;
    periode_id: number;
    periode: string;
    koordinator_id: number;
    koordinator: string;
    dosen_id: number;
    dosen: string;
    tipe_kelas: string;
}

const props = defineProps<{
    kelas?: KelasItem[];
    matakuliah_options?: OptionItem[];
    periode_options?: OptionItem[];
    user_options?: OptionItem[];
}>();

const kelasList = computed<KelasItem[]>(() => props.kelas || []);
const matakuliahOptions = computed(() => props.matakuliah_options || []);
const periodeOptions = computed(() => props.periode_options || []);
const userOptions = computed(() => props.user_options || []);

const selectedTypeFilter = ref<'all' | 'Grup' | 'Individu'>('all');

const totalKelas = computed(() => kelasList.value.length);
const totalGrup = computed(() => kelasList.value.filter((k) => k.tipe_kelas === 'Grup').length);
const totalIndividu = computed(() => kelasList.value.filter((k) => k.tipe_kelas !== 'Grup').length);

const filteredKelas = computed(() => {
    if (selectedTypeFilter.value === 'Grup') {
        return kelasList.value.filter((k) => k.tipe_kelas === 'Grup');
    }
    if (selectedTypeFilter.value === 'Individu') {
        return kelasList.value.filter((k) => k.tipe_kelas !== 'Grup');
    }
    return kelasList.value;
});

// Modal state
const isModalOpen = ref(false);
const isEditMode = ref(false);
const selectedId = ref<number | null>(null);

const form = useForm({
    matakuliah_id: '' as string | number,
    periode_id: '' as string | number,
    dosen_id: '' as string | number,
    tipe_kelas: 'Grup',
});

function openCreateModal() {
    isEditMode.value = false;
    selectedId.value = null;
    form.matakuliah_id = '';
    form.periode_id = '';
    form.dosen_id = '';
    form.tipe_kelas = 'Grup';
    form.clearErrors();
    isModalOpen.value = true;
}

function openEditModal(item: KelasItem) {
    isEditMode.value = true;
    selectedId.value = item.id;
    form.matakuliah_id = item.matakuliah_id || '';
    form.periode_id = item.periode_id || '';
    form.dosen_id = item.dosen_id || '';
    form.tipe_kelas = item.tipe_kelas || 'Grup';
    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    if (isEditMode.value && selectedId.value) {
        form.put(`/kelas/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Kelas bimbingan berhasil diperbarui.');
            },
            onError: () => {
                toast.error('Gagal memperbarui kelas. Periksa kelengkapan formulir.');
            },
        });
    } else {
        form.post('/kelas', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Kelas bimbingan baru berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan kelas baru. Periksa kelengkapan formulir.');
            },
        });
    }
}

// Import Excel Modal
const isImportModalOpen = ref(false);
const importForm = useForm({
    periode_id: '' as string | number,
    file: null as File | null,
});

function openImportModal() {
    importForm.reset();
    importForm.clearErrors();
    isImportModalOpen.value = true;
}

function handleFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        importForm.file = target.files[0];
    }
}

function submitImport() {
    if (!importForm.file) {
        toast.error('Silakan pilih file spreadsheet terlebih dahulu.');
        return;
    }
    if (!importForm.periode_id) {
        toast.error('Silakan pilih periode akademik terlebih dahulu.');
        return;
    }

    importForm.post('/kelas/import', {
        forceFormData: true,
        onSuccess: (page) => {
            const flash = page.props.flash;
            if (flash?.error) {
                toast.error(flash.error);
                return;
            }

            isImportModalOpen.value = false;
            importForm.reset();
            toast.success(flash?.success || 'Data kelas dan peserta berhasil di-import.');

            if (flash?.warning) {
                toast.warning(flash.warning);
            }
        },
        onError: () => {
            toast.error('Gagal mengimport data. Periksa format file Anda.');
        },
    });
}

function deleteKelas(id: number) {
    if (confirm('Apakah Anda yakin ingin menghapus kelas ini beserta alokasi anggotanya?')) {
        router.delete(`/kelas/${id}`, {
            onSuccess: () => {
                toast.success('Kelas berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus kelas.');
            },
        });
    }
}

function editKelas(id: number) {
    const item = kelasList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteKelas = deleteKelas;
    (window as any).editKelas = editKelas;
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Koordinator',
                href: '#',
            },
            {
                title: 'Kelas Bimbingan',
                href: '/kelas',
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
        data: 'matakuliah',
        title: 'Mata Kuliah',
        className: 'text-xs',
        render: (data: string) => `<span class="font-semibold text-foreground tracking-tight">${data || '-'}</span>`,
    },
    {
        data: 'periode',
        title: 'Periode',
        className: 'text-xs',
        render: (data: string) => `<span class="text-muted-foreground font-mono">${data || '-'}</span>`,
    },
    {
        data: 'dosen',
        title: 'Dosen Pembimbing',
        className: 'text-xs',
        render: (data: string) => `<span class="font-medium text-foreground">${data || '-'}</span>`,
    },
    {
        data: 'koordinator',
        title: 'Koordinator',
        className: 'text-xs',
        render: (data: string) => `<span class="text-muted-foreground">${data || '-'}</span>`,
    },
    {
        data: 'tipe_kelas',
        title: 'Model',
        className: 'text-center text-xs',
        render: (data: string) => {
            const isGroup = data === 'Grup';
            return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium ${
                isGroup
                    ? 'bg-blue-500/10 text-blue-700 dark:text-blue-400'
                    : 'bg-muted text-muted-foreground'
            }">${data || 'Grup'}</span>`;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-center',
        render: (data: any, type: any, row: KelasItem) => `
            <div class="flex items-center justify-center gap-1.5">
                <a href="/kelas/${row.id}" class="inline-flex items-center px-2 py-1 text-xs font-medium rounded border border-input bg-background hover:bg-muted text-foreground transition-colors cursor-pointer">
                    Peserta
                </a>
                <button onclick="window.editKelas(${row.id})" class="inline-flex items-center px-2 py-1 text-xs font-medium rounded border border-input bg-background hover:bg-muted text-foreground transition-colors cursor-pointer">
                    Edit
                </button>
                <button onclick="window.deleteKelas(${row.id})" class="inline-flex items-center px-2 py-1 text-xs font-medium rounded border border-destructive/20 text-destructive hover:bg-destructive/10 transition-colors cursor-pointer">
                    Hapus
                </button>
            </div>
        `,
    },
];

const options = {
    responsive: true,
    pageLength: 15,
    language: {
        search: '',
        searchPlaceholder: 'Cari mata kuliah, dosen...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ kelas',
        paginate: {
            first: '«',
            previous: '‹',
            next: '›',
            last: '»',
        },
        emptyTable: 'Tidak ada data kelas yang ditemukan.',
    },
};
</script>

<template>
    <Head title="Manajemen Kelas Bimbingan" />

    <div class="flex flex-col gap-4 p-4 md:p-6 w-full">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <School class="h-5 w-5 text-primary" />
                    <span>Kelas Bimbingan</span>
                    <span class="text-xs font-normal text-muted-foreground">({{ totalKelas }})</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Kelola kelas bimbingan KP & TA, penugasan dosen pembimbing, dan plotting mahasiswa peserta.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <Button size="sm" variant="outline" class="gap-1.5 cursor-pointer text-xs h-8" @click="openImportModal">
                    <FileSpreadsheet class="h-3.5 w-3.5 text-emerald-600" />
                    Import Excel
                </Button>
                <Button size="sm" variant="default" class="gap-1.5 cursor-pointer text-xs h-8" @click="openCreateModal">
                    <Plus class="h-3.5 w-3.5" />
                    Tambah Kelas
                </Button>
            </div>
        </div>

        <!-- Filter Tabs Strip (Anti-AI-Slop: Interactive & Compact) -->
        <div class="flex items-center gap-1 border-b border-border pb-2 text-xs">
            <button
                type="button"
                @click="selectedTypeFilter = 'all'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer',
                    selectedTypeFilter === 'all'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Semua <span class="ml-1 text-[11px] text-muted-foreground">({{ totalKelas }})</span>
            </button>
            <button
                type="button"
                @click="selectedTypeFilter = 'Grup'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer',
                    selectedTypeFilter === 'Grup'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Kelas Grup <span class="ml-1 text-[11px] text-muted-foreground">({{ totalGrup }})</span>
            </button>
            <button
                type="button"
                @click="selectedTypeFilter = 'Individu'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer',
                    selectedTypeFilter === 'Individu'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Kelas Mandiri <span class="ml-1 text-[11px] text-muted-foreground">({{ totalIndividu }})</span>
            </button>
        </div>

        <!-- DataTables Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="filteredKelas" :columns="columns" :options="options" class="w-full align-middle text-xs" />
            </div>
        </div>

        <!-- Modal Tambah/Edit Kelas -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ isEditMode ? 'Edit Kelas Bimbingan' : 'Tambah Kelas Bimbingan' }}</DialogTitle>
                    <DialogDescription>
                        Tentukan mata kuliah, periode akademik, dan dosen pembimbing untuk kelas ini.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-3.5 py-1">
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            Mata Kuliah <span class="text-destructive">*</span>
                        </label>
                        <SearchableSelect
                            v-model="form.matakuliah_id"
                            :options="matakuliahOptions"
                            placeholder="Pilih Mata Kuliah..."
                            :error="form.errors.matakuliah_id"
                        />
                        <p v-if="form.errors.matakuliah_id" class="text-[11px] text-destructive">
                            {{ form.errors.matakuliah_id }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            Periode Akademik <span class="text-destructive">*</span>
                        </label>
                        <SearchableSelect
                            v-model="form.periode_id"
                            :options="periodeOptions"
                            placeholder="Pilih Periode Akademik..."
                            :error="form.errors.periode_id"
                        />
                        <p v-if="form.errors.periode_id" class="text-[11px] text-destructive">
                            {{ form.errors.periode_id }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            Dosen Pembimbing <span class="text-destructive">*</span>
                        </label>
                        <SearchableSelect
                            v-model="form.dosen_id"
                            :options="userOptions"
                            placeholder="Pilih Dosen Pembimbing..."
                            :error="form.errors.dosen_id"
                        />
                        <p v-if="form.errors.dosen_id" class="text-[11px] text-destructive">
                            {{ form.errors.dosen_id }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            Tipe Kelas <span class="text-destructive">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                class="flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer text-xs transition-colors"
                                :class="form.tipe_kelas === 'Grup' ? 'border-primary bg-primary/5 font-semibold text-foreground' : 'border-input hover:bg-muted/40 text-muted-foreground'"
                            >
                                <input type="radio" value="Grup" v-model="form.tipe_kelas" class="sr-only" />
                                <Users class="h-3.5 w-3.5 text-primary" />
                                <span>Grup (Kelompok)</span>
                            </label>
                            <label
                                class="flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer text-xs transition-colors"
                                :class="form.tipe_kelas === 'Individu' ? 'border-primary bg-primary/5 font-semibold text-foreground' : 'border-input hover:bg-muted/40 text-muted-foreground'"
                            >
                                <input type="radio" value="Individu" v-model="form.tipe_kelas" class="sr-only" />
                                <Layers class="h-3.5 w-3.5 text-primary" />
                                <span>Individu (Mandiri)</span>
                            </label>
                        </div>
                    </div>

                    <DialogFooter class="border-t pt-3 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isModalOpen = false" class="cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="cursor-pointer">
                            {{ form.processing ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Buat Kelas') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Modal Import Excel Kelas -->
        <Dialog v-model:open="isImportModalOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Import Kelas & Mahasiswa Peserta</DialogTitle>
                    <DialogDescription>
                        Unggah file Excel berisi plotting kelas dan mahasiswa peserta.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitImport" class="space-y-3.5 py-1">
                    <div class="p-3 bg-muted/40 rounded-lg text-xs space-y-2">
                        <div class="font-medium text-foreground">Format Spreadsheet:</div>
                        <p class="text-[11px] text-muted-foreground leading-relaxed">
                            Pastikan file spreadsheet memiliki kolom header:
                            <code class="px-1 py-0.5 rounded bg-muted text-foreground font-mono">kode_mk</code>,
                            <code class="px-1 py-0.5 rounded bg-muted text-foreground font-mono">dosen_npp</code>,
                            dan <code class="px-1 py-0.5 rounded bg-muted text-foreground font-mono">nim_mahasiswa</code> (opsional).
                        </p>
                        <a
                            href="/kelas/template"
                            download
                            class="inline-flex items-center gap-1 text-[11px] text-primary hover:underline font-semibold"
                        >
                            <Download class="h-3 w-3" /> Unduh Template Format Excel
                        </a>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            Periode Akademik <span class="text-destructive">*</span>
                        </label>
                        <SearchableSelect
                            v-model="importForm.periode_id"
                            :options="periodeOptions"
                            placeholder="Pilih Periode Akademik..."
                            :error="importForm.errors.periode_id"
                        />
                        <p v-if="importForm.errors.periode_id" class="text-[11px] text-destructive">
                            {{ importForm.errors.periode_id }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            File Spreadsheet (.xlsx, .xls, .csv) <span class="text-destructive">*</span>
                        </label>
                        <input
                            type="file"
                            accept=".xlsx, .xls, .csv"
                            @change="handleFileChange"
                            class="w-full text-xs text-muted-foreground file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-primary-foreground hover:file:bg-primary/90 border border-input rounded-md p-1 bg-background cursor-pointer"
                        />
                        <p v-if="importForm.errors.file" class="text-[11px] text-destructive">
                            {{ importForm.errors.file }}
                        </p>
                    </div>

                    <DialogFooter class="border-t pt-3 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isImportModalOpen = false" class="cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="importForm.processing" class="gap-1.5 cursor-pointer">
                            <Upload class="h-3.5 w-3.5" />
                            {{ importForm.processing ? 'Mengimport...' : 'Mulai Import' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
