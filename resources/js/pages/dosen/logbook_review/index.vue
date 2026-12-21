<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    BookOpen,
    CheckCircle2,
    Clock,
    Printer,
    AlertTriangle,
    ExternalLink,
    Link2,
    ChevronDown,
    ChevronUp,
    ChevronsDown,
    ChevronsUp,
    Search,
    Check,
    Pencil,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

interface KelasOptionItem {
    id: number;
    matakuliah_id: number;
    matakuliah_kode: string;
    matakuliah_nama: string;
    periode: string;
    label: string;
}

interface KelasInfo {
    id: number;
    matakuliah_kode: string;
    matakuliah_nama: string;
    periode: string;
    tipe_kelas: string;
}

interface GroupMember {
    id: number;
    name: string;
    npp_nim: string;
    email: string;
    can_print?: boolean;
}

interface SubmissionItem {
    id: number;
    mahasiswa_name: string;
    mahasiswa_nim: string;
    deskripsi: string;
    link_drive: string;
    created_at: string;
    status: 'pending' | 'diterima' | 'revisi';
    catatan?: string | null;
    dosen_name?: string | null;
    reviewed_at?: string | null;
}

interface KomponenGrouping {
    bimbingan_id: number;
    komponen: string;
    urutan: number;
    submissions: SubmissionItem[];
}

interface KelompokReviewItem {
    id: number;
    nama_kelompok: string;
    total_anggota: number;
    anggota: GroupMember[];
    total_logbook: number;
    pending_count: number;
    komponen_grouping: KomponenGrouping[];
}

const props = defineProps<{
    has_active_kelas: boolean;
    kelas_options?: KelasOptionItem[];
    selected_kelas_id?: number | null;
    kelas_info?: KelasInfo | null;
    kelompok_reviews?: KelompokReviewItem[];
    total_pending?: number;
}>();

const kelasOptions = computed<KelasOptionItem[]>(() => props.kelas_options || []);
const kelompokReviews = computed<KelompokReviewItem[]>(() => props.kelompok_reviews || []);

const activeMatakuliahId = ref<number | string>(props.selected_kelas_id || '');
const filterStatus = ref<'all' | 'pending'>('all');
const searchQuery = ref('');

watch(
    () => props.selected_kelas_id,
    (newVal) => {
        if (newVal) {
            activeMatakuliahId.value = newVal;
        }
    }
);

function switchMatakuliah(e: Event) {
    const target = e.target as HTMLSelectElement;
    const selectedId = target.value;
    if (selectedId) {
        router.get(
            '/dosen/logbook-review',
            { matakuliah_id: selectedId },
            { preserveState: true, preserveScroll: true }
        );
    }
}

const filteredKelompokReviews = computed(() => {
    return kelompokReviews.value.filter((kelompok) => {
        const q = searchQuery.value.toLowerCase().trim();
        const matchesSearch =
            !q ||
            kelompok.nama_kelompok.toLowerCase().includes(q) ||
            kelompok.anggota.some(
                (m) => m.name.toLowerCase().includes(q) || m.npp_nim.toLowerCase().includes(q)
            );

        if (filterStatus.value === 'pending') {
            return matchesSearch && kelompok.pending_count > 0;
        }
        return matchesSearch;
    });
});

function visibleKomponenGrouping(kelompok: KelompokReviewItem) {
    if (filterStatus.value === 'pending') {
        return kelompok.komponen_grouping.filter((kg) =>
            kg.submissions.some((sub) => sub.status === 'pending')
        );
    }
    return kelompok.komponen_grouping;
}

function filteredSubmissionsForKomponen(kompGroup: KomponenGrouping) {
    if (filterStatus.value === 'pending') {
        return kompGroup.submissions.filter((sub) => sub.status === 'pending');
    }
    return kompGroup.submissions;
}

function formatDate(dateStr: string) {
    try {
        return new Date(dateStr).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return dateStr;
    }
}

const expandedKelompokIds = ref<number[]>([]);

function toggleKelompokAccordion(id: number) {
    const index = expandedKelompokIds.value.indexOf(id);
    if (index > -1) {
        expandedKelompokIds.value.splice(index, 1);
    } else {
        expandedKelompokIds.value.push(id);
    }
}

function isKelompokExpanded(id: number): boolean {
    return expandedKelompokIds.value.includes(id);
}

function expandAllKelompok() {
    expandedKelompokIds.value = filteredKelompokReviews.value.map((k) => k.id);
}

function collapseAllKelompok() {
    expandedKelompokIds.value = [];
}

watch(
    () => kelompokReviews.value,
    (newList) => {
        if (newList && newList.length > 0) {
            const pendingIds = newList.filter((k) => k.pending_count > 0).map((k) => k.id);
            expandedKelompokIds.value = pendingIds.length > 0 ? pendingIds : [newList[0].id];
        }
    },
    { immediate: true, deep: true }
);

const isReviewModalOpen = ref(false);
const selectedLogbook = ref<SubmissionItem | null>(null);

const form = useForm({
    logbook_id: 0 as number,
    status: 'diterima' as 'diterima' | 'revisi',
    catatan: '',
});

const modalTitle = computed(() =>
    form.status === 'revisi' ? 'Minta Revisi' : 'Ubah Hasil Review'
);

// One click, no dialog — the fast path for the common case.
function quickApproveLogbook(item: SubmissionItem) {
    router.post(
        '/dosen/logbook-review',
        {
            logbook_id: item.id,
            status: 'diterima',
            catatan: 'Disetujui',
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(`Logbook bimbingan ${item.mahasiswa_name} berhasil disetujui!`);
            },
        }
    );
}

// Second click only appears when a decision actually requires a note.
function openRevisiModal(item: SubmissionItem) {
    selectedLogbook.value = item;
    form.logbook_id = item.id;
    form.status = 'revisi';
    form.catatan = item.catatan || '';
    form.clearErrors();
    isReviewModalOpen.value = true;
}

// Only shown on already-reviewed items, in case a decision needs correcting.
function openEditModal(item: SubmissionItem) {
    selectedLogbook.value = item;
    form.logbook_id = item.id;
    form.status = item.status === 'revisi' ? 'revisi' : 'diterima';
    form.catatan = item.catatan || '';
    form.clearErrors();
    isReviewModalOpen.value = true;
}

function submitReview() {
    form.post('/dosen/logbook-review', {
        preserveScroll: true,
        onSuccess: () => {
            isReviewModalOpen.value = false;
            toast.success('Hasil review logbook berhasil disimpan.');
        },
    });
}

function handleCetakLogbookDosen(kelompokId: number, mahasiswaId: number) {
    router.get('/dosen/logbook-review/cetak', {
        kelompok_id: kelompokId,
        mahasiswa_id: mahasiswaId,
    });
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [{ title: 'Logbook Review', href: '/dosen/logbook-review' }],
            },
            () => page
        ),
});
</script>

<template>
    <Head title="Logbook Review Dosen" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6 max-w-8xl mx-auto w-full">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-card p-3.5 rounded-lg border shadow-2xs">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-primary/10 text-primary rounded-lg shrink-0">
                    <BookOpen class="w-4 h-4" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-gray-900 dark:text-gray-100">
                        Review Logbook Bimbingan
                    </h1>
                    <p v-if="has_active_kelas" class="text-[11px] text-muted-foreground">
                        Setujui langsung, atau minta revisi bila perlu perbaikan.
                    </p>
                </div>
            </div>

            <div v-if="has_active_kelas" class="flex items-center gap-2">
                <div v-if="kelasOptions.length > 1" class="flex items-center gap-2">
                    <select
                        v-model="activeMatakuliahId"
                        @change="switchMatakuliah"
                        class="h-8 text-xs font-semibold rounded-lg border border-input bg-background px-2.5 py-1 focus:outline-none focus:ring-1 focus:ring-primary cursor-pointer max-w-[240px]"
                    >
                        <option v-for="item in kelasOptions" :key="item.id" :value="item.id">
                            {{ item.label }}
                        </option>
                    </select>
                </div>

                <span
                    v-if="total_pending !== undefined && total_pending > 0"
                    class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 flex items-center gap-1"
                >
                    <Clock class="w-3 h-3" />
                    {{ total_pending }} Pending
                </span>
                <span
                    v-else
                    class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center gap-1"
                >
                    <CheckCircle2 class="w-3 h-3" />
                    Semua sudah direview
                </span>
            </div>
        </div>

        <div v-if="!has_active_kelas" class="bg-card border border-dashed rounded-lg p-6 text-center text-xs text-muted-foreground">
            Tidak ada kelas pada periode akademik aktif saat ini.
        </div>

        <div v-else class="space-y-3">
            <!-- Filter & search -->
            <div class="bg-card border rounded-lg p-2.5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <div class="flex items-center gap-1 bg-muted/60 p-1 rounded-lg">
                        <button
                            @click="filterStatus = 'all'"
                            :class="[
                                'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer',
                                filterStatus === 'all' ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground',
                            ]"
                        >
                            Semua
                        </button>
                        <button
                            @click="filterStatus = 'pending'"
                            :class="[
                                'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer flex items-center gap-1',
                                filterStatus === 'pending' ? 'bg-background text-amber-600 font-bold shadow-2xs' : 'text-muted-foreground',
                            ]"
                        >
                            <Clock class="w-3 h-3" />
                            <span>Perlu Direview</span>
                        </button>
                    </div>

                    <button
                        v-if="expandedKelompokIds.length < filteredKelompokReviews.length"
                        @click="expandAllKelompok"
                        class="hidden sm:flex items-center gap-1 text-[11px] font-medium text-muted-foreground hover:text-primary px-2 py-1"
                    >
                        <ChevronsDown class="w-3 h-3" /> Buka semua
                    </button>
                    <button
                        v-else
                        @click="collapseAllKelompok"
                        class="hidden sm:flex items-center gap-1 text-[11px] font-medium text-muted-foreground hover:text-primary px-2 py-1"
                    >
                        <ChevronsUp class="w-3 h-3" /> Tutup semua
                    </button>
                </div>

                <div class="relative w-full md:w-90">
                    <Search class="w-3.5 h-3.5 absolute left-2.5 top-2 text-muted-foreground" />
                    <Input v-model="searchQuery" placeholder="Cari mahasiswa / kelompok..." class="h-7 text-xs pl-8 rounded-lg" />
                </div>
            </div>

            <!-- Groups -->
            <div v-if="filteredKelompokReviews.length === 0" class="bg-card rounded-lg border p-6 text-center text-xs text-muted-foreground">
                Tidak ada data kelompok atau logbook ditemukan.
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="kelompok in filteredKelompokReviews"
                    :key="kelompok.id"
                    class="bg-card rounded-lg border shadow-2xs overflow-hidden"
                >
                    <!-- Group header -->
                    <div
                        @click="toggleKelompokAccordion(kelompok.id)"
                        class="p-3 flex items-center justify-between gap-3 cursor-pointer bg-card hover:bg-muted/30 transition-colors"
                        :class="isKelompokExpanded(kelompok.id) ? 'border-b bg-muted/10' : ''"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">                                                                              
                            <h3 class="font-bold text-xs text-gray-900 dark:text-gray-100 flex items-center gap-1.5 truncate">
                                <span class="truncate">{{ kelompok.nama_kelompok }}</span>
                                <span class="font-normal text-muted-foreground shrink-0">({{ kelompok.total_anggota }} Mhs)</span>
                            </h3>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span
                                v-if="kelompok.pending_count > 0"
                                class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20"
                            >
                                {{ kelompok.pending_count }} Pending
                            </span>
                            <span v-else class="px-2 py-0.5 text-[10px] font-medium rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                ACC
                            </span>
                            <ChevronDown v-if="!isKelompokExpanded(kelompok.id)" class="w-4 h-4 text-muted-foreground" />
                            <ChevronUp v-else class="w-4 h-4 text-primary" />
                        </div>
                    </div>

                    <!-- Group content -->
                    <div v-show="isKelompokExpanded(kelompok.id)" class="p-3.5 space-y-3">
                        <!-- Members -->
                        <div class="flex items-center gap-1.5 flex-wrap text-xs bg-muted/30 p-2 rounded-lg border">
                            <span class="font-semibold text-muted-foreground text-[11px] mr-1">Anggota:</span>
                            <div
                                v-for="mhs in kelompok.anggota"
                                :key="mhs.id"
                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-background border text-[11px]"
                            >
                                <span>{{ mhs.name }}</span>
                                <span class="font-mono text-muted-foreground text-[10px]">({{ mhs.npp_nim }})</span>
                                <button
                                    type="button"
                                    :disabled="!mhs.can_print"
                                    @click.stop="handleCetakLogbookDosen(kelompok.id, mhs.id)"
                                    :title="mhs.can_print ? 'Cetak logbook' : 'Logbook belum lengkap untuk dicetak'"
                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold border transition-all ml-1 cursor-pointer"
                                    :class="mhs.can_print ? 'bg-primary/10 text-primary border-primary/20 hover:bg-primary hover:text-white' : 'bg-muted text-muted-foreground opacity-50 cursor-not-allowed'"
                                >
                                    <Printer class="w-3 h-3" />
                                    <span>Cetak</span>
                                </button>
                            </div>
                        </div>

                        <!-- Submissions grouped by guidance component -->
                        <div v-if="kelompok.total_logbook === 0" class="py-3 text-[11px] text-muted-foreground italic text-center border rounded-lg">
                            Belum ada pengajuan logbook.
                        </div>

                        <div v-else-if="visibleKomponenGrouping(kelompok).length === 0" class="py-3 text-[11px] text-muted-foreground italic text-center border rounded-lg">
                            Tidak ada pengajuan logbook yang perlu direview pada kelompok ini.
                        </div>

                        <div v-else class="space-y-3">
                            <div
                                v-for="kompGroup in visibleKomponenGrouping(kelompok)"
                                :key="kompGroup.bimbingan_id"
                                class="space-y-2 rounded-lg border bg-muted/10 p-2.5"
                            >
                                <!-- Component Header -->
                                <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-border/50">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="px-2 py-0.5 text-[10px] font-extrabold rounded bg-primary/10 text-primary border border-primary/20 shrink-0">
                                            Komponen {{ kompGroup.urutan }}
                                        </span>
                                        <span class="font-bold text-xs text-foreground truncate">
                                            {{ kompGroup.komponen }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] font-medium text-muted-foreground shrink-0">
                                        {{ filteredSubmissionsForKomponen(kompGroup).length }} Bimbingan
                                    </span>
                                </div>

                                <!-- Student Submissions under this component -->
                                <div v-if="filteredSubmissionsForKomponen(kompGroup).length === 0" class="py-2 text-[11px] text-muted-foreground italic text-center">
                                    Belum ada bimbingan untuk komponen ini.
                                </div>

                                <div v-else class="space-y-2 pt-0.5">
                                    <div
                                        v-for="sub in filteredSubmissionsForKomponen(kompGroup)"
                                        :key="sub.id"
                                        class="p-2.5 rounded-lg border bg-background text-xs space-y-1.5 shadow-2xs"
                                        :class="sub.status === 'pending' ? 'border-amber-500/40 bg-amber-500/5' : ''"
                                    >
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-bold text-xs text-gray-900 dark:text-gray-100">{{ sub.mahasiswa_name }}</span>
                                                    <span class="text-muted-foreground font-mono text-[10px]">({{ sub.mahasiswa_nim }})</span>
                                                </div>
                                                <p class="text-[10px] text-muted-foreground mt-0.5">{{ formatDate(sub.created_at) }}</p>
                                            </div>

                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <template v-if="sub.status === 'pending'">
                                                    <Button
                                                        @click="quickApproveLogbook(sub)"
                                                        size="sm"
                                                        class="h-6 px-2 text-[10px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white flex items-center gap-1 cursor-pointer"
                                                    >
                                                        <Check class="w-3 h-3" />
                                                        <span>Setujui</span>
                                                    </Button>
                                                    <Button
                                                        @click="openRevisiModal(sub)"
                                                        size="sm"
                                                        variant="outline"
                                                        class="h-6 px-2 text-[10px] flex items-center gap-1 cursor-pointer text-destructive border-destructive/30 hover:bg-destructive/10"
                                                    >
                                                        <AlertTriangle class="w-3 h-3" />
                                                        <span>Revisi</span>
                                                    </Button>
                                                </template>
                                                <template v-else>
                                                    <span
                                                        v-if="sub.status === 'diterima'"
                                                        class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                                                    >
                                                        ACC
                                                    </span>
                                                    <span v-else class="px-2 py-0.5 text-[10px] font-bold rounded bg-destructive/10 text-destructive">
                                                        Revisi
                                                    </span>
                                                    <button
                                                        @click="openEditModal(sub)"
                                                        class="inline-flex items-center gap-1 text-[10px] text-muted-foreground hover:text-primary cursor-pointer"
                                                        title="Ubah hasil review"
                                                    >
                                                        <Pencil class="w-3 h-3" />
                                                    </button>
                                                </template>
                                            </div>
                                        </div>

                                        <p class="text-xs whitespace-pre-line text-foreground leading-snug bg-muted/30 p-2 rounded border">
                                            {{ sub.deskripsi }}
                                        </p>

                                        <div class="flex items-center justify-between gap-2 text-[10px]">
                                            <a :href="sub.link_drive" target="_blank" class="text-primary hover:underline font-semibold flex items-center gap-1 shrink-0">
                                                <Link2 class="w-3 h-3" />
                                                <span>Link Drive</span>
                                                <ExternalLink class="w-2.5 h-2.5" />
                                            </a>
                                            <span v-if="sub.catatan" class="text-muted-foreground italic truncate">"{{ sub.catatan }}"</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review / revision dialog (only reached when a note is actually needed) -->
        <Dialog :open="isReviewModalOpen" @update:open="isReviewModalOpen = $event">
            <DialogContent class="sm:max-w-[420px] p-4 rounded-xl">
                <DialogHeader>
                    <DialogTitle class="text-sm font-bold">
                        {{ modalTitle }} — {{ selectedLogbook?.mahasiswa_name }}
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitReview" class="space-y-3 py-1">
                    <div class="space-y-1">
                        <Label class="text-xs font-semibold">Keputusan</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="form.status = 'diterima'"
                                class="p-2 rounded-lg border text-xs font-bold flex items-center justify-center gap-1 cursor-pointer"
                                :class="form.status === 'diterima' ? 'bg-emerald-500/15 border-emerald-500 text-emerald-700 dark:text-emerald-300' : 'bg-background'"
                            >
                                <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600" />
                                <span>Setujui (ACC)</span>
                            </button>

                            <button
                                type="button"
                                @click="form.status = 'revisi'"
                                class="p-2 rounded-lg border text-xs font-bold flex items-center justify-center gap-1 cursor-pointer"
                                :class="form.status === 'revisi' ? 'bg-destructive/15 border-destructive text-destructive' : 'bg-background'"
                            >
                                <AlertTriangle class="w-3.5 h-3.5 text-destructive" />
                                <span>Revisi</span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <Label for="catatan" class="text-xs font-semibold">
                            Catatan {{ form.status === 'revisi' ? '(wajib diisi agar mahasiswa tahu yang perlu diperbaiki)' : '' }}
                        </Label>
                        <textarea
                            id="catatan"
                            v-model="form.catatan"
                            rows="3"
                            placeholder="Catatan..."
                            class="w-full p-2 text-xs rounded border border-input bg-background"
                        ></textarea>
                    </div>

                    <DialogFooter class="pt-2 border-t">
                        <Button type="button" variant="outline" size="sm" @click="isReviewModalOpen = false" class="h-8 text-xs">Batal</Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="h-8 text-xs font-semibold">Simpan</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>