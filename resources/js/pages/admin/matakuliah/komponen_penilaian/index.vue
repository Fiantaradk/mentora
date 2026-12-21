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
    kategori_penilai?: string;
    bobot?: number;
    urutan?: number;
    matakuliah_id?: number;
}

interface Matakuliah {
    id: number;
    nama?: string;
    kode?: string;
}

interface BobotSummary {
    bobot_pembimbing: number;
    bobot_penguji: number;
    sisa_bobot_pembimbing: number;
    sisa_bobot_penguji: number;
    total_bobot: number;
    skema: 'combined_100' | 'average' | string;
    skema_label: string;
    ada_komponen_pembimbing: boolean;
    ada_komponen_penguji: boolean;
}

// ==============================================================================
// 5. PROPS & STATE COMPUTED
// ==============================================================================

const props = defineProps<{
    komponen_penilaian?: Item[];
    matakuliah?: Matakuliah;
    sisaBobot?: number;
    bobotSummary?: BobotSummary;
}>();

const komponenPenilaianList = computed<Item[]>(() => props.komponen_penilaian || []);
const matakuliahName = computed<string>(() => props.matakuliah?.nama || '-');
const matakuliahId = computed<number>(() => props.matakuliah?.id ? Number(props.matakuliah.id) : 0);

const summary = computed<BobotSummary>(() => {
    if (props.bobotSummary) {
        return props.bobotSummary;
    }

    const bobotPembimbing = komponenPenilaianList.value
        .filter((k) => (k.kategori_penilai || '').toLowerCase() === 'pembimbing')
        .reduce((sum, k) => sum + Number(k.bobot || 0), 0);
    const bobotPenguji = komponenPenilaianList.value
        .filter((k) => (k.kategori_penilai || 'penguji').toLowerCase() !== 'pembimbing')
        .reduce((sum, k) => sum + Number(k.bobot || 0), 0);
    const totalBobot = Math.round((bobotPembimbing + bobotPenguji) * 100) / 100;
    const isCombined = bobotPembimbing > 0 && bobotPenguji > 0 && totalBobot <= 100.01;

    return {
        bobot_pembimbing: bobotPembimbing,
        bobot_penguji: bobotPenguji,
        sisa_bobot_pembimbing: Math.max(0, 100 - bobotPembimbing),
        sisa_bobot_penguji: Math.max(0, 100 - bobotPenguji),
        total_bobot: totalBobot,
        skema: isCombined ? 'combined_100' : 'average',
        skema_label: isCombined
            ? 'Gabungan 100% (Pembimbing + Penguji)'
            : bobotPembimbing > 0 && bobotPenguji > 0
                ? 'Masing-masing 100% (Rata-rata Seluruh Penilai)'
                : bobotPenguji > 0
                    ? 'Penguji 100% (Rata-rata Penguji)'
                    : bobotPembimbing > 0
                        ? 'Pembimbing 100% (Rata-rata Pembimbing)'
                        : 'Belum Ada Komponen',
        ada_komponen_pembimbing: bobotPembimbing > 0,
        ada_komponen_penguji: bobotPenguji > 0,
    };
});

const skemaFormulaNote = computed<string>(() => {
    const s = summary.value;
    if (s.skema === 'combined_100') {
        return 'Nilai Akhir = Nilai Pembimbing + Rata-rata Penguji';
    }
    if (s.ada_komponen_pembimbing && s.ada_komponen_penguji) {
        return 'Nilai Akhir = Rata-rata (Pembimbing & Seluruh Penguji)';
    }
    if (s.ada_komponen_penguji) {
        return 'Nilai Akhir = Rata-rata Nilai Penguji';
    }
    if (s.ada_komponen_pembimbing) {
        return 'Nilai Akhir = Rata-rata Nilai Pembimbing';
    }
    return 'Tambahkan komponen penilaian (maks 100% per kategori penilai).';
});

const skemaWarningNote = computed<string | null>(() => {
    const s = summary.value;
    if (!s.ada_komponen_pembimbing && !s.ada_komponen_penguji) return null;
    if (s.skema === 'combined_100' && Math.abs(s.total_bobot - 100) > 0.01) {
        return `Total bobot gabungan saat ini ${s.total_bobot}% (belum 100%). Lengkapi sisa ${(100 - s.total_bobot).toFixed(0)}% agar nilai maksimal mencapai 100.`;
    }
    if (s.skema === 'average' && s.ada_komponen_pembimbing && s.ada_komponen_penguji) {
        if (Math.abs(s.bobot_pembimbing - 100) > 0.01 || Math.abs(s.bobot_penguji - 100) > 0.01) {
            return `Skema Masing-masing 100% aktif, namun Pembimbing (${s.bobot_pembimbing}%) atau Penguji (${s.bobot_penguji}%) belum mencapai 100%.`;
        }
    }
    if (s.skema === 'average' && !s.ada_komponen_pembimbing && Math.abs(s.bobot_penguji - 100) > 0.01) {
        return `Total bobot Penguji saat ini ${s.bobot_penguji}% (belum 100%).`;
    }
    return null;
});

// ==============================================================================
// 6. MODAL & FORM STATE
// ==============================================================================

const isModalOpen = ref(false);
const isEditMode = ref(false);
const selectedId = ref<number | null>(null);
const currentItemBobot = ref(0);
const currentItemKategori = ref<string>('');

const form = useForm({
    komponen: '',
    kategori_penilai: '',
    bobot: '',
    urutan: '',
    matakuliah_id: matakuliahId.value,
});

const selectedKategoriLabel = computed<string>(() => {
    if (form.kategori_penilai === 'pembimbing') return 'Pembimbing';
    if (form.kategori_penilai === 'penguji') return 'Penguji';
    return 'kategori terpilih';
});

const maxBobotAvailable = computed<number>(() => {
    const kategori = (form.kategori_penilai || '').toLowerCase();
    if (!kategori) {
        return 100;
    }

    const baseRemaining = kategori === 'pembimbing'
        ? summary.value.sisa_bobot_pembimbing
        : summary.value.sisa_bobot_penguji;

    const adjusted = isEditMode.value && currentItemKategori.value.toLowerCase() === kategori
        ? baseRemaining + currentItemBobot.value
        : baseRemaining;

    return Math.min(100, Math.round(Math.max(0, adjusted) * 100) / 100);
});

const isBobotExceeded = computed(() => {
    const inputBobot = Number(form.bobot) || 0;
    return inputBobot > maxBobotAvailable.value;
});

function openCreateModal() {
    isEditMode.value = false;
    selectedId.value = null;
    currentItemBobot.value = 0;
    currentItemKategori.value = '';
    form.komponen = '';
    form.kategori_penilai = '';
    form.bobot = '';
    form.urutan = '';
    form.matakuliah_id = matakuliahId.value;
    form.clearErrors();
    isModalOpen.value = true;
}

function openEditModal(item: Item) {
    isEditMode.value = true;
    selectedId.value = item.id;
    currentItemBobot.value = Number(item.bobot || 0);
    currentItemKategori.value = (item.kategori_penilai || '').toLowerCase();
    form.komponen = item.komponen || '';
    form.kategori_penilai = item.kategori_penilai || '';
    form.bobot = item.bobot !== undefined && item.bobot !== null ? String(item.bobot) : '';
    form.urutan = item.urutan !== undefined && item.urutan !== null ? String(item.urutan) : '';
    form.matakuliah_id = matakuliahId.value;
    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    if (isBobotExceeded.value) return;

    if (isEditMode.value && selectedId.value) {
        form.put(`/komponen-penilaian/${selectedId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Komponen penilaian berhasil diupdate.');
            },
            onError: () => {
                toast.error('Gagal mengupdate komponen penilaian.');
            },
        });
    } else {
        form.post('/komponen-penilaian', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Komponen penilaian berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan komponen penilaian.');
            },
        });
    }
}

// ==============================================================================
// 7. FUNGSI AKSI (DELETE & EDIT VIA WINDOW)
// ==============================================================================

function deleteKomponenPenilaian(id: number) {
    if (confirm('Apakah anda yakin ingin menghapus komponen penilaian ini?')) {
        router.delete(`/komponen-penilaian/${id}`, {
            onSuccess: () => {
                toast.success('Komponen penilaian berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus komponen penilaian.');
            },
        });
    }
}

function editKomponenPenilaian(id: number) {
    const item = komponenPenilaianList.value.find((p) => p.id === id);
    if (item) {
        openEditModal(item);
    }
}

if (typeof window !== 'undefined') {
    (window as any).deleteKomponenPenilaian = deleteKomponenPenilaian;
    (window as any).editKomponenPenilaian = editKomponenPenilaian;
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
        title: 'Komponen Penilaian',
        render: (data: string) =>
            `<span class="font-medium text-foreground">${data || '-'}</span>`,
    },
    {
        data: 'kategori_penilai',
        title: 'Kategori Penilai',
        render: (data: string) =>
            `<span class="text-muted-foreground capitalize">${data || '-'}</span>`,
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
                    <a href="/komponen-penilaian/${row.id}/sub-komponen-penilaian" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20 transition-colors">
                        Sub Komponen
                    </a>
                    <button onclick="window.editKomponenPenilaian(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border transition-colors cursor-pointer">
                        Edit
                    </button>
                    <button onclick="window.deleteKomponenPenilaian(${row.id})" class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-md bg-destructive text-destructive-foreground hover:bg-destructive/90 border border-transparent transition-colors cursor-pointer">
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
    <Head :title="`Komponen Penilaian - ${matakuliahName}`" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-foreground">
                    Komponen Penilaian - {{ matakuliahName }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Kelola bobot komponen per kategori penilai (maksimal 100% per kategori). Sistem otomatis mendeteksi skema Gabungan 100% atau Masing-masing 100%.
                </p>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer" @click="openCreateModal">
                    <BookOpen class="h-4 w-4" />
                    Tambah Komponen Penilaian
                </Button>
            </div>
        </div>

        <!-- Ringkasan Bobot & Skema Otomatis -->
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div class="rounded-xl border bg-card p-4 shadow-xs">
                <div class="text-xs font-medium text-muted-foreground uppercase tracking-wider">Bobot Pembimbing</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-foreground">{{ summary.bobot_pembimbing }}%</span>
                    <span class="text-xs text-muted-foreground">Sisa: <strong>{{ summary.sisa_bobot_pembimbing }}%</strong></span>
                </div>
            </div>

            <div class="rounded-xl border bg-card p-4 shadow-xs">
                <div class="text-xs font-medium text-muted-foreground uppercase tracking-wider">Bobot Penguji</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-foreground">{{ summary.bobot_penguji }}%</span>
                    <span class="text-xs text-muted-foreground">Sisa: <strong>{{ summary.sisa_bobot_penguji }}%</strong></span>
                </div>
            </div>

            <div class="rounded-xl border bg-card p-4 shadow-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted-foreground uppercase tracking-wider">Skema Penilaian Aktif</span>
                    <span
                        class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold"
                        :class="summary.skema === 'combined_100'
                            ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-200'
                            : 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200'"
                    >
                        {{ summary.skema === 'combined_100' ? 'Gabungan 100%' : 'Rata-rata Penilai' }}
                    </span>
                </div>
                <div class="mt-1 text-sm font-semibold text-foreground">{{ summary.skema_label }}</div>
                <div class="mt-0.5 text-xs text-muted-foreground">{{ skemaFormulaNote }}</div>
            </div>
        </div>

        <div
            v-if="skemaWarningNote"
            class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
        >
            {{ skemaWarningNote }}
        </div>

        <!-- DataTables Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="komponenPenilaianList" :columns="columns" :options="options"
                    class="w-full align-middle text-sm" />
            </div>
        </div>

        <!-- Modal Form (Tambah & Edit) -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[450px]">
                <DialogHeader>
                    <DialogTitle>{{ isEditMode ? 'Edit Komponen Penilaian' : 'Tambah Komponen Penilaian Baru' }}</DialogTitle>
                    <DialogDescription>
                        {{ isEditMode ? 'Ubah komponen penilaian di bawah ini.' : 'Isi formulir di bawah ini untuk menambahkan komponen penilaian baru.' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="flex flex-col gap-4 py-2">
                    <div>
                        <label for="komponen" class="block text-sm font-medium mb-1">Komponen *</label>
                        <input type="text" id="komponen" v-model="form.komponen"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.komponen }"
                            placeholder="Masukkan komponen penilaian (contoh: Laporan Akhir)" />
                        <div v-if="form.errors.komponen" class="text-xs text-red-500 mt-1">
                            {{ form.errors.komponen }}
                        </div>
                    </div>

                    <div>
                        <label for="kategori_penilai" class="block text-sm font-medium mb-1">Kategori Penilai *</label>
                        <select id="kategori_penilai" v-model="form.kategori_penilai"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.kategori_penilai }">
                            <option value="">Pilih Kategori Penilai</option>
                            <option value="pembimbing">Pembimbing</option>
                            <option value="penguji">Penguji</option>
                        </select>
                        <div v-if="form.errors.kategori_penilai" class="text-xs text-red-500 mt-1">
                            {{ form.errors.kategori_penilai }}
                        </div>
                    </div>

                    <div>
                        <label for="bobot" class="block text-sm font-medium mb-1">Bobot (%) *</label>
                        <input type="number" id="bobot" v-model="form.bobot" min="1" :max="maxBobotAvailable"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                            :class="{ 'border-red-500': form.errors.bobot || isBobotExceeded }"
                            placeholder="Masukkan bobot komponen (contoh: 20)" />
                        <div class="mt-1 flex items-center justify-between text-xs">
                            <span class="text-muted-foreground">
                                Sisa bobot maksimal ({{ selectedKategoriLabel }}): <strong class="text-foreground">{{ maxBobotAvailable }}%</strong>
                            </span>
                        </div>
                        <div v-if="isBobotExceeded" class="text-xs text-red-500 mt-1 font-medium">
                            Bobot ({{ form.bobot }}%) melebihi sisa bobot kategori {{ selectedKategoriLabel }} ({{ maxBobotAvailable }}%). Maksimal 100% per kategori penilai.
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
