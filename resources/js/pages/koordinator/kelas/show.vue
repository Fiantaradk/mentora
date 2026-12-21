<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import {
    AlertCircle,
    ArrowLeft,
    Check,
    CheckSquare,
    GraduationCap,
    Lock,
    Save,
    Search,
    UserCheck,
    Users,
    XSquare,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { toast } from 'vue-sonner';

interface KelasDetail {
    id: number;
    matakuliah_id: number;
    matakuliah_kode: string;
    matakuliah_nama: string;
    matakuliah_sks: number | string;
    periode_id: number;
    periode: string;
    koordinator_id: number;
    koordinator: string;
    dosen_id: number;
    dosen: string;
    tipe_kelas: string;
    total_peserta: number;
    total_kandidat: number;
}

interface PesertaCandidate {
    id: number;
    registrasi_id: number;
    name: string;
    npp_nim: string;
    email: string;
    phone: string;
    semester: string | number;
    sks: string | number;
    ipk: string | number;
    is_peserta: boolean;
    is_disabled?: boolean;
    other_class_info?: string | null;
    tanggal_registrasi: string;
}

const props = defineProps<{
    kelas: KelasDetail;
    peserta_candidates: PesertaCandidate[];
}>();

const selectedMahasiswaIds = ref<number[]>([]);

function initSelections() {
    selectedMahasiswaIds.value = props.peserta_candidates
        .filter((c) => c.is_peserta)
        .map((c) => c.id);
}

initSelections();

watch(
    () => props.peserta_candidates,
    () => {
        initSelections();
    },
    { deep: true }
);

const searchQuery = ref('');

const filteredCandidates = computed(() => {
    if (!searchQuery.value.trim()) {
        return props.peserta_candidates;
    }
    const q = searchQuery.value.toLowerCase();
    return props.peserta_candidates.filter((c) => {
        return (
            c.name.toLowerCase().includes(q) ||
            c.npp_nim.toLowerCase().includes(q) ||
            c.email.toLowerCase().includes(q)
        );
    });
});

const selectableFilteredCandidates = computed(() => {
    return filteredCandidates.value.filter((c) => !c.is_disabled);
});

const isAllFilteredSelected = computed(() => {
    if (selectableFilteredCandidates.value.length === 0) return false;
    return selectableFilteredCandidates.value.every((c) => selectedMahasiswaIds.value.includes(c.id));
});

const isSomeFilteredSelected = computed(() => {
    return (
        !isAllFilteredSelected.value &&
        selectableFilteredCandidates.value.some((c) => selectedMahasiswaIds.value.includes(c.id))
    );
});

function toggleSelectAllFiltered() {
    const selectableIds = selectableFilteredCandidates.value.map((c) => c.id);
    if (isAllFilteredSelected.value) {
        selectedMahasiswaIds.value = selectedMahasiswaIds.value.filter((id) => !selectableIds.includes(id));
    } else {
        const newSet = new Set([...selectedMahasiswaIds.value, ...selectableIds]);
        selectedMahasiswaIds.value = Array.from(newSet);
    }
}

function selectAllCandidates() {
    const selectableIds = props.peserta_candidates.filter((c) => !c.is_disabled).map((c) => c.id);
    const newSet = new Set([...selectedMahasiswaIds.value, ...selectableIds]);
    selectedMahasiswaIds.value = Array.from(newSet);
}

function deselectAllCandidates() {
    selectedMahasiswaIds.value = [];
}

function toggleCandidate(candidate: PesertaCandidate) {
    if (candidate.is_disabled) return;
    const idx = selectedMahasiswaIds.value.indexOf(candidate.id);
    if (idx > -1) {
        selectedMahasiswaIds.value.splice(idx, 1);
    } else {
        selectedMahasiswaIds.value.push(candidate.id);
    }
}

const form = useForm({
    mahasiswa_ids: selectedMahasiswaIds.value,
});

function submitSyncPeserta() {
    form.mahasiswa_ids = selectedMahasiswaIds.value;
    form.post(`/kelas/${props.kelas.id}/peserta`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Daftar peserta kelas berhasil diperbarui.');
        },
        onError: () => {
            toast.error('Gagal memperbarui daftar peserta kelas.');
        },
    });
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kelas',
                href: '/kelas',
            },
            {
                title: 'Peserta Kelas',
                href: '#',
            },
        ],
    },
});
</script>

<template>
    <Head :title="`Peserta Kelas - ${kelas.matakuliah_nama}`" />

    <div class="flex flex-col gap-4 p-4 md:p-6 w-full">
        <!-- Top Navigation Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <Link href="/kelas">
                    <Button variant="outline" size="icon" class="h-8 w-8 rounded cursor-pointer">
                        <ArrowLeft class="h-4 w-4" />
                    </Button>
                </Link>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                        <span>{{ kelas.matakuliah_kode }} - {{ kelas.matakuliah_nama }}</span>
                        <span class="text-xs px-2 py-0.5 rounded font-mono font-medium bg-muted text-muted-foreground">
                            {{ kelas.tipe_kelas }}
                        </span>
                    </h1>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Dosen: <strong class="text-foreground font-semibold">{{ kelas.dosen }}</strong> • Periode: {{ kelas.periode }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    variant="default"
                    size="sm"
                    class="gap-1.5 cursor-pointer text-xs h-8"
                    :disabled="form.processing"
                    @click="submitSyncPeserta"
                >
                    <Save class="h-3.5 w-3.5" />
                    <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Peserta' }}</span>
                </Button>
            </div>
        </div>

        <!-- Single-Row Summary Strip (Anti-AI-Slop: Replaces 4 giant cards) -->
        <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 px-3 rounded-lg border bg-card text-xs">
            <div class="flex items-center gap-3 text-muted-foreground flex-wrap">
                <span>Koordinator: <strong class="text-foreground font-medium">{{ kelas.koordinator }}</strong></span>
                <span>•</span>
                <span>Total Registrasi MK: <strong class="text-foreground font-medium">{{ kelas.total_kandidat }} Mahasiswa</strong></span>
            </div>
            <div class="flex items-center gap-1.5 font-medium">
                <UserCheck class="h-3.5 w-3.5 text-emerald-600" />
                <span>Terpilih Masuk Kelas:</span>
                <span class="font-bold text-foreground">{{ selectedMahasiswaIds.length }}</span>
                <span class="text-muted-foreground">/ {{ kelas.total_kandidat }}</span>
            </div>
        </div>

        <!-- Student Selection Table Container -->
        <div class="rounded-xl border bg-card text-card-foreground shadow-xs overflow-hidden">
            <!-- Table Toolbar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 p-3 border-b border-border bg-muted/20">
                <div class="relative w-full sm:w-64">
                    <Search class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari NIM atau Nama..."
                        class="w-full rounded-md border border-input bg-background pl-8 pr-3 py-1 text-xs text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-primary h-8"
                    />
                </div>

                <div class="flex items-center gap-1.5">
                    <Button variant="outline" size="sm" class="text-xs h-8 px-2.5 gap-1 cursor-pointer" @click="selectAllCandidates">
                        <CheckSquare class="h-3.5 w-3.5" />
                        <span>Pilih Semua</span>
                    </Button>
                    <Button variant="outline" size="sm" class="text-xs h-8 px-2.5 gap-1 cursor-pointer text-muted-foreground" @click="deselectAllCandidates">
                        <XSquare class="h-3.5 w-3.5" />
                        <span>Batal</span>
                    </Button>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b bg-muted/40 text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">
                            <th class="py-2.5 px-3 text-center w-10">
                                <input
                                    type="checkbox"
                                    class="h-3.5 w-3.5 rounded border-input text-primary focus:ring-primary cursor-pointer"
                                    :checked="isAllFilteredSelected"
                                    :indeterminate="isSomeFilteredSelected"
                                    @change="toggleSelectAllFiltered"
                                />
                            </th>
                            <th class="py-2.5 px-2.5 w-10 text-center font-mono">#</th>
                            <th class="py-2.5 px-3">NIM</th>
                            <th class="py-2.5 px-3">Nama Mahasiswa</th>
                            <th class="py-2.5 px-3">Email</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-foreground">
                        <tr
                            v-for="(candidate, index) in filteredCandidates"
                            :key="candidate.id"
                            class="transition-colors"
                            :class="[
                                candidate.is_disabled
                                    ? 'opacity-60 bg-muted/20 cursor-not-allowed'
                                    : 'hover:bg-muted/30 cursor-pointer',
                                selectedMahasiswaIds.includes(candidate.id)
                                    ? 'bg-primary/5'
                                    : ''
                            ]"
                            @click="toggleCandidate(candidate)"
                        >
                            <td class="py-2 px-3 text-center" @click.stop>
                                <input
                                    type="checkbox"
                                    :value="candidate.id"
                                    v-model="selectedMahasiswaIds"
                                    :disabled="candidate.is_disabled"
                                    class="h-3.5 w-3.5 rounded border-input text-primary focus:ring-primary"
                                    :class="candidate.is_disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'"
                                />
                            </td>

                            <td class="py-2 px-2.5 text-center text-muted-foreground font-mono">
                                {{ index + 1 }}
                            </td>

                            <td class="py-2 px-3 font-mono font-medium">
                                {{ candidate.npp_nim || '-' }}
                            </td>

                            <td class="py-2 px-3 font-medium">
                                <div class="flex items-center gap-1.5">
                                    <span>{{ candidate.name }}</span>
                                    <Lock v-if="candidate.is_disabled" class="h-3 w-3 text-amber-500 shrink-0" />
                                </div>
                            </td>

                            <td class="py-2 px-3 text-muted-foreground">
                                {{ candidate.email }}
                            </td>

                            <td class="py-2 px-3 text-center">
                                <span
                                    v-if="selectedMahasiswaIds.includes(candidate.id)"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"
                                >
                                    <Check class="h-3 w-3" />
                                    Masuk Kelas
                                </span>
                                <span
                                    v-else-if="candidate.is_disabled"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-amber-500/10 text-amber-700 dark:text-amber-400"
                                    :title="candidate.other_class_info || 'Sudah di kelas lain'"
                                >
                                    <AlertCircle class="h-3 w-3" />
                                    {{ candidate.other_class_info || 'Di Kelas Lain' }}
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-normal text-muted-foreground"
                                >
                                    Belum Terpilih
                                </span>
                            </td>
                        </tr>

                        <tr v-if="filteredCandidates.length === 0">
                            <td colspan="6" class="p-8 text-center text-muted-foreground text-xs">
                                {{ searchQuery ? 'Tidak ada mahasiswa yang cocok dengan pencarian.' : 'Belum ada mahasiswa yang registrasi untuk mata kuliah ini.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer -->
            <div class="flex flex-col sm:flex-row items-center justify-between p-3 border-t bg-muted/10 gap-3 text-xs">
                <div class="text-muted-foreground">
                    Terpilih <span class="font-bold text-foreground">{{ selectedMahasiswaIds.length }}</span> dari total <span class="font-bold text-foreground">{{ peserta_candidates.length }}</span> mahasiswa.
                </div>
                <Button
                    variant="default"
                    size="sm"
                    class="gap-1.5 cursor-pointer h-8 text-xs w-full sm:w-auto"
                    :disabled="form.processing"
                    @click="submitSyncPeserta"
                >
                    <Save class="h-3.5 w-3.5" />
                    <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                </Button>
            </div>
        </div>
    </div>
</template>
