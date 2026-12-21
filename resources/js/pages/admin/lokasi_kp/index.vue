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
    Building2,
    MapPin,
    Plus,
    Building,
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

interface LokasiItem {
    id: number;
    nama_perusahaan?: string;
    alamat?: string | null;
}

// ==============================================================================
// 5. PROPS & STATE COMPUTED
// ==============================================================================

const props = defineProps<{
    lokasi_kp?: LokasiItem[];
}>();

const lokasiList = computed<LokasiItem[]>(() => props.lokasi_kp || []);

const totalLokasi = computed(() => lokasiList.value.length);

// ==============================================================================
// 6. MODAL & FORM STATE
// ==============================================================================

const isModalOpen = ref(false);
const isEditMode = ref(false);
const selectedId = ref<number | null>(null);

const form = useForm({
    nama_perusahaan: '',
    alamat: '',
});

function openCreateModal() {
    isEditMode.value = false;
    selectedId.value = null;
    form.nama_perusahaan = '';
    form.alamat = '';
    form.clearErrors();
    isModalOpen.value = true;
}

function openEditModal(item: LokasiItem) {
    isEditMode.value = true;
    selectedId.value = item.id;
    form.nama_perusahaan = item.nama_perusahaan || '';
    form.alamat = item.alamat || '';
    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    if (isEditMode.value && selectedId.value) {
        form.put(`/lokasi-kp/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Data instansi / lokasi KP berhasil diperbarui.');
            },
            onError: () => {
                toast.error('Gagal memperbarui data lokasi KP. Periksa input formulir.');
            },
        });
    } else {
        form.post('/lokasi-kp', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Instansi / lokasi KP berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan lokasi KP. Periksa input formulir.');
            },
        });
    }
}

// ==============================================================================
// 7. FUNGSI AKSI (DELETE & EDIT VIA WINDOW GLOBAL FOR DATATABLES)
// ==============================================================================

function deleteLokasi(id: number) {
    const item = lokasiList.value.find((p) => p.id === id);
    const label = item ? item.nama_perusahaan : 'lokasi ini';

    if (confirm(`Apakah Anda yakin ingin menghapus "${label}"? Tindakan ini tidak dapat dibatalkan.`)) {
        router.delete(`/lokasi-kp/${id}`, {
            onSuccess: () => {
                toast.success('Data lokasi KP berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus data lokasi KP.');
            },
        });
    }
}

function editLokasi(id: number) {
    const item = lokasiList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteLokasi = deleteLokasi;
    (window as any).editLokasi = editLokasi;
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
                title: 'Lokasi & Instansi KP',
                href: '/lokasi-kp',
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
        data: 'nama_perusahaan',
        title: 'Instansi / Perusahaan',
        render: (data: string) => `
            <div class="flex items-center gap-2">
                <span class="font-semibold text-foreground tracking-tight">${data || '-'}</span>
            </div>
        `,
    },
    {
        data: 'alamat',
        title: 'Alamat Lokasi',
        render: (data: string) =>
            data
                ? `<div class="max-w-md truncate text-muted-foreground text-xs leading-relaxed" title="${data}">${data}</div>`
                : '<span class="text-muted-foreground/50 text-xs italic">Alamat belum dicatat</span>',
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-right',
        render: (data: any, type: any, row: LokasiItem) => {
            return `
                <div class="flex items-center justify-end gap-1.5">
                    <button onclick="window.editLokasi(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors cursor-pointer" title="Edit Lokasi">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                        <span>Edit</span>
                    </button>
                    <button onclick="window.deleteLokasi(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-md text-destructive hover:bg-destructive/10 border border-destructive/20 transition-colors cursor-pointer" title="Hapus Lokasi">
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
        searchPlaceholder: 'Cari instansi atau alamat...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ instansi mitra',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada data instansi yang sesuai',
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

    <Head title="Lokasi & Instansi Mitra KP - Master Data" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b pb-5">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                        <Building2 class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Lokasi & Instansi Mitra KP
                        </h1>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Katalog perusahaan, dinas, dan lembaga mitra tempat pelaksanaan Kerja Praktik mahasiswa.
                        </p>
                    </div>
                </div>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer shadow-xs" @click="openCreateModal">
                    <Plus class="h-4 w-4" />
                    Tambah Instansi Mitra
                </Button>
            </div>
        </div>

        <!-- Metric KPI Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="p-3 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    <Building class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-xs text-muted-foreground font-medium block">Total Mitra Terdaftar</span>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="text-xl font-bold text-foreground font-mono">
                            {{ totalLokasi }}
                        </span>
                        <span class="text-xs text-muted-foreground">perusahaan / institusi</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="p-3 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                    <MapPin class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-xs text-muted-foreground font-medium block">Cakupan Penempatan KP</span>
                    <span class="text-xs text-foreground font-medium block mt-0.5">
                        Industri Teknologi, BUMN, Instansi Pemerintah & Swasta
                    </span>
                </div>
            </div>
        </div>

        <!-- DataTables Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="lokasiList" :columns="columns" :options="options"
                    class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Modal Form (Tambah & Edit) -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[480px] p-5 sm:p-6">
                <DialogHeader class="border-b pb-3">
                    <DialogTitle class="text-lg font-bold flex items-center gap-2">
                        <Building2 class="h-5 w-5 text-primary" />
                        {{ isEditMode ? 'Edit Instansi Mitra' : 'Tambah Instansi Mitra' }}
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground">
                        {{ isEditMode ? 'Perbarui informasi legal atau alamat instansi tempat KP.' : 'Masukkan identitas instansi / tempat pelaksanaan Kerja Praktik baru.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="flex flex-col gap-4 py-3">
                    <div class="space-y-1">
                        <label for="nama_perusahaan" class="block text-xs font-semibold text-foreground">
                            Nama Perusahaan / Instansi <span class="text-destructive">*</span>
                        </label>
                        <input type="text" id="nama_perusahaan" v-model="form.nama_perusahaan"
                            class="w-full rounded-md border border-input px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-destructive ring-1 ring-destructive': form.errors.nama_perusahaan }"
                            placeholder="Contoh: PT. Telekomunikasi Indonesia Tbk" />
                        <div v-if="form.errors.nama_perusahaan" class="text-xs text-destructive mt-0.5">
                            {{ form.errors.nama_perusahaan }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="alamat" class="block text-xs font-semibold text-foreground">
                            Alamat Kantor / Operasional <span class="text-destructive">*</span>
                        </label>
                        <textarea id="alamat" v-model="form.alamat" rows="4"
                            class="w-full rounded-md border border-input px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-destructive ring-1 ring-destructive': form.errors.alamat }"
                            placeholder="Masukkan alamat lengkap (jalan, nomor, kota, provinsi, kode pos)..."></textarea>
                        <div v-if="form.errors.alamat" class="text-xs text-destructive mt-0.5">
                            {{ form.errors.alamat }}
                        </div>
                    </div>

                    <DialogFooter class="border-t pt-3 mt-2 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isModalOpen = false"
                            class="cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="cursor-pointer">
                            {{ form.processing ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Tambahkan Mitra')
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
