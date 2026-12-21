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
    sub_komponen?: string;
    bobot?: number;
    urutan?: number;
    komponen_penilaian_id?: number;
}

interface KomponenPenilaian {
    id: number;
    komponen?: string;
    bobot?: number;
}

interface Matakuliah {
    id: number;
    nama?: string;
}

// ==============================================================================
// 5. PROPS & STATE COMPUTED
// ==============================================================================

const props = defineProps<{
    sub_komponen_penilaian?: Item[];
    komponen_penilaian?: KomponenPenilaian;
    matakuliah?: Matakuliah;
    sisaBobot?: number;
}>();

const subKomponenPenilaianList = computed<Item[]>(() => props.sub_komponen_penilaian || []);
const komponenId = computed<number>(() => props.komponen_penilaian?.id ? Number(props.komponen_penilaian.id) : 0);
const subKomponenPenilaianName = computed<string>(() => props.komponen_penilaian?.komponen || '-');

// ==============================================================================
// 6. MODAL & FORM STATE
// ==============================================================================

const isModalOpen = ref(false);
const isEditMode = ref(false);
const selectedId = ref<number | null>(null);
const currentItemBobot = ref(0);

const form = useForm({
    sub_komponen: '',
    bobot: '',
    urutan: '',
    komponen_penilaian_id: komponenId.value,
});

const maxBobotAvailable = computed<number>(() => {
    if (isEditMode.value) {
        return (props.sisaBobot ?? 0) + currentItemBobot.value;
    }
    return props.sisaBobot ?? (props.komponen_penilaian?.bobot ?? 100);
});

const isBobotExceeded = computed(() => {
    const inputBobot = Number(form.bobot) || 0;
    return inputBobot > maxBobotAvailable.value;
});

function openCreateModal() {
    isEditMode.value = false;
    selectedId.value = null;
    currentItemBobot.value = 0;
    form.sub_komponen = '';
    form.bobot = '';
    form.urutan = '';
    form.komponen_penilaian_id = komponenId.value;
    form.clearErrors();
    isModalOpen.value = true;
}

function openEditModal(item: Item) {
    isEditMode.value = true;
    selectedId.value = item.id;
    currentItemBobot.value = Number(item.bobot || 0);
    form.sub_komponen = item.sub_komponen || '';
    form.bobot = item.bobot !== undefined && item.bobot !== null ? String(item.bobot) : '';
    form.urutan = item.urutan !== undefined && item.urutan !== null ? String(item.urutan) : '';
    form.komponen_penilaian_id = komponenId.value;
    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    if (isBobotExceeded.value) return;

    if (isEditMode.value && selectedId.value) {
        form.put(`/sub-komponen-penilaian/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Sub komponen penilaian berhasil diupdate.');
            },
            onError: () => {
                toast.error('Gagal mengupdate sub komponen penilaian.');
            },
        });
    } else {
        form.post('/sub-komponen-penilaian', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Sub komponen penilaian berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan sub komponen penilaian.');
            },
        });
    }
}

// ==============================================================================
// 7. FUNGSI AKSI (DELETE & EDIT VIA WINDOW)
// ==============================================================================

function deleteSubKomponenPenilaian(id: number) {
    if (confirm('Apakah anda yakin ingin menghapus sub komponen penilaian ini?')) {
        router.delete(`/sub-komponen-penilaian/${id}`, {
            onSuccess: () => {
                toast.success('Sub komponen penilaian berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus sub komponen penilaian.');
            },
        });
    }
}

function editSubKomponenPenilaian(id: number) {
    const item = subKomponenPenilaianList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteSubKomponenPenilaian = deleteSubKomponenPenilaian;
    (window as any).editSubKomponenPenilaian = editSubKomponenPenilaian;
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
                        title: 'Komponen Penilaian - ' + (page.props.matakuliah?.nama || '-'),
                        href: `/matakuliah/${page.props.matakuliah?.id ?? ''}/komponen-penilaian`,
                    },
                    {
                        title: 'Sub Komponen Penilaian - ' + (page.props.komponen_penilaian?.komponen || '-'),
                        href: `/komponen-penilaian/${page.props.komponen_penilaian?.id ?? ''}/sub-komponen-penilaian`,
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
        data: 'sub_komponen',
        title: 'Sub Komponen Penilaian',
        render: (data: string) =>
            `<span class="font-medium text-foreground">${data || '-'}</span>`,
    },
    {
        data: 'bobot',
        title: 'Bobot',
        className: 'text-center',
        render: (data: any) =>
            data !== undefined && data !== null
                ? `<span class="text-center text-sm font-semibold">${data}%</span>`
                : '<span class="text-muted-foreground/60">-</span>',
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
                    <button onclick="window.editSubKomponenPenilaian(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border transition-colors cursor-pointer">
                        Edit
                    </button>
                    <button onclick="window.deleteSubKomponenPenilaian(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-destructive text-destructive-foreground hover:bg-destructive/90 border border-transparent transition-colors cursor-pointer">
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
        searchPlaceholder: 'Cari sub komponen...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ sub komponen',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada data sub komponen yang ditemukan',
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
    <Head :title="`Sub Komponen Penilaian - ${subKomponenPenilaianName}`" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-foreground">
                    Sub Komponen Penilaian - {{ subKomponenPenilaianName }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Kelola data sub komponen penilaian. Sisa bobot tersedia: <strong>{{ props.sisaBobot ?? 100 }}%</strong>
                </p>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer" @click="openCreateModal">
                    <BookOpen class="h-4 w-4" />
                    Tambah Sub Komponen Penilaian
                </Button>
            </div>
        </div>

        <!-- DataTables Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="subKomponenPenilaianList" :columns="columns" :options="options"
                    class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Modal Form (Tambah & Edit) -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[450px]">
                <DialogHeader>
                    <DialogTitle>{{ isEditMode ? 'Edit Sub Komponen Penilaian' : 'Tambah Sub Komponen Penilaian Baru' }}</DialogTitle>
                    <DialogDescription>
                        {{ isEditMode ? 'Ubah sub komponen penilaian di bawah ini.' : 'Isi formulir di bawah ini untuk menambahkan sub komponen penilaian baru.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="flex flex-col gap-4 py-2">
                    <div>
                        <label for="sub_komponen" class="block text-sm font-medium mb-1">Sub Komponen *</label>
                        <input type="text" id="sub_komponen" v-model="form.sub_komponen"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.sub_komponen }"
                            placeholder="Masukkan sub komponen penilaian" />
                        <div v-if="form.errors.sub_komponen" class="text-xs text-red-500 mt-1">
                            {{ form.errors.sub_komponen }}
                        </div>
                    </div>

                    <div>
                        <label for="bobot" class="block text-sm font-medium mb-1">Bobot (%) *</label>
                        <input type="number" id="bobot" v-model="form.bobot" min="1" :max="maxBobotAvailable"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.bobot || isBobotExceeded }"
                            placeholder="Masukkan bobot (contoh: 20)" />
                        <div class="mt-1 flex items-center justify-between text-xs">
                            <span class="text-muted-foreground">
                                Sisa bobot maksimal tersedia: <strong class="text-foreground">{{ maxBobotAvailable }}%</strong>
                            </span>
                        </div>
                        <div v-if="isBobotExceeded" class="text-xs text-red-500 mt-1 font-medium">
                            Bobot ({{ form.bobot }}%) melebihi sisa bobot tersedia ({{ maxBobotAvailable }}%). Total bobot tidak boleh melebihi bobot komponen utama.
                        </div>
                        <div v-else-if="form.errors.bobot" class="text-xs text-red-500 mt-1">
                            {{ form.errors.bobot }}
                        </div>
                    </div>

                    <div>
                        <label for="urutan" class="block text-sm font-medium mb-1">Urutan *</label>
                        <input type="number" id="urutan" v-model="form.urutan"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.urutan }"
                            placeholder="Masukkan urutan tampilan" />
                        <div v-if="form.errors.urutan" class="text-xs text-red-500 mt-1">
                            {{ form.errors.urutan }}
                        </div>
                    </div>

                    <DialogFooter class="mt-4 flex justify-end gap-2">
                        <Button type="button" variant="outline" @click="isModalOpen = false">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="form.processing || isBobotExceeded">
                            {{ form.processing ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Simpan') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
