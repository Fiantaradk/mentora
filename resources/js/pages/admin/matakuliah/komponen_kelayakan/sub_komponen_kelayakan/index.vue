<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import { ShieldCheck, Plus, Star } from '@lucide/vue';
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
    sub_komponen?: string;
    is_kritis?: boolean;
    urutan?: number;
    komponen_kelayakan_id?: number;
}

interface KomponenKelayakan {
    id: number;
    komponen?: string;
    matakuliah_id?: number;
}

interface Matakuliah {
    id: number;
    nama?: string;
}

const props = defineProps<{
    sub_komponen_kelayakan?: Item[];
    komponen_kelayakan?: KomponenKelayakan;
    matakuliah?: Matakuliah;
}>();

const subKomponenList = computed<Item[]>(() => props.sub_komponen_kelayakan || []);
const komponenId = computed<number>(() => props.komponen_kelayakan?.id ? Number(props.komponen_kelayakan.id) : 0);
const komponenName = computed<string>(() => props.komponen_kelayakan?.komponen || '-');
const matakuliahId = computed<number>(() => props.komponen_kelayakan?.matakuliah_id || props.matakuliah?.id || 0);

const isModalOpen = ref(false);
const isEditMode = ref(false);
const selectedId = ref<number | null>(null);

const form = useForm({
    sub_komponen: '',
    is_kritis: false,
    urutan: '',
    komponen_kelayakan_id: komponenId.value,
});

function openCreateModal() {
    isEditMode.value = false;
    selectedId.value = null;
    form.sub_komponen = '';
    form.is_kritis = false;
    const nextUrutan = subKomponenList.value.length > 0
        ? Math.max(...subKomponenList.value.map((i) => i.urutan || 0)) + 1
        : 1;
    form.urutan = String(nextUrutan);
    form.komponen_kelayakan_id = komponenId.value;
    form.clearErrors();
    isModalOpen.value = true;
}

function openEditModal(item: Item) {
    isEditMode.value = true;
    selectedId.value = item.id;
    form.sub_komponen = item.sub_komponen || '';
    form.is_kritis = Boolean(item.is_kritis);
    form.urutan = item.urutan !== undefined && item.urutan !== null ? String(item.urutan) : '';
    form.komponen_kelayakan_id = komponenId.value;
    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    if (isEditMode.value && selectedId.value) {
        form.put(`/sub-komponen-kelayakan/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Sub komponen kelayakan berhasil diupdate.');
            },
            onError: () => {
                toast.error('Gagal mengupdate sub komponen kelayakan.');
            },
        });
    } else {
        form.post('/sub-komponen-kelayakan', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Sub komponen kelayakan berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan sub komponen kelayakan.');
            },
        });
    }
}

function deleteSubKomponen(id: number) {
    if (confirm('Apakah anda yakin ingin menghapus sub komponen kelayakan ini?')) {
        router.delete(`/sub-komponen-kelayakan/${id}`, {
            onSuccess: () => {
                toast.success('Sub komponen kelayakan berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus sub komponen kelayakan.');
            },
        });
    }
}

function editSubKomponen(id: number) {
    const item = subKomponenList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteSubKomponenKelayakan = deleteSubKomponen;
    (window as any).editSubKomponenKelayakan = editSubKomponen;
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
                        title: 'Komponen Kelayakan',
                        href: `/matakuliah/${page.props.komponen_kelayakan?.matakuliah_id ?? ''}/komponen-kelayakan`,
                    },
                    {
                        title: 'Sub Komponen - ' + (page.props.komponen_kelayakan?.komponen || '-'),
                        href: `/komponen-kelayakan/${page.props.komponen_kelayakan?.id ?? ''}/sub-komponen-kelayakan`,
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
        data: 'sub_komponen',
        title: 'Item Checklist Sub Komponen',
        render: (data: string, type: any, row: Item) => {
            const star = row.is_kritis
                ? '<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border border-amber-300 mr-2">★ Kritis</span>'
                : '';
            return `<div class="flex items-start">${star}<span class="font-medium text-foreground">${data || '-'}</span></div>`;
        },
    },
    {
        data: 'is_kritis',
        title: 'Status Kritis',
        className: 'text-center',
        render: (data: boolean) =>
            data
                ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">★ Ya (Hard Gate)</span>'
                : '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs text-muted-foreground bg-muted">Biasa</span>',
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
                    <button onclick="window.editSubKomponenKelayakan(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border transition-colors cursor-pointer">
                        Edit
                    </button>
                    <button onclick="window.deleteSubKomponenKelayakan(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-destructive text-destructive-foreground hover:bg-destructive/90 border border-transparent transition-colors cursor-pointer">
                        Hapus
                    </button>
                </div>
            `;
        },
    },
];

const options = {
    responsive: true,
    pageLength: 25,
    lengthMenu: [
        [10, 25, 50, -1],
        [10, 25, 50, 'Semua'],
    ],
    language: {
        search: '',
        searchPlaceholder: 'Cari item sub komponen...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ item',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada item sub komponen ditemukan',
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

    <Head :title="`Sub Komponen Kelayakan - ${komponenName}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <a :href="`/matakuliah/${matakuliahId}/komponen-kelayakan`"
                        class="text-xs text-primary hover:underline">
                        &larr; Kembali ke Grup Komponen
                    </a>
                </div>
                <h1 class="text-xl font-semibold tracking-tight text-foreground">
                    Sub Komponen: {{ komponenName }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Kelola checklist sub komponen yang harus dievaluasi pada grup ini.
                </p>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer" @click="openCreateModal">
                    <Plus class="h-4 w-4" />
                    Tambah Item Sub Komponen
                </Button>
            </div>
        </div>

        <!-- DataTables Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="subKomponenList" :columns="columns" :options="options"
                    class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Modal Form (Tambah & Edit) -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[500px]">
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditMode ? 'Edit Item Sub Komponen' : 'Tambah Item Sub Komponen Baru' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ isEditMode ? 'Perbarui item kriteria uji kelayakan di bawah ini.' : 'Isi formulir di bawah ini untuk menambahkan kriteria uji kelayakan baru.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="flex flex-col gap-4 py-2">
                    <div>
                        <label for="sub_komponen" class="block text-sm font-medium mb-1">Item Komponen yang Harus Ada
                            *</label>
                        <textarea id="sub_komponen" v-model="form.sub_komponen" rows="3"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.sub_komponen }"
                            placeholder="Contoh: ★ Masalah berasal dari kondisi nyata"></textarea>
                        <div v-if="form.errors.sub_komponen" class="text-xs text-red-500 mt-1">
                            {{ form.errors.sub_komponen }}
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3 border rounded-lg bg-muted/30">
                        <input type="checkbox" id="is_kritis" v-model="form.is_kritis"
                            class="h-4 w-4 rounded border-input text-primary focus:ring-primary" />
                        <label for="is_kritis" class="text-sm cursor-pointer select-none">
                            <span class="font-semibold text-foreground flex items-center gap-1">
                                <Star class="h-3.5 w-3.5 fill-amber-500 text-amber-500" />
                                Item Kritis / Hard Gate (★)
                            </span>
                            <span class="block text-xs text-muted-foreground mt-0.5">
                                Jika diceklis, item ini menentukan kelayakan proyek secara langsung (kegagalan item ini
                                dihitung sebagai Item Kritis BM).
                            </span>
                        </label>
                    </div>

                    <div>
                        <label for="urutan" class="block text-sm font-medium mb-1">Urutan *</label>
                        <input type="number" id="urutan" v-model="form.urutan"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.urutan }" placeholder="Nomor urut tampilan" />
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
