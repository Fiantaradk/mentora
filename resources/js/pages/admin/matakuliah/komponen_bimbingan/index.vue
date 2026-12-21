<script setup lang="ts">
// 1. IMPORT DEPENDENSI TERKAIT INERTIA & VUE
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

// 2. IMPORT DATATABLES (VUE 3 DATATABLES INTEGRATION)
import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

// 3. IMPORT ICON & KOMPONEN UI (LUCIDE & SHADCN/SONNER/DIALOG)
import { BookOpen } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { toast } from 'vue-sonner';
import AppLayout from '@/layouts/AppLayout.vue';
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

interface Item {
    id: number;
    komponen?: string;
    urutan?: number;
    matakuliah_id?: number;
}

interface Matakuliah {
    id: number;
    nama?: string;
    kode?: string;
}

// ==============================================================================
// 5. PROPS & STATE COMPUTED
// ==============================================================================

const props = defineProps<{
    komponen_bimbingan?: Item[];
    matakuliah?: Matakuliah;
}>();

const komponenBimbinganList = computed<Item[]>(() => props.komponen_bimbingan || []);
const matakuliahName = computed<string>(() => props.matakuliah?.nama || '-');
const matakuliahId = computed<number>(() => props.matakuliah?.id ? Number(props.matakuliah.id) : 0);

// ==============================================================================
// 6. MODAL & FORM STATE
// ==============================================================================

const isModalOpen = ref(false);
const isEditMode = ref(false);
const selectedId = ref<number | null>(null);

const form = useForm({
    komponen: '',
    urutan: '',
    matakuliah_id: matakuliahId.value,
});

function openCreateModal() {
    isEditMode.value = false;
    selectedId.value = null;
    form.komponen = '';
    form.urutan = '';
    form.matakuliah_id = matakuliahId.value;
    form.clearErrors();
    isModalOpen.value = true;
}

function openEditModal(item: Item) {
    isEditMode.value = true;
    selectedId.value = item.id;
    form.komponen = item.komponen || '';
    form.urutan = item.urutan !== undefined && item.urutan !== null ? String(item.urutan) : '';
    form.matakuliah_id = matakuliahId.value;
    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    if (isEditMode.value && selectedId.value) {
        form.put(`/komponen-bimbingan/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Komponen bimbingan berhasil diupdate.');
            },
            onError: () => {
                toast.error('Gagal mengupdate komponen bimbingan.');
            },
        });
    } else {
        form.post('/komponen-bimbingan', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Komponen bimbingan berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan komponen bimbingan.');
            },
        });
    }
}

// ==============================================================================
// 7. FUNGSI AKSI (DELETE & EDIT VIA WINDOW)
// ==============================================================================

function deleteKomponenBimbingan(id: number) {
    if (confirm('Apakah anda yakin ingin menghapus komponen bimbingan ini?')) {
        router.delete(`/komponen-bimbingan/${id}`, {
            onSuccess: () => {
                toast.success('Komponen bimbingan berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus komponen bimbingan.');
            },
        });
    }
}

function editKomponenBimbingan(id: number) {
    const item = komponenBimbinganList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteKomponenBimbingan = deleteKomponenBimbingan;
    (window as any).editKomponenBimbingan = editKomponenBimbingan;
}

// ==============================================================================
// 8. OPSI LAYOUT & BREADCRUMBS
// ==============================================================================
defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    {
                        title: 'Matakuliah',
                        href: '/matakuliah',
                    },
                    {
                        title: (page.props.matakuliah?.nama || '-') + ' / Komponen Bimbingan',
                        href: `/matakuliah/${page.props.matakuliah?.id ?? ''}/komponen-bimbingan`,
                    },
                ],
            },
            () => page,
        ),
});

// ==============================================================================
// 9. KONFIGURASI KOLOM DATATABLES
// ==============================================================================
const columns = [
    {
        data: null,
        title: '#',
        width: '50px',
        orderable: false,
        className: 'text-center text-muted-foreground font-mono text-xs',
        render: (data: any, type: any, row: any, meta: any) => meta.row + 1,
    },
    {
        data: 'komponen',
        title: 'Komponen Bimbingan',
        render: (data: string) =>
            `<span class="font-medium text-foreground">${data || '-'}</span>`,
    },
    {
        data: 'urutan',
        title: 'Urutan',
        className: 'text-center',
        render: (data: any) =>
            data !== undefined && data !== null
                ? `<code class="text-center font-mono text-sm">${data}</code>`
                : '<span class="text-muted-foreground/60">-</span>',
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-center',
        render: (data: any, type: any, row: Item) => {
            return `
                <div class="flex items-center justify-center gap-1.5">
                    <button onclick="window.editKomponenBimbingan(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border transition-colors cursor-pointer">
                        Edit
                    </button>
                    <button onclick="window.deleteKomponenBimbingan(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-destructive text-destructive-foreground hover:bg-destructive/90 border border-transparent transition-colors cursor-pointer">
                        Hapus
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
        searchPlaceholder: 'Cari komponen...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ komponen',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada data komponen yang ditemukan',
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

    <Head :title="`Komponen Bimbingan - ${matakuliahName}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-foreground">
                    Komponen Bimbingan - {{ matakuliahName }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Kelola data komponen bimbingan.
                </p>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer" @click="openCreateModal">
                    <BookOpen class="h-4 w-4" />
                    Tambah Komponen Bimbingan
                </Button>
            </div>
        </div>

        <!-- DataTables Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="komponenBimbinganList" :columns="columns" :options="options"
                    class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Modal Form (Tambah & Edit) -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[425px]">
                <DialogHeader>
                    <DialogTitle>{{ isEditMode ? 'Edit Komponen Bimbingan' : 'Tambah Komponen Bimbingan Baru' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ isEditMode ? 'Ubah komponen bimbingan di bawah ini.' : 'Isi formulir di bawah ini untuk menambahkan komponen bimbingan baru.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="flex flex-col gap-4 py-2">
                    <div>
                        <label for="komponen" class="block text-sm font-medium mb-1">Komponen *</label>
                        <input type="text" id="komponen" v-model="form.komponen"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.komponen }"
                            placeholder="Masukkan komponen bimbingan" />
                        <div v-if="form.errors.komponen" class="text-xs text-red-500 mt-1">
                            {{ form.errors.komponen }}
                        </div>
                    </div>

                    <div>
                        <label for="urutan" class="block text-sm font-medium mb-1">Urutan *</label>
                        <input type="number" id="urutan" v-model="form.urutan"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.urutan }"
                            placeholder="Masukkan urutan komponen bimbingan" />
                        <div v-if="form.errors.urutan" class="text-xs text-red-500 mt-1">
                            {{ form.errors.urutan }}
                        </div>
                    </div>

                    <DialogFooter class="mt-4 flex justify-end gap-2">
                        <Button type="button" variant="outline" @click="isModalOpen = false">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Simpan') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
