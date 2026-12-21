<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import { ShieldCheck } from '@lucide/vue';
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

interface Item {
    id: number;
    komponen?: string;
    urutan?: number;
    matakuliah_id?: number;
    sub_komponen_kelayakan_count?: number;
}

interface Matakuliah {
    id: number;
    nama?: string;
    kode?: string;
}

const props = defineProps<{
    komponen_kelayakan?: Item[];
    matakuliah?: Matakuliah;
}>();

const komponenKelayakanList = computed<Item[]>(() => props.komponen_kelayakan || []);
const matakuliahName = computed<string>(() => props.matakuliah?.nama || '-');
const matakuliahId = computed<number>(() => props.matakuliah?.id ? Number(props.matakuliah.id) : 0);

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
        form.put(`/komponen-kelayakan/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Komponen uji kelayakan berhasil diupdate.');
            },
            onError: () => {
                toast.error('Gagal mengupdate komponen uji kelayakan.');
            },
        });
    } else {
        form.post('/komponen-kelayakan', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Komponen uji kelayakan berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan komponen uji kelayakan.');
            },
        });
    }
}

function deleteKomponenKelayakan(id: number) {
    if (confirm('Apakah anda yakin ingin menghapus komponen uji kelayakan ini?')) {
        router.delete(`/komponen-kelayakan/${id}`, {
            onSuccess: () => {
                toast.success('Komponen uji kelayakan berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus komponen uji kelayakan.');
            },
        });
    }
}

function editKomponenKelayakan(id: number) {
    const item = komponenKelayakanList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteKomponenKelayakan = deleteKomponenKelayakan;
    (window as any).editKomponenKelayakan = editKomponenKelayakan;
}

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
                        title: (page.props.matakuliah?.nama || '-') + ' / Komponen Kelayakan',
                        href: `/matakuliah/${page.props.matakuliah?.id ?? ''}/komponen-kelayakan`,
                    },
                ],
            },
            () => page,
        ),
});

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
        title: 'Komponen Uji Kelayakan',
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
        data: 'sub_komponen_kelayakan_count',
        title: 'Jumlah Sub',
        className: 'text-center',
        render: (data: any) =>
            data !== undefined && data !== null
                ? `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary">${data} Sub Item</span>`
                : '<span class="text-muted-foreground/60">0 Sub Item</span>',
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-center',
        render: (data: any, type: any, row: Item) => {
            return `
                <div class="flex items-center justify-center gap-1.5">
                    <a href="/komponen-kelayakan/${row.id}/sub-komponen-kelayakan" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20 transition-colors">
                        Sub Komponen
                    </a>
                    <button onclick="window.editKomponenKelayakan(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border transition-colors cursor-pointer">
                        Edit
                    </button>
                    <button onclick="window.deleteKomponenKelayakan(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-destructive text-destructive-foreground hover:bg-destructive/90 border border-transparent transition-colors cursor-pointer">
                        Hapus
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

    <Head :title="`Komponen Kelayakan - ${matakuliahName}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-foreground">
                    Komponen Uji Kelayakan - {{ matakuliahName }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Kelola data komponen uji kelayakan untuk mata kuliah ini.
                </p>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer" @click="openCreateModal">
                    <ShieldCheck class="h-4 w-4" />
                    Tambah Komponen Kelayakan
                </Button>
            </div>
        </div>

        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="komponenKelayakanList" :columns="columns" :options="options"
                    class="w-full align-middle text-sm" />
            </div>
        </div>

        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[425px]">
                <DialogHeader>
                    <DialogTitle>{{ isEditMode ? 'Edit Komponen Uji Kelayakan' : 'Tambah Komponen Uji Kelayakan Baru' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ isEditMode ? 'Ubah komponen uji kelayakan di bawah ini.' : 'Isi formulir di bawah ini untuk menambahkan komponen uji kelayakan baru.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="flex flex-col gap-4 py-2">
                    <div>
                        <label for="komponen" class="block text-sm font-medium mb-1">Komponen *</label>
                        <input type="text" id="komponen" v-model="form.komponen"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.komponen }"
                            placeholder="Contoh: Kelayakan Draft Laporan / Kelayakan Prototype" />
                        <div v-if="form.errors.komponen" class="text-xs text-red-500 mt-1">
                            {{ form.errors.komponen }}
                        </div>
                    </div>

                    <div>
                        <label for="urutan" class="block text-sm font-medium mb-1">Urutan *</label>
                        <input type="number" id="urutan" v-model="form.urutan"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.urutan }" placeholder="Masukkan urutan komponen" />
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
