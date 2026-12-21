<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { toast } from 'vue-sonner';
import {
    Building2,
    Plus,
    Pencil,
    Trash2,
    Users,
    FileText,
    X,
} from '@lucide/vue';

interface OfficialDetail {
    id: number;
    name: string;
    npp_nim: string;
}

interface MatakuliahCoordinatorItem {
    matakuliah_id: number;
    kode: string;
    nama: string;
    is_shared: boolean;
    koordinator: OfficialDetail | null;
}

interface ProdiItem {
    id: number;
    kode: string;
    nama: string;
    jenjang: string;
    fakultas: string;
    nim_prefixes: string | null;
    kode_surat: string | null;
    format_nomor_surat: string | null;
    is_active: boolean;
    mahasiswa_count: number;
    form_kps_count: number;
    kaprodi: OfficialDetail | null;
    matakuliah_coordinators: MatakuliahCoordinatorItem[];
}

interface DosenOption {
    id: number;
    name: string;
    npp_nim: string;
    label: string;
}

const props = defineProps<{
    prodis: ProdiItem[];
    dosen_options: DosenOption[];
    active_periode: { id: number; label: string } | null;
}>();

// State Modal Prodi (Tambah / Edit)
const isProdiModalOpen = ref(false);
const isEditMode = ref(false);
const selectedProdiId = ref<number | null>(null);

const prodiForm = useForm({
    kode: '',
    nama: '',
    jenjang: 'S1',
    fakultas: 'Teknologi Cerdas',
    nim_prefixes: '',
    kode_surat: '',
    format_nomor_surat: '',
    is_active: true,
});

const openCreateModal = () => {
    isEditMode.value = false;
    selectedProdiId.value = null;
    prodiForm.reset();
    prodiForm.clearErrors();
    prodiForm.fakultas = 'Teknologi Cerdas';
    prodiForm.jenjang = 'S1';
    prodiForm.is_active = true;
    isProdiModalOpen.value = true;
};

const openEditModal = (item: ProdiItem) => {
    isEditMode.value = true;
    selectedProdiId.value = item.id;
    prodiForm.clearErrors();
    prodiForm.kode = item.kode;
    prodiForm.nama = item.nama;
    prodiForm.jenjang = item.jenjang;
    prodiForm.fakultas = item.fakultas;
    prodiForm.nim_prefixes = item.nim_prefixes || '';
    prodiForm.kode_surat = item.kode_surat || '';
    prodiForm.format_nomor_surat = item.format_nomor_surat || '';
    prodiForm.is_active = item.is_active;
    isProdiModalOpen.value = true;
};

const submitProdi = () => {
    if (isEditMode.value && selectedProdiId.value) {
        prodiForm.put(`/prodi/${selectedProdiId.value}`, {
            onSuccess: () => {
                isProdiModalOpen.value = false;
                toast.success('Program studi berhasil diperbarui.');
            },
            onError: (err) => {
                const firstError = Object.values(err)[0];
                toast.error(typeof firstError === 'string' ? firstError : 'Gagal memperbarui program studi.');
            },
        });
    } else {
        prodiForm.post('/prodi', {
            onSuccess: () => {
                isProdiModalOpen.value = false;
                toast.success('Program studi baru berhasil ditambahkan.');
            },
            onError: (err) => {
                const firstError = Object.values(err)[0];
                toast.error(typeof firstError === 'string' ? firstError : 'Gagal menambahkan program studi.');
            },
        });
    }
};

const deleteProdi = (item: ProdiItem) => {
    if (confirm(`Yakin ingin menghapus Program Studi ${item.nama}? Tindakan ini tidak dapat dibatalkan.`)) {
        router.delete(`/prodi/${item.id}`, {
            onSuccess: () => {
                toast.success('Program studi berhasil dihapus.');
            },
            onError: (err) => {
                const firstError = Object.values(err)[0];
                toast.error(typeof firstError === 'string' ? firstError : 'Gagal menghapus program studi.');
            },
        });
    }
};

// State Modal Penugasan Koordinator per Mata Kuliah & Kaprodi
const isAssignModalOpen = ref(false);
const targetProdi = ref<ProdiItem | null>(null);

const assignForm = useForm({
    user_id: '',
    peran: 'KOORDINATOR_MK',
    matakuliah_id: '' as string | number,
    periode_id: props.active_periode ? String(props.active_periode.id) : '',
});

const openAssignMkModal = (item: ProdiItem, mk: MatakuliahCoordinatorItem) => {
    targetProdi.value = item;
    assignForm.reset();
    assignForm.clearErrors();
    assignForm.peran = 'KOORDINATOR_MK';
    assignForm.matakuliah_id = String(mk.matakuliah_id);
    assignForm.periode_id = props.active_periode ? String(props.active_periode.id) : '';
    assignForm.user_id = mk.koordinator ? String(mk.koordinator.id) : '';
    isAssignModalOpen.value = true;
};

const openAssignKaprodiModal = (item: ProdiItem) => {
    targetProdi.value = item;
    assignForm.reset();
    assignForm.clearErrors();
    assignForm.peran = 'KAPRODI';
    assignForm.matakuliah_id = '';
    assignForm.periode_id = props.active_periode ? String(props.active_periode.id) : '';
    assignForm.user_id = item.kaprodi ? String(item.kaprodi.id) : '';
    isAssignModalOpen.value = true;
};

const onSelectMatakuliahChange = () => {
    if (!targetProdi.value || assignForm.peran !== 'KOORDINATOR_MK') return;
    const matched = targetProdi.value.matakuliah_coordinators.find(
        (m) => String(m.matakuliah_id) === String(assignForm.matakuliah_id)
    );
    assignForm.user_id = matched?.koordinator ? String(matched.koordinator.id) : '';
};

const submitAssign = () => {
    if (!targetProdi.value) return;

    assignForm.post(`/prodi/${targetProdi.value.id}/assign-koordinator`, {
        preserveScroll: true,
        onSuccess: () => {
            isAssignModalOpen.value = false;
            toast.success('Penugasan koordinator prodi berhasil disimpan.');
        },
        onError: (err) => {
            const firstError = Object.values(err)[0];
            toast.error(typeof firstError === 'string' ? firstError : 'Gagal menugaskan koordinator.');
        },
    });
};

const removeAssignment = (item: ProdiItem, peran: string, matakuliahId?: number | null, label?: string) => {
    const targetName = label || (peran === 'KAPRODI' ? 'Kaprodi' : 'Koordinator Mata Kuliah');
    if (!confirm(`Nonaktifkan penugasan ${targetName} untuk ${item.nama}?`)) {
        return;
    }

    router.delete(`/prodi/${item.id}/remove-koordinator`, {
        data: {
            peran,
            matakuliah_id: matakuliahId ?? null,
        },
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Penugasan berhasil dinonaktifkan.');
        },
        onError: () => {
            toast.error('Gagal menonaktifkan penugasan.');
        },
    });
};
</script>

<template>
    <Head title="Master Program Studi & Koordinator" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6 mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-border/60 pb-5">
            <div>
                <div class="flex items-center gap-2">
                    <Building2 class="h-6 w-6 text-primary" />
                    <h1 class="text-2xl font-bold tracking-tight text-foreground">Program Studi & Koordinator</h1>
                </div>
                <p class="text-sm text-muted-foreground mt-1">
                    Kelola data program studi beserta penugasan Kaprodi dan Koordinator per Mata Kuliah sesuai kode prodi.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <Button @click="openCreateModal" class="gap-2 shrink-0 cursor-pointer">
                    <Plus class="h-4 w-4" />
                    Tambah Program Studi
                </Button>
            </div>
        </div>

        <!-- Table Card -->
        <div class="rounded-xl border border-border/70 bg-card overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead
                        class="bg-muted/40 text-xs font-semibold uppercase text-muted-foreground border-b border-border/60">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Kode & Jenjang</th>
                            <th scope="col" class="px-5 py-3.5">Program Studi</th>
                            <th scope="col" class="px-5 py-3.5">Prefix NIM</th>
                            <th scope="col" class="px-5 py-3.5 min-w-[360px]">Kaprodi & Koordinator Mata Kuliah</th>
                            <th scope="col" class="px-4 py-3.5 text-center">Mahasiswa</th>
                            <th scope="col" class="px-4 py-3.5 text-center">Pengajuan KP</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/50">
                        <tr v-for="item in prodis" :key="item.id" class="hover:bg-muted/20 transition-colors">
                            <!-- Kode & Jenjang -->
                            <td class="px-5 py-4 whitespace-nowrap align-top">
                                <div class="flex items-center gap-2">
                                    <Badge variant="outline" class="font-mono font-bold text-xs bg-background">
                                        {{ item.kode }}
                                    </Badge>
                                    <span
                                        class="text-xs px-1.5 py-0.5 rounded bg-muted text-muted-foreground font-medium">
                                        {{ item.jenjang }}
                                    </span>
                                </div>
                            </td>

                            <!-- Nama & Fakultas -->
                            <td class="px-5 py-4 align-top">
                                <div class="font-semibold text-foreground">{{ item.nama }}</div>
                                <div class="text-xs text-muted-foreground">{{ item.fakultas }}</div>
                            </td>

                            <!-- Prefix NIM -->
                            <td class="px-5 py-4 align-top">
                                <span class="font-mono text-xs text-foreground bg-muted/60 px-2 py-1 rounded">
                                    {{ item.nim_prefixes || item.kode }}
                                </span>
                            </td>

                            <!-- Kaprodi & Per-Matakuliah Koordinator List -->
                            <td class="px-5 py-4 align-top">
                                <div class="flex flex-col gap-2 min-w-[340px]">
                                    <!-- Kaprodi -->
                                    <div class="flex items-center justify-between gap-2 border-b border-border/50 pb-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <Badge
                                                class="text-[10px] px-1.5 py-0 font-bold bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-500/20 shrink-0">
                                                Kaprodi
                                            </Badge>
                                            <span v-if="item.kaprodi"
                                                class="font-medium text-foreground text-xs truncate"
                                                :title="item.kaprodi.name">
                                                {{ item.kaprodi.name }}
                                            </span>
                                            <span v-else class="text-muted-foreground italic text-[11px]">Belum diset</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button" @click="openAssignKaprodiModal(item)"
                                                class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">
                                                {{ item.kaprodi ? 'Ganti' : '+ Set' }}
                                            </button>
                                            <button v-if="item.kaprodi" type="button"
                                                @click="removeAssignment(item, 'KAPRODI', null, 'Kaprodi')"
                                                title="Nonaktifkan Kaprodi"
                                                class="text-muted-foreground hover:text-destructive p-0.5 rounded cursor-pointer">
                                                <X class="h-3 w-3" />
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Koordinator per Mata Kuliah -->
                                    <div v-if="item.matakuliah_coordinators.length > 0" class="flex flex-col gap-1.5">
                                        <div v-for="mk in item.matakuliah_coordinators" :key="mk.matakuliah_id"
                                            class="flex items-center justify-between gap-2 rounded-md bg-muted/30 px-2 py-1.5 border border-border/40">
                                            <div class="flex flex-col min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <Badge
                                                        :class="[
                                                            'text-[10px] px-1.5 py-0 font-mono font-bold border shrink-0',
                                                            mk.is_shared
                                                                ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/20'
                                                                : 'bg-blue-500/10 text-blue-700 dark:text-blue-400 border-blue-500/20'
                                                        ]">
                                                        {{ mk.kode }}
                                                    </Badge>
                                                    <span class="text-[11px] font-medium text-foreground truncate" :title="mk.nama">
                                                        {{ mk.nama }}
                                                    </span>
                                                </div>
                                                <div class="text-[11px] mt-0.5 pl-0.5 truncate">
                                                    <span v-if="mk.koordinator" class="text-foreground/90 font-medium">
                                                        {{ mk.koordinator.name }}
                                                    </span>
                                                    <span v-else class="text-muted-foreground italic">
                                                        Koordinator belum diset
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="button" @click="openAssignMkModal(item, mk)"
                                                    class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">
                                                    {{ mk.koordinator ? 'Ganti' : '+ Set' }}
                                                </button>
                                                <button v-if="mk.koordinator" type="button"
                                                    @click="removeAssignment(item, 'KOORDINATOR_MK', mk.matakuliah_id, `${mk.kode} - ${mk.nama}`)"
                                                    title="Nonaktifkan Koordinator MK"
                                                    class="text-muted-foreground hover:text-destructive p-0.5 rounded cursor-pointer">
                                                    <X class="h-3 w-3" />
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div v-else class="text-[11px] text-muted-foreground italic">
                                        Belum ada mata kuliah yang cocok dengan kode prodi {{ item.kode }}.
                                    </div>
                                </div>
                            </td>

                            <!-- Mahasiswa Count -->
                            <td class="px-4 py-4 text-center whitespace-nowrap align-top">
                                <span class="inline-flex items-center gap-1 text-xs text-muted-foreground font-medium">
                                    <Users class="h-3.5 w-3.5" />
                                    {{ item.mahasiswa_count }}
                                </span>
                            </td>

                            <!-- Form KP Count -->
                            <td class="px-4 py-4 text-center whitespace-nowrap align-top">
                                <span class="inline-flex items-center gap-1 text-xs text-muted-foreground font-medium">
                                    <FileText class="h-3.5 w-3.5" />
                                    {{ item.form_kps_count }}
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="px-5 py-4 text-right whitespace-nowrap align-top">
                                <div class="flex items-center justify-end gap-1">
                                    <Button variant="ghost" size="icon"
                                        class="h-8 w-8 text-muted-foreground hover:text-foreground cursor-pointer"
                                        @click="openEditModal(item)" title="Edit Program Studi">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="icon"
                                        class="h-8 w-8 text-destructive/80 hover:text-destructive hover:bg-destructive/10 cursor-pointer"
                                        @click="deleteProdi(item)" title="Hapus Program Studi">
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL 1: Tambah / Edit Program Studi -->
    <Dialog :open="isProdiModalOpen" @update:open="(val) => (isProdiModalOpen = val)">
        <DialogContent class="sm:max-w-[500px]">
            <DialogHeader>
                <DialogTitle>{{ isEditMode ? 'Edit Program Studi' : 'Tambah Program Studi Baru' }}</DialogTitle>
                <DialogDescription>
                    Lengkapi informasi program studi untuk pengelolaan akademik di tingkat fakultas.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitProdi" class="space-y-4 py-2">
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <Label for="kode" class="text-xs font-semibold">Kode Prodi *</Label>
                        <Input id="kode" v-model="prodiForm.kode" placeholder="Contoh: E11, E12" required
                            class="font-mono uppercase" />
                        <p v-if="prodiForm.errors.kode" class="text-xs text-destructive">{{ prodiForm.errors.kode }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="jenjang" class="text-xs font-semibold">Jenjang *</Label>
                        <select id="jenjang" v-model="prodiForm.jenjang"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus:outline-hidden focus:ring-1 focus:ring-ring">
                            <option value="S1">S1 (Sarjana)</option>
                            <option value="D3">D3 (Diploma 3)</option>
                            <option value="D4">D4 (Sarjana Terapan)</option>
                            <option value="S2">S2 (Magister)</option>
                            <option value="Profesi">Profesi</option>
                        </select>
                        <p v-if="prodiForm.errors.jenjang" class="text-xs text-destructive">{{ prodiForm.errors.jenjang
                        }}</p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="nama" class="text-xs font-semibold">Nama Program Studi *</Label>
                    <Input id="nama" v-model="prodiForm.nama" placeholder="Contoh: Teknik Elektro" required />
                    <p v-if="prodiForm.errors.nama" class="text-xs text-destructive">{{ prodiForm.errors.nama }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="fakultas" class="text-xs font-semibold">Fakultas</Label>
                    <Input id="fakultas" v-model="prodiForm.fakultas" placeholder="Teknologi Cerdas" />
                </div>

                <div class="space-y-1.5">
                    <Label for="nim_prefixes" class="text-xs font-semibold">Prefix NIM Mahasiswa</Label>
                    <Input id="nim_prefixes" v-model="prodiForm.nim_prefixes"
                        placeholder="Contoh: E11 (pisahkan dengan koma jika lebih dari satu)" class="font-mono" />
                    <p class="text-[11px] text-muted-foreground">
                        Digunakan untuk deteksi otomatis prodi mahasiswa saat pendaftaran KP berdasarkan format NIM.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <Label for="kode_surat" class="text-xs font-semibold">Kode Surat</Label>
                        <Input id="kode_surat" v-model="prodiForm.kode_surat" placeholder="Contoh: FT-TE" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="format_nomor_surat" class="text-xs font-semibold">Template No. Surat</Label>
                        <Input id="format_nomor_surat" v-model="prodiForm.format_nomor_surat"
                            placeholder="{NO}/UN.FT.TE/KP/{BULAN}/{TAHUN}" />
                    </div>
                </div>

                <DialogFooter class="pt-3">
                    <Button type="button" variant="outline" @click="isProdiModalOpen = false">Batal</Button>
                    <Button type="submit" :disabled="prodiForm.processing">
                        {{ isEditMode ? 'Simpan Perubahan' : 'Simpan Program Studi' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- MODAL 2: Penugasan Koordinator Mata Kuliah & Kaprodi -->
    <Dialog :open="isAssignModalOpen" @update:open="(val) => (isAssignModalOpen = val)">
        <DialogContent class="sm:max-w-[480px]">
            <DialogHeader>
                <DialogTitle>
                    {{ assignForm.peran === 'KAPRODI' ? 'Penugasan Kaprodi' : 'Penugasan Koordinator Mata Kuliah' }}
                </DialogTitle>
                <DialogDescription v-if="targetProdi">
                    Atur penugasan untuk <b>{{ targetProdi.nama }} ({{ targetProdi.jenjang }})</b>.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitAssign" class="space-y-4 py-2">
                <div v-if="assignForm.peran === 'KAPRODI'" class="space-y-1.5">
                    <Label class="text-xs font-semibold">Jabatan</Label>
                    <div class="rounded-md border border-input bg-muted/40 px-3 py-2 text-sm font-medium text-foreground">
                        Ketua Program Studi (Kaprodi)
                    </div>
                </div>

                <div v-else-if="targetProdi" class="space-y-1.5">
                    <Label for="matakuliah_id" class="text-xs font-semibold">Mata Kuliah *</Label>
                    <select id="matakuliah_id" v-model="assignForm.matakuliah_id" @change="onSelectMatakuliahChange" required
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus:outline-hidden focus:ring-1 focus:ring-ring font-medium">
                        <option value="" disabled>-- Pilih Mata Kuliah --</option>
                        <option v-for="mk in targetProdi.matakuliah_coordinators" :key="mk.matakuliah_id"
                            :value="String(mk.matakuliah_id)">
                            {{ mk.kode }} - {{ mk.nama }} {{ mk.is_shared ? '(MK Fakultas)' : '' }}
                        </option>
                    </select>
                    <p v-if="assignForm.errors.matakuliah_id" class="text-xs text-destructive">
                        {{ assignForm.errors.matakuliah_id }}
                    </p>
                </div>

                <div class="space-y-1.5">
                    <Label for="dosen" class="text-xs font-semibold">Dosen yang Ditugaskan *</Label>
                    <select id="dosen" v-model="assignForm.user_id" required
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus:outline-hidden focus:ring-1 focus:ring-ring">
                        <option value="" disabled>-- Pilih Dosen --</option>
                        <option v-for="dosen in dosen_options" :key="dosen.id" :value="String(dosen.id)">
                            {{ dosen.name }} ({{ dosen.npp_nim }})
                        </option>
                    </select>
                    <p v-if="assignForm.errors.user_id" class="text-xs text-destructive">{{ assignForm.errors.user_id }}
                    </p>
                </div>

                <div v-if="active_periode" class="rounded-lg bg-muted/50 p-3 border border-border/50 text-xs">
                    <span class="text-muted-foreground">Periode Akademik Aktif:</span>
                    <span class="font-semibold text-foreground ml-1.5">{{ active_periode.label }}</span>
                </div>

                <DialogFooter class="pt-3">
                    <Button type="button" variant="outline" @click="isAssignModalOpen = false">Batal</Button>
                    <Button type="submit" :disabled="assignForm.processing">
                        Simpan Penugasan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
