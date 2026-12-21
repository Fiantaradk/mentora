<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    ArrowLeft,
    Plus,
    Edit2,
    Trash2,
    UserPlus,
    Users,
    BookOpen,
    CheckCircle2,
    AlertCircle,
    UserCheck,
    Search,
    X,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

interface KelasDetail {
    id: number;
    matakuliah_kode: string;
    matakuliah_nama: string;
    matakuliah_sks: number | string;
    periode: string;
    koordinator: string;
    dosen: string;
    tipe_kelas: string;
    total_peserta: number;
    total_kelompok: number;
    total_terbagi: number;
}

interface StudentItem {
    id: number;
    name: string;
    npp_nim: string;
    email: string;
    phone: string;
    semester: string | number;
    sks: string | number;
    ipk: string | number;
}

interface KelompokItem {
    id: number;
    nama_kelompok: string;
    total_anggota: number;
    anggota: StudentItem[];
}

interface CandidateStudent extends StudentItem {
    assigned_kelompok_id: number | null;
    assigned_kelompok_nama: string | null;
}

const props = defineProps<{
    kelas: KelasDetail;
    kelompok_list?: KelompokItem[];
    peserta_candidates?: CandidateStudent[];
}>();

const kelompokList = computed<KelompokItem[]>(() => props.kelompok_list || []);
const pesertaCandidates = computed<CandidateStudent[]>(() => props.peserta_candidates || []);

const searchQuery = ref('');
const filteredCandidates = computed(() => {
    if (!searchQuery.value.trim()) return pesertaCandidates.value;
    const query = searchQuery.value.toLowerCase();
    return pesertaCandidates.value.filter(
        (s) => s.name.toLowerCase().includes(query) || s.npp_nim.toLowerCase().includes(query)
    );
});

// Modal states
const isKelompokModalOpen = ref(false);
const isEditKelompok = ref(false);
const selectedKelompokId = ref<number | null>(null);

const kelompokForm = useForm({
    nama_kelompok: '',
});

function openCreateKelompokModal() {
    isEditKelompok.value = false;
    selectedKelompokId.value = null;
    kelompokForm.nama_kelompok = `Kelompok ${kelompokList.value.length + 1}`;
    kelompokForm.clearErrors();
    isKelompokModalOpen.value = true;
}

function openEditKelompokModal(item: KelompokItem) {
    isEditKelompok.value = true;
    selectedKelompokId.value = item.id;
    kelompokForm.nama_kelompok = item.nama_kelompok;
    kelompokForm.clearErrors();
    isKelompokModalOpen.value = true;
}

function submitKelompokForm() {
    if (isEditKelompok.value && selectedKelompokId.value) {
        kelompokForm.put(`/dosen/kelompok/item/${selectedKelompokId.value}`, {
            onSuccess: () => {
                isKelompokModalOpen.value = false;
                toast.success('Nama kelompok berhasil diperbarui.');
            },
        });
    } else {
        kelompokForm.post(`/dosen/kelompok/${props.kelas.id}`, {
            onSuccess: () => {
                isKelompokModalOpen.value = false;
                toast.success('Kelompok baru berhasil ditambahkan.');
            },
        });
    }
}

const isDeleteModalOpen = ref(false);
const kelompokToDelete = ref<KelompokItem | null>(null);

function confirmDeleteKelompok(item: KelompokItem) {
    kelompokToDelete.value = item;
    isDeleteModalOpen.value = true;
}

function submitDeleteKelompok() {
    if (!kelompokToDelete.value) return;
    router.delete(`/dosen/kelompok/item/${kelompokToDelete.value.id}`, {
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            kelompokToDelete.value = null;
            toast.success('Kelompok berhasil dihapus.');
        },
    });
}

const isAnggotaModalOpen = ref(false);
const activeKelompok = ref<KelompokItem | null>(null);
const selectedMemberIds = ref<number[]>([]);
const memberSearchQuery = ref('');

const filteredMemberCandidates = computed(() => {
    if (!memberSearchQuery.value.trim()) return pesertaCandidates.value;
    const q = memberSearchQuery.value.toLowerCase();
    return pesertaCandidates.value.filter(
        (s) => s.name.toLowerCase().includes(q) || s.npp_nim.toLowerCase().includes(q)
    );
});

const syncForm = useForm({
    mahasiswa_ids: [] as number[],
});

function openSyncAnggotaModal(kelompok: KelompokItem) {
    activeKelompok.value = kelompok;
    memberSearchQuery.value = '';
    selectedMemberIds.value = kelompok.anggota.map((m) => m.id);
    syncForm.clearErrors();
    isAnggotaModalOpen.value = true;
}

function toggleMemberSelection(mhsId: number, isDisabled: boolean) {
    if (isDisabled) return;
    const index = selectedMemberIds.value.indexOf(mhsId);
    if (index > -1) {
        selectedMemberIds.value.splice(index, 1);
    } else {
        selectedMemberIds.value.push(mhsId);
    }
}

function submitSyncAnggota() {
    if (!activeKelompok.value) return;
    syncForm.mahasiswa_ids = [...selectedMemberIds.value];
    syncForm.post(`/dosen/kelompok/item/${activeKelompok.value.id}/anggota`, {
        onSuccess: () => {
            isAnggotaModalOpen.value = false;
            toast.success('Daftar anggota kelompok berhasil disimpan.');
        },
    });
}

function quickAssignStudentToKelompok(studentId: number, targetKelompokId: number) {
    const targetKelompok = kelompokList.value.find((k) => k.id === targetKelompokId);
    if (!targetKelompok) return;
    const currentMemberIds = targetKelompok.anggota.map((m) => m.id);
    if (!currentMemberIds.includes(studentId)) {
        currentMemberIds.push(studentId);
    }
    syncForm.mahasiswa_ids = currentMemberIds;
    syncForm.post(`/dosen/kelompok/item/${targetKelompokId}/anggota`, {
        onSuccess: () => {
            toast.success(`Mahasiswa dimasukkan ke ${targetKelompok.nama_kelompok}.`);
        },
    });
}

function quickRemoveStudentFromKelompok(studentId: number, kelompokId: number) {
    const targetKelompok = kelompokList.value.find((k) => k.id === kelompokId);
    if (!targetKelompok) return;
    const updatedMemberIds = targetKelompok.anggota.filter((m) => m.id !== studentId).map((m) => m.id);
    syncForm.mahasiswa_ids = updatedMemberIds;
    syncForm.post(`/dosen/kelompok/item/${kelompokId}/anggota`, {
        onSuccess: () => {
            toast.success(`Anggota dikeluarkan dari kelompok.`);
        },
    });
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Kelompok Kelas', href: '/dosen/kelompok' },
                    {
                        title: page.props.kelas?.matakuliah_nama || 'Kelompok',
                        href: `/dosen/kelompok/${page.props.kelas?.id ?? ''}`,
                    },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head :title="`Kelompok ${kelas.matakuliah_nama}`" />

    <div class="flex flex-col gap-4 p-4 max-w-7xl mx-auto w-full">
        <!-- Compact Back & Header Info Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-card p-3 rounded-xl border border-border/70 shadow-xs">
            <div class="flex items-center gap-3">
                <Link href="/dosen/kelompok">
                    <Button variant="outline" size="sm" class="h-8 px-2.5 text-xs font-semibold">
                        <ArrowLeft class="w-3.5 h-3.5 mr-1" />
                        <span>Kembali</span>
                    </Button>
                </Link>
                <div>
                    <h1 class="text-base font-bold text-foreground flex items-center gap-2">
                        <span>{{ kelas.matakuliah_nama }}</span>
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-primary/10 text-primary font-mono">
                            {{ kelas.matakuliah_kode }}
                        </span>
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="text-xs text-muted-foreground font-medium">
                    Terbagi: <strong class="text-primary">{{ kelas.total_terbagi }} / {{ kelas.total_peserta }}</strong> Mhs
                </span>
                <Button @click="openCreateKelompokModal" size="sm" class="h-8 px-3 text-xs font-semibold">
                    <Plus class="w-3.5 h-3.5 mr-1" />
                    <span>Tambah Kelompok</span>
                </Button>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Left 2 Columns: List of Kelompok -->
            <div class="lg:col-span-2 space-y-3">
                <div v-if="kelompokList.length === 0" class="bg-card rounded-xl border border-dashed p-6 text-center text-xs text-muted-foreground">
                    Belum ada kelompok dibuat. Klik "Tambah Kelompok" untuk membuat kelompok baru.
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="kelompok in kelompokList"
                        :key="kelompok.id"
                        class="bg-card rounded-xl border border-border/70 p-4 shadow-xs hover:border-primary/40 transition-colors space-y-3"
                    >
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs shrink-0">
                                    {{ kelompok.nama_kelompok.slice(0, 2).toUpperCase() }}
                                </div>
                                <h3 class="font-bold text-sm text-foreground">
                                    {{ kelompok.nama_kelompok }}
                                    <span class="text-xs font-normal text-muted-foreground ml-1.5">({{ kelompok.total_anggota }} Mhs)</span>
                                </h3>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <Button
                                    @click="openSyncAnggotaModal(kelompok)"
                                    size="sm"
                                    variant="secondary"
                                    class="h-7 px-2.5 text-xs font-semibold flex items-center gap-1"
                                >
                                    <UserPlus class="w-3.5 h-3.5 text-primary" />
                                    <span>Anggota</span>
                                </Button>
                                <Button
                                    @click="openEditKelompokModal(kelompok)"
                                    size="icon"
                                    variant="ghost"
                                    class="h-7 w-7 text-muted-foreground"
                                >
                                    <Edit2 class="w-3.5 h-3.5" />
                                </Button>
                                <Button
                                    @click="confirmDeleteKelompok(kelompok)"
                                    size="icon"
                                    variant="ghost"
                                    class="h-7 w-7 text-destructive"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </Button>
                            </div>
                        </div>

                        <!-- Members List -->
                        <div>
                            <div v-if="kelompok.anggota.length === 0" class="py-2 text-center text-xs text-muted-foreground italic bg-muted/30 rounded-lg">
                                Belum ada anggota.
                            </div>
                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                <div
                                    v-for="mhs in kelompok.anggota"
                                    :key="mhs.id"
                                    class="flex items-center justify-between gap-2 p-2 bg-muted/40 rounded-lg border border-border/60 text-xs group"
                                >
                                    <div class="min-w-0">
                                        <p class="font-semibold truncate text-foreground text-xs">{{ mhs.name }}</p>
                                        <p class="text-[10px] text-muted-foreground font-mono">{{ mhs.npp_nim }}</p>
                                    </div>
                                    <button
                                        @click="quickRemoveStudentFromKelompok(mhs.id, kelompok.id)"
                                        class="text-muted-foreground hover:text-destructive opacity-0 group-hover:opacity-100 transition-opacity p-0.5"
                                        title="Keluarkan"
                                    >
                                        <X class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Peserta & Quick Assign -->
            <div class="space-y-3">
                <div class="bg-card rounded-xl border border-border/70 p-3.5 shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-1 border-b">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-muted-foreground">
                            Peserta Kelas ({{ pesertaCandidates.length }})
                        </h2>
                    </div>

                    <div class="relative">
                        <Search class="w-3.5 h-3.5 absolute left-2.5 top-2.5 text-muted-foreground" />
                        <Input v-model="searchQuery" placeholder="Cari nama / NIM..." class="pl-8 text-xs h-8 rounded-lg" />
                    </div>

                    <div class="space-y-1.5 max-h-[420px] overflow-y-auto pr-1">
                        <div
                            v-for="mhs in filteredCandidates"
                            :key="mhs.id"
                            class="p-2 rounded-lg border text-xs flex flex-col gap-1"
                            :class="mhs.assigned_kelompok_id ? 'bg-primary/5 border-primary/20' : 'bg-background hover:bg-muted/40 border-border/60'"
                        >
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="font-semibold text-foreground text-xs truncate">{{ mhs.name }}</span>
                                <span v-if="mhs.assigned_kelompok_id" class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-primary/20 text-primary shrink-0">
                                    {{ mhs.assigned_kelompok_nama }}
                                </span>
                            </div>
                            <div class="text-[10px] text-muted-foreground font-mono">
                                {{ mhs.npp_nim }} | Sem {{ mhs.semester }}
                            </div>

                            <!-- Inline Quick Assign Dropdown -->
                            <div v-if="!mhs.assigned_kelompok_id && kelompokList.length > 0" class="pt-0.5">
                                <select
                                    @change="(e: any) => e.target.value && quickAssignStudentToKelompok(mhs.id, Number(e.target.value))"
                                    class="w-full text-[11px] h-6 px-1.5 rounded border bg-background text-muted-foreground cursor-pointer"
                                >
                                    <option value="">+ Masukkan Kelompok...</option>
                                    <option v-for="k in kelompokList" :key="k.id" :value="k.id">
                                        {{ k.nama_kelompok }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DIALOGS -->
    <Dialog :open="isKelompokModalOpen" @update:open="isKelompokModalOpen = $event">
        <DialogContent class="sm:max-w-[380px] p-4 rounded-xl">
            <DialogHeader>
                <DialogTitle class="text-sm font-bold">{{ isEditKelompok ? 'Edit Nama Kelompok' : 'Tambah Kelompok Baru' }}</DialogTitle>
            </DialogHeader>

            <form @submit.prevent="submitKelompokForm" class="space-y-3 py-1">
                <div class="space-y-1">
                    <Label for="nama_kelompok" class="text-xs">Nama Kelompok</Label>
                    <Input id="nama_kelompok" v-model="kelompokForm.nama_kelompok" required class="h-8 text-xs" />
                </div>
                <DialogFooter class="pt-2 border-t">
                    <Button type="button" variant="outline" size="sm" @click="isKelompokModalOpen = false" class="h-8 text-xs">Batal</Button>
                    <Button type="submit" size="sm" :disabled="kelompokForm.processing" class="h-8 text-xs font-semibold">Simpan</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog :open="isDeleteModalOpen" @update:open="isDeleteModalOpen = $event">
        <DialogContent class="sm:max-w-[360px] p-4 rounded-xl">
            <DialogHeader>
                <DialogTitle class="text-destructive text-sm font-bold">Hapus Kelompok</DialogTitle>
                <DialogDescription class="text-xs">Hapus {{ kelompokToDelete?.nama_kelompok }}?</DialogDescription>
            </DialogHeader>
            <DialogFooter class="pt-2 border-t">
                <Button type="button" variant="outline" size="sm" @click="isDeleteModalOpen = false" class="h-8 text-xs">Batal</Button>
                <Button type="button" variant="destructive" size="sm" @click="submitDeleteKelompok" class="h-8 text-xs">Hapus</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog :open="isAnggotaModalOpen" @update:open="isAnggotaModalOpen = $event">
        <DialogContent class="sm:max-w-[460px] max-h-[85vh] flex flex-col p-4 rounded-xl">
            <DialogHeader>
                <DialogTitle class="text-sm font-bold">Kelola Anggota: {{ activeKelompok?.nama_kelompok }}</DialogTitle>
            </DialogHeader>
            <div class="relative py-1">
                <Search class="w-3.5 h-3.5 absolute left-2.5 top-3 text-muted-foreground" />
                <Input v-model="memberSearchQuery" placeholder="Cari..." class="pl-8 text-xs h-8 rounded-lg" />
            </div>
            <div class="flex-1 overflow-y-auto space-y-1.5 max-h-[300px] my-1">
                <div
                    v-for="mhs in filteredMemberCandidates"
                    :key="mhs.id"
                    @click="toggleMemberSelection(mhs.id, Boolean(mhs.assigned_kelompok_id && mhs.assigned_kelompok_id !== activeKelompok?.id))"
                    class="p-2 rounded border text-xs flex items-center justify-between transition-colors"
                    :class="[
                        mhs.assigned_kelompok_id && mhs.assigned_kelompok_id !== activeKelompok?.id
                            ? 'opacity-60 bg-muted/40 cursor-not-allowed border-muted'
                            : selectedMemberIds.includes(mhs.id)
                            ? 'bg-primary/10 border-primary cursor-pointer'
                            : 'bg-background hover:bg-muted/40 cursor-pointer'
                    ]"
                >
                    <div class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            :checked="selectedMemberIds.includes(mhs.id)"
                            :disabled="Boolean(mhs.assigned_kelompok_id && mhs.assigned_kelompok_id !== activeKelompok?.id)"
                            class="rounded text-primary h-3.5 w-3.5 disabled:opacity-50"
                        />
                        <div>
                            <p class="font-semibold text-xs">{{ mhs.name }}</p>
                            <p class="text-[10px] text-muted-foreground font-mono">{{ mhs.npp_nim }}</p>
                        </div>
                    </div>
                    <span
                        v-if="mhs.assigned_kelompok_id && mhs.assigned_kelompok_id !== activeKelompok?.id"
                        class="text-[10px] font-medium px-2 py-0.5 rounded bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 shrink-0"
                    >
                        Tidak Tersedia ({{ mhs.assigned_kelompok_nama }})
                    </span>
                    <span
                        v-else-if="mhs.assigned_kelompok_id && mhs.assigned_kelompok_id === activeKelompok?.id"
                        class="text-[10px] font-medium px-2 py-0.5 rounded bg-primary/10 text-primary border border-primary/20 shrink-0"
                    >
                        Anggota Kelompok Ini
                    </span>
                </div>
            </div>
            <DialogFooter class="pt-2 border-t">
                <Button type="button" size="sm" @click="submitSyncAnggota" :disabled="syncForm.processing" class="h-8 text-xs font-semibold">Simpan</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
