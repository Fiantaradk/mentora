<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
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
import {
    GraduationCap,
    Plus,
    Layers,
    BookOpen,
    Info,
    ListOrdered,
    Pencil,
    Trash2,
    Sparkles,
    CheckCircle2,
    Hash,
} from '@lucide/vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Master Data', href: '#' },
            { title: 'Konversi MBKM', href: '/mbkm-matakuliah' },
        ],
    },
});

interface CpmkItem {
    id: number;
    mbkm_matakuliah_konversi_id: number;
    kode_cpmk: string;
    deskripsi: string;
    bobot: number;
    urutan: number;
}

interface MatakuliahOption {
    id: number;
    kode: string;
    nama: string;
}

interface MbkmMkItem {
    id: number;
    matakuliah_id?: number | null;
    matakuliah?: MatakuliahOption | null;
    kode_mk: string;
    nama_mk: string;
    sks: number;
    semester?: number | null;
    is_active: boolean;
    keterangan?: string | null;
    cpmks?: CpmkItem[];
}

const props = defineProps<{
    mbkm_matakuliah_list: MbkmMkItem[];
    matakuliah_options: MatakuliahOption[];
}>();

const searchQuery = ref('');

const filteredList = computed(() => {
    const q = searchQuery.value.toLowerCase().trim();
    if (!q) return props.mbkm_matakuliah_list;
    return props.mbkm_matakuliah_list.filter(
        (m) =>
            m.kode_mk.toLowerCase().includes(q) ||
            m.nama_mk.toLowerCase().includes(q) ||
            (m.keterangan && m.keterangan.toLowerCase().includes(q)),
    );
});

const totalMk = computed(() => props.mbkm_matakuliah_list.length);
const totalSks = computed(() =>
    props.mbkm_matakuliah_list.reduce((acc, curr) => acc + (Number(curr.sks) || 0), 0)
);
const totalCpmk = computed(() =>
    props.mbkm_matakuliah_list.reduce((acc, curr) => acc + (curr.cpmks?.length || 0), 0)
);

/* -------------------------------------------------------------------------- */
/* Modal Mata Kuliah (Create/Edit)                                            */
/* -------------------------------------------------------------------------- */
const isMkModalOpen = ref(false);
const isEditMkMode = ref(false);
const selectedMkId = ref<number | null>(null);

const mkForm = useForm({
    matakuliah_id: null as number | null,
    kode_mk: '',
    nama_mk: '',
    sks: 3,
    semester: 5,
    is_active: true,
    keterangan: '',
});

function handleMatakuliahSelect(e: Event) {
    const target = e.target as HTMLSelectElement;
    const selectedId = Number(target.value);
    if (!selectedId) return;

    const mk = props.matakuliah_options.find((item) => item.id === selectedId);
    if (mk) {
        mkForm.matakuliah_id = mk.id;
        mkForm.kode_mk = mk.kode;
        mkForm.nama_mk = mk.nama;
    }
}

function openCreateMkModal() {
    isEditMkMode.value = false;
    selectedMkId.value = null;
    mkForm.reset();
    mkForm.sks = 3;
    mkForm.semester = 5;
    mkForm.is_active = true;
    mkForm.clearErrors();
    isMkModalOpen.value = true;
}

function openEditMkModal(item: MbkmMkItem) {
    isEditMkMode.value = true;
    selectedMkId.value = item.id;
    mkForm.matakuliah_id = item.matakuliah_id || null;
    mkForm.kode_mk = item.kode_mk;
    mkForm.nama_mk = item.nama_mk;
    mkForm.sks = item.sks;
    mkForm.semester = item.semester || 5;
    mkForm.is_active = Boolean(item.is_active);
    mkForm.keterangan = item.keterangan || '';
    mkForm.clearErrors();
    isMkModalOpen.value = true;
}

function submitMkForm() {
    if (isEditMkMode.value && selectedMkId.value) {
        mkForm.put(`/mbkm-matakuliah/${selectedMkId.value}`, {
            onSuccess: () => {
                isMkModalOpen.value = false;
                mkForm.reset();
                toast.success('Mata kuliah konversi MBKM berhasil diperbarui.');
            },
            onError: () => {
                toast.error('Gagal memperbarui mata kuliah konversi MBKM.');
            },
        });
    } else {
        mkForm.post('/mbkm-matakuliah', {
            onSuccess: () => {
                isMkModalOpen.value = false;
                mkForm.reset();
                toast.success('Mata kuliah konversi MBKM berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan mata kuliah konversi MBKM.');
            },
        });
    }
}

function deleteMk(item: MbkmMkItem) {
    if (confirm(`Yakin ingin menghapus mata kuliah ${item.nama_mk} (${item.kode_mk})? Seluruh CPMK terkait juga akan terhapus.`)) {
        router.delete(`/mbkm-matakuliah/${item.id}`, {
            onSuccess: () => toast.success('Mata kuliah berhasil dihapus.'),
            onError: () => toast.error('Gagal menghapus mata kuliah.'),
        });
    }
}

/* -------------------------------------------------------------------------- */
/* Modal Kelola CPMK                                                          */
/* -------------------------------------------------------------------------- */
const isCpmkModalOpen = ref(false);
const activeMkForCpmk = ref<MbkmMkItem | null>(null);

const isEditCpmkMode = ref(false);
const selectedCpmkId = ref<number | null>(null);

const cpmkForm = useForm({
    kode_cpmk: '',
    deskripsi: '',
    bobot: 0,
    urutan: 1,
});

function openCpmkManager(mk: MbkmMkItem) {
    activeMkForCpmk.value = mk;
    resetCpmkSubForm();
    isCpmkModalOpen.value = true;
}

function resetCpmkSubForm() {
    isEditCpmkMode.value = false;
    selectedCpmkId.value = null;
    const currentCpmks = activeMkForCpmk.value?.cpmks || [];
    cpmkForm.reset();
    cpmkForm.kode_cpmk = `CPMK ${currentCpmks.length + 1}`;
    cpmkForm.urutan = currentCpmks.length + 1;
    cpmkForm.bobot = 0;
    cpmkForm.clearErrors();
}

function editCpmkItem(cpmk: CpmkItem) {
    isEditCpmkMode.value = true;
    selectedCpmkId.value = cpmk.id;
    cpmkForm.kode_cpmk = cpmk.kode_cpmk;
    cpmkForm.deskripsi = cpmk.deskripsi;
    cpmkForm.bobot = cpmk.bobot;
    cpmkForm.urutan = cpmk.urutan;
    cpmkForm.clearErrors();
}

function submitCpmkForm() {
    if (!activeMkForCpmk.value) return;

    if (isEditCpmkMode.value && selectedCpmkId.value) {
        cpmkForm.put(`/mbkm-cpmk/${selectedCpmkId.value}`, {
            onSuccess: () => {
                toast.success('CPMK berhasil diperbarui.');
                const updated = props.mbkm_matakuliah_list.find((m) => m.id === activeMkForCpmk.value?.id);
                if (updated) activeMkForCpmk.value = updated;
                resetCpmkSubForm();
            },
            onError: () => toast.error('Gagal memperbarui CPMK.'),
        });
    } else {
        cpmkForm.post(`/mbkm-matakuliah/${activeMkForCpmk.value.id}/cpmk`, {
            onSuccess: () => {
                toast.success('CPMK berhasil ditambahkan.');
                const updated = props.mbkm_matakuliah_list.find((m) => m.id === activeMkForCpmk.value?.id);
                if (updated) activeMkForCpmk.value = updated;
                resetCpmkSubForm();
            },
            onError: () => toast.error('Gagal menambahkan CPMK.'),
        });
    }
}

function deleteCpmk(cpmk: CpmkItem) {
    if (confirm(`Yakin ingin menghapus ${cpmk.kode_cpmk}?`)) {
        router.delete(`/mbkm-cpmk/${cpmk.id}`, {
            onSuccess: () => {
                toast.success('CPMK berhasil dihapus.');
                const updated = props.mbkm_matakuliah_list.find((m) => m.id === activeMkForCpmk.value?.id);
                if (updated) activeMkForCpmk.value = updated;
            },
            onError: () => toast.error('Gagal menghapus CPMK.'),
        });
    }
}
</script>

<template>
    <Head title="Konversi MK MBKM & CPMK - Master Data" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6 mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b pb-5">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                        <GraduationCap class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Konversi MK MBKM & CPMK
                        </h1>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Katalog mata kuliah rekognisi MBKM beserta pemetaan capaian pembelajaran (CPMK) untuk penilaian dosen.
                        </p>
                    </div>
                </div>
            </div>
            <div>
                <Button variant="default" class="gap-2 cursor-pointer shadow-xs" @click="openCreateMkModal">
                    <Plus class="h-4 w-4" />
                    Tambah MK Konversi
                </Button>
            </div>
        </div>

        <!-- Metric KPI Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="p-3 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                    <BookOpen class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-xs text-muted-foreground font-medium block">Total MK Konversi</span>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="text-xl font-bold text-foreground font-mono">
                            {{ totalMk }}
                        </span>
                        <span class="text-xs text-muted-foreground">mata kuliah</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="p-3 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    <CheckCircle2 class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-xs text-muted-foreground font-medium block">Kapasitas Bobot SKS</span>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="text-xl font-bold text-foreground font-mono">
                            {{ totalSks }}
                        </span>
                        <span class="text-xs text-muted-foreground">total SKS terdaftar</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                <div class="p-3 rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400">
                    <Layers class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-xs text-muted-foreground font-medium block">Indikator Capaian (CPMK)</span>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="text-xl font-bold text-foreground font-mono">
                            {{ totalCpmk }}
                        </span>
                        <span class="text-xs text-muted-foreground">sub-capaian evaluasi</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toolbar: Search & Summary -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 bg-card p-3.5 rounded-xl border shadow-xs">
            <div class="relative w-full sm:w-80">
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari kode MK atau nama mata kuliah..."
                    class="w-full text-xs rounded-lg border border-input bg-background px-3 py-2 text-foreground focus:ring-2 focus:ring-primary focus:outline-none"
                />
            </div>
            <div class="text-xs text-muted-foreground">
                Menampilkan <b>{{ filteredList.length }}</b> dari <b>{{ totalMk }}</b> mata kuliah konversi
            </div>
        </div>

        <!-- Grid Cards of MBKM Courses -->
        <div v-if="filteredList.length > 0" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <div
                v-for="mk in filteredList"
                :key="mk.id"
                class="bg-card border rounded-xl p-5 shadow-xs hover:border-primary/40 transition-colors flex flex-col justify-between"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded-md bg-muted text-foreground border border-border/80">
                                {{ mk.kode_mk }}
                            </span>
                            <span v-if="mk.semester" class="text-[11px] text-muted-foreground font-medium">
                                Sem {{ mk.semester }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <Badge :variant="mk.is_active ? 'default' : 'secondary'" class="text-[10px] uppercase font-bold">
                                {{ mk.is_active ? 'Aktif' : 'Non-Aktif' }}
                            </Badge>
                            <Badge variant="outline" class="text-[11px] font-bold bg-muted/50 border-border">
                                {{ mk.sks }} SKS
                            </Badge>
                        </div>
                    </div>

                    <div>
                        <h3 class="font-bold text-base text-foreground leading-snug line-clamp-2">
                            {{ mk.nama_mk }}
                        </h3>
                        <p v-if="mk.keterangan" class="text-xs text-muted-foreground mt-1 line-clamp-2">
                            {{ mk.keterangan }}
                        </p>
                    </div>

                    <!-- CPMK summary badge -->
                    <div class="p-2.5 rounded-lg bg-muted/40 border border-border/60 text-xs flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Layers class="w-4 h-4 text-primary" />
                            <span class="font-semibold text-foreground">
                                {{ mk.cpmks?.length || 0 }} Indikator (CPMK)
                            </span>
                        </div>
                        <span class="text-[11px] text-muted-foreground">
                            Evaluasi Dosen
                        </span>
                    </div>
                </div>

                <!-- Action Footer -->
                <div class="pt-4 mt-4 border-t flex items-center justify-between gap-2">
                    <Button
                        size="sm"
                        variant="secondary"
                        @click="openCpmkManager(mk)"
                        class="text-xs gap-1.5 cursor-pointer border border-border/70"
                    >
                        <ListOrdered class="w-3.5 h-3.5" />
                        Kelola CPMK ({{ mk.cpmks?.length || 0 }})
                    </Button>
                    <div class="flex items-center gap-1">
                        <Button
                            size="sm"
                            variant="ghost"
                            class="h-8 w-8 p-0 text-muted-foreground hover:text-foreground cursor-pointer"
                            @click="openEditMkModal(mk)"
                            title="Edit Mata Kuliah"
                        >
                            <Pencil class="w-3.5 h-3.5" />
                        </Button>
                        <Button
                            size="sm"
                            variant="ghost"
                            class="h-8 w-8 p-0 text-destructive hover:bg-destructive/10 cursor-pointer"
                            @click="deleteMk(mk)"
                            title="Hapus Mata Kuliah"
                        >
                            <Trash2 class="w-3.5 h-3.5" />
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="text-center py-16 bg-card border rounded-xl p-8 space-y-3">
            <BookOpen class="w-12 h-12 text-muted-foreground mx-auto stroke-1" />
            <h3 class="font-bold text-base text-foreground">Belum ada mata kuliah konversi MBKM</h3>
            <p class="text-xs text-muted-foreground max-w-md mx-auto">
                Tambahkan paket mata kuliah yang dapat diakui untuk penyetaraan SKS kegiatan magang atau studi independen mahasiswa.
            </p>
            <Button @click="openCreateMkModal" variant="default" size="sm" class="gap-2 cursor-pointer mt-2">
                <Plus class="w-4 h-4" /> Tambah Mata Kuliah
            </Button>
        </div>

        <!-- ================================================================== -->
        <!-- DIALOG: CREATE / EDIT MATA KULIAH                                  -->
        <!-- ================================================================== -->
        <Dialog :open="isMkModalOpen" @update:open="isMkModalOpen = $event">
            <DialogContent class="sm:max-w-[520px] p-5 sm:p-6">
                <DialogHeader class="border-b pb-3">
                    <DialogTitle class="text-lg font-bold flex items-center gap-2">
                        <GraduationCap class="h-5 w-5 text-primary" />
                        {{ isEditMkMode ? 'Edit Mata Kuliah Konversi MBKM' : 'Tambah Mata Kuliah Konversi MBKM' }}
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground">
                        Konfigurasikan mata kuliah yang dapat diakui pada rekognisi SKS MBKM.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitMkForm" class="space-y-4 py-3">
                    <!-- Shortcut pilih dari MK kurikulum reguler -->
                    <div v-if="!isEditMkMode" class="space-y-1 p-3 bg-muted/40 rounded-lg border border-border/70">
                        <label class="text-xs font-semibold text-foreground flex items-center gap-1.5">
                            <Info class="w-3.5 h-3.5 text-primary" />
                            Pilih Cepat dari Katalog MK Kurikulum (Opsional)
                        </label>
                        <select
                            @change="handleMatakuliahSelect"
                            class="w-full text-xs rounded-md border border-input bg-background px-3 py-1.5 text-foreground focus:ring-2 focus:ring-primary focus:outline-none cursor-pointer"
                        >
                            <option value="">-- Pilih mata kuliah untuk auto-fill data --</option>
                            <option v-for="opt in props.matakuliah_options" :key="opt.id" :value="opt.id">
                                {{ opt.kode }} - {{ opt.nama }}
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-foreground">Kode Mata Kuliah <span class="text-destructive">*</span></label>
                            <input
                                v-model="mkForm.kode_mk"
                                type="text"
                                required
                                placeholder="Contoh: A11.54403"
                                class="w-full text-xs rounded-md border border-input bg-background px-3 py-2 text-foreground focus:ring-2 focus:ring-primary focus:outline-none font-mono"
                            />
                            <div v-if="mkForm.errors.kode_mk" class="text-[11px] text-destructive">{{ mkForm.errors.kode_mk }}</div>
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-foreground">Bobot SKS <span class="text-destructive">*</span></label>
                            <input
                                v-model.number="mkForm.sks"
                                type="number"
                                min="1"
                                max="20"
                                required
                                class="w-full text-xs rounded-md border border-input bg-background px-3 py-2 text-foreground focus:ring-2 focus:ring-primary focus:outline-none"
                            />
                            <div v-if="mkForm.errors.sks" class="text-[11px] text-destructive">{{ mkForm.errors.sks }}</div>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-foreground">Nama Mata Kuliah <span class="text-destructive">*</span></label>
                        <input
                            v-model="mkForm.nama_mk"
                            type="text"
                            required
                            placeholder="Contoh: Rekayasa Perangkat Lunak"
                            class="w-full text-xs rounded-md border border-input bg-background px-3 py-2 text-foreground focus:ring-2 focus:ring-primary focus:outline-none"
                        />
                        <div v-if="mkForm.errors.nama_mk" class="text-[11px] text-destructive">{{ mkForm.errors.nama_mk }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-foreground">Semester Rekomendasi</label>
                            <input
                                v-model.number="mkForm.semester"
                                type="number"
                                min="1"
                                max="14"
                                placeholder="Contoh: 5"
                                class="w-full text-xs rounded-md border border-input bg-background px-3 py-2 text-foreground focus:ring-2 focus:ring-primary focus:outline-none"
                            />
                        </div>

                        <div class="space-y-1 flex flex-col justify-end">
                            <label class="flex items-center gap-2 cursor-pointer p-2 rounded-md border border-input bg-card hover:bg-muted/30">
                                <input
                                    v-model="mkForm.is_active"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-input text-primary focus:ring-primary cursor-pointer"
                                />
                                <span class="text-xs font-medium text-foreground">Aktif untuk Konversi</span>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-foreground">Keterangan / Ruang Lingkup (Opsional)</label>
                        <textarea
                            v-model="mkForm.keterangan"
                            rows="2"
                            placeholder="Catatan tambahan mengenai konversi mata kuliah ini..."
                            class="w-full text-xs rounded-md border border-input bg-background p-2.5 text-foreground focus:ring-2 focus:ring-primary focus:outline-none"
                        ></textarea>
                    </div>

                    <DialogFooter class="border-t pt-3 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isMkModalOpen = false" class="cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="mkForm.processing" class="cursor-pointer">
                            {{ mkForm.processing ? 'Menyimpan...' : isEditMkMode ? 'Simpan Perubahan' : 'Tambahkan MK' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- ================================================================== -->
        <!-- DIALOG: KELOLA CPMK PER MATA KULIAH                                -->
        <!-- ================================================================== -->
        <Dialog :open="isCpmkModalOpen" @update:open="isCpmkModalOpen = $event">
            <DialogContent class="sm:max-w-[700px] max-h-[90vh] overflow-y-auto p-5 sm:p-6">
                <DialogHeader class="border-b pb-3">
                    <DialogTitle class="text-lg font-bold flex items-center gap-2">
                        <Layers class="w-5 h-5 text-primary" />
                        Kelola CPMK: {{ activeMkForCpmk?.nama_mk }}
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground">
                        Setiap mata kuliah MBKM memiliki CPMK yang dinilai langsung oleh Dosen Pengampu pada skala 1–100.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="activeMkForCpmk" class="space-y-5 py-3">
                    <!-- Form Tambah / Edit CPMK -->
                    <div class="p-4 rounded-xl border bg-muted/30 space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-primary">
                                {{ isEditCpmkMode ? 'Edit Indikator CPMK' : '+ Tambah CPMK Baru' }}
                            </h4>
                            <button
                                v-if="isEditCpmkMode"
                                type="button"
                                @click="resetCpmkSubForm"
                                class="text-[11px] font-semibold text-destructive hover:underline cursor-pointer"
                            >
                                Batal Edit
                            </button>
                        </div>

                        <form @submit.prevent="submitCpmkForm" class="space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div class="space-y-1">
                                    <label class="text-[11px] font-semibold text-foreground">Kode CPMK <span class="text-destructive">*</span></label>
                                    <input
                                        v-model="cpmkForm.kode_cpmk"
                                        type="text"
                                        required
                                        placeholder="Misal: CPMK 1"
                                        class="w-full text-xs rounded-md border border-input bg-background px-2.5 py-1.5 text-foreground focus:ring-2 focus:ring-primary focus:outline-none font-semibold font-mono"
                                    />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[11px] font-semibold text-foreground">Bobot Persen (Opsional)</label>
                                    <input
                                        v-model.number="cpmkForm.bobot"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        placeholder="0 jika rata-rata"
                                        class="w-full text-xs rounded-md border border-input bg-background px-2.5 py-1.5 text-foreground focus:ring-2 focus:ring-primary focus:outline-none"
                                    />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[11px] font-semibold text-foreground">Urutan Tampil</label>
                                    <input
                                        v-model.number="cpmkForm.urutan"
                                        type="number"
                                        min="1"
                                        class="w-full text-xs rounded-md border border-input bg-background px-2.5 py-1.5 text-foreground focus:ring-2 focus:ring-primary focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div class="space-y-1">
                                <label class="text-[11px] font-semibold text-foreground">Deskripsi Capaian CPMK <span class="text-destructive">*</span></label>
                                <textarea
                                    v-model="cpmkForm.deskripsi"
                                    required
                                    rows="2"
                                    placeholder="Contoh: Mahasiswa mampu merancang arsitektur perangkat lunak..."
                                    class="w-full text-xs rounded-md border border-input bg-background p-2.5 text-foreground focus:ring-2 focus:ring-primary focus:outline-none"
                                ></textarea>
                                <div v-if="cpmkForm.errors.deskripsi" class="text-[11px] text-destructive">{{ cpmkForm.errors.deskripsi }}</div>
                            </div>

                            <div class="flex justify-end">
                                <Button
                                    type="submit"
                                    size="sm"
                                    :disabled="cpmkForm.processing"
                                    variant="default"
                                    class="gap-1.5 cursor-pointer text-xs"
                                >
                                    {{ cpmkForm.processing ? 'Menyimpan...' : isEditCpmkMode ? 'Simpan Perubahan CPMK' : '+ Tambah CPMK' }}
                                </Button>
                            </div>
                        </form>
                    </div>

                    <!-- List CPMK yang Sudah Didefinisikan -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-foreground">
                                Daftar CPMK Terdaftar ({{ activeMkForCpmk.cpmks?.length || 0 }})
                            </h4>
                            <span class="text-[11px] text-muted-foreground">
                                Nilai akhir MK dihitung dari evaluasi CPMK berikut
                            </span>
                        </div>

                        <div v-if="activeMkForCpmk.cpmks && activeMkForCpmk.cpmks.length > 0" class="space-y-2">
                            <div
                                v-for="(cpmk) in activeMkForCpmk.cpmks"
                                :key="cpmk.id"
                                class="p-3 rounded-xl border bg-card hover:bg-muted/20 flex items-start justify-between gap-3 text-xs"
                            >
                                <div class="flex items-start gap-2.5 flex-1">
                                    <span class="font-bold font-mono px-2 py-0.5 rounded bg-primary/10 text-primary border border-primary/20 shrink-0 text-[11px]">
                                        {{ cpmk.kode_cpmk }}
                                    </span>
                                    <div class="space-y-0.5">
                                        <p class="text-foreground leading-relaxed">{{ cpmk.deskripsi }}</p>
                                        <div class="flex items-center gap-2 text-[10px] text-muted-foreground">
                                            <span>Urutan: #{{ cpmk.urutan }}</span>
                                            <span v-if="cpmk.bobot > 0">• Bobot: {{ cpmk.bobot }}%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        class="h-7 w-7 p-0 text-muted-foreground hover:text-foreground cursor-pointer"
                                        @click="editCpmkItem(cpmk)"
                                    >
                                        <Pencil class="w-3.5 h-3.5" />
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        class="h-7 w-7 p-0 text-destructive hover:bg-destructive/10 cursor-pointer"
                                        @click="deleteCpmk(cpmk)"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center py-6 border border-dashed rounded-xl text-muted-foreground text-xs">
                            Belum ada CPMK untuk mata kuliah ini. Gunakan form di atas untuk menambahkan CPMK.
                        </div>
                    </div>
                </div>

                <DialogFooter class="border-t pt-3">
                    <Button variant="outline" size="sm" @click="isCpmkModalOpen = false" class="cursor-pointer">
                        Selesai
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
