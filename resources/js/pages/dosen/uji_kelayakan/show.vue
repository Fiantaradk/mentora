<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    ArrowLeft,
    ExternalLink,
    Lock,
    ChevronDown,
    MessageSquarePlus,
    Pencil,
    Loader2,
} from '@lucide/vue';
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

interface SubComponentItem {
    sub_komponen_id: number;
    sub_komponen_nama: string;
    is_kritis: boolean;
    urutan: number;
    komponen_kelayakan_id: number;
    hasil_penilaian: 'M' | 'BM' | 'TR' | null;
    catatan: string;
    has_saved?: boolean;
}

interface GroupEvaluation {
    komponen_kelayakan_id: number;
    komponen_nama: string;
    urutan: number;
    subs: SubComponentItem[];
}

interface TimPengujiItem {
    dosen_id: number;
    name: string;
    peran: string;
}

interface RekapGroupItem {
    komponen_id: number;
    komponen_nama: string;
    subs: Array<{
        sub_komponen_id: number;
        sub_komponen_nama: string;
        is_kritis: boolean;
        hasil_penilaian: 'M' | 'BM' | 'TR' | null;
        catatan: string;
    }>;
}

interface RekapPengujiItem {
    dosen_id: number;
    name: string;
    peran: string;
    has_submitted: boolean;
    m_count: number;
    bm_count: number;
    tr_count: number;
    kritis_bm_count: number;
    total_count: number;
    groups: RekapGroupItem[];
}

interface OverrideEvaluationItem {
    sub_komponen_id: number;
    komponen_kelayakan_id: number;
    komponen_nama: string;
    sub_komponen_nama: string;
    is_kritis: boolean;
    hasil_penilaian: 'M' | 'BM' | 'TR' | null;
    catatan: string;
}

interface ScheduleDetail {
    id: number;
    kelompok_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    judul_proyek: string;
    anggota_str: string;
    link_berkas?: string | null;
    ketua_penguji_id: number;
    ketua_penguji_name: string;
    is_ketua: boolean;
    tanggal_uji: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    status_final: string;
    catatan_final?: string | null;
    revisi_wajib?: string | null;
    batas_penyelesaian?: string | null;
    tanggal_review_ulang?: string | null;
    decided_at?: string | null;
    groups_evaluations: GroupEvaluation[];
    sub_evaluations_flat: SubComponentItem[];
    rekap_penguji: RekapPengujiItem[];
    tim_penguji: TimPengujiItem[];
    is_effective_locked: boolean;
    can_edit_self: boolean;
    can_edit_others: boolean;
    regular_examiners_locked: boolean;
}

const props = defineProps<{
    schedule: ScheduleDetail;
}>();

// Build reactive map for evaluations keyed by sub_komponen_id
const evaluationMap = ref<{
    [subId: number]: { hasil_penilaian: 'M' | 'BM' | 'TR' | null; catatan: string; komponen_kelayakan_id: number };
}>({});

// Initialize form evaluations map from flat list
props.schedule.sub_evaluations_flat.forEach((sub) => {
    evaluationMap.value[sub.sub_komponen_id] = {
        hasil_penilaian: sub.hasil_penilaian || null,
        catatan: sub.catatan || '',
        komponen_kelayakan_id: sub.komponen_kelayakan_id,
    };
});

const isCapstone1 = computed(() => {
    const mk = props.schedule.matakuliah_nama.toLowerCase();
    return mk.includes(' 1') || mk.includes(' i') || mk.includes('terpadu 1');
});

const form = useForm({
    evaluations: [] as Array<{
        sub_komponen_id: number;
        komponen_kelayakan_id: number;
        hasil_penilaian: 'M' | 'BM' | 'TR' | null;
        catatan: string;
    }>,
    status_final:
        props.schedule.status_final !== 'scheduled'
            ? props.schedule.status_final
            : isCapstone1.value
              ? 'go'
              : 'layak',
    catatan_final: props.schedule.catatan_final || '',
    revisi_wajib: props.schedule.revisi_wajib || '',
    batas_penyelesaian: props.schedule.batas_penyelesaian || '',
    tanggal_review_ulang: props.schedule.tanggal_review_ulang || '',
});

// Realtime summary counts of logged in dosen
const currentCounts = computed(() => {
    let m = 0;
    let bm = 0;
    let tr = 0;
    let kritisBm = 0;
    let totalKritis = 0;

    props.schedule.sub_evaluations_flat.forEach((sub) => {
        const val = evaluationMap.value[sub.sub_komponen_id]?.hasil_penilaian;
        if (sub.is_kritis) totalKritis++;
        if (val === 'M') m++;
        else if (val === 'BM') {
            bm++;
            if (sub.is_kritis) kritisBm++;
        } else if (val === 'TR') tr++;
    });

    const totalFilled = m + bm + tr;
    const totalSubs = props.schedule.sub_evaluations_flat.length;

    return { m, bm, tr, kritisBm, totalKritis, totalFilled, totalSubs };
});

const progressPercent = computed(() =>
    currentCounts.value.totalSubs > 0
        ? Math.round((currentCounts.value.totalFilled / currentCounts.value.totalSubs) * 100)
        : 0,
);

const expandedNotes = ref<Record<number, boolean>>({});

function toggleNote(subId: number) {
    expandedNotes.value[subId] = !expandedNotes.value[subId];
}

function shouldShowNote(subId: number): boolean {
    return Boolean(
        expandedNotes.value[subId] ||
            evaluationMap.value[subId]?.hasil_penilaian === 'BM' ||
            (evaluationMap.value[subId]?.catatan || '').trim().length > 0,
    );
}

function getGroupStats(grp: GroupEvaluation) {
    let filled = 0;
    let bm = 0;
    let kritisBm = 0;

    grp.subs.forEach((sub) => {
        const val = evaluationMap.value[sub.sub_komponen_id]?.hasil_penilaian;
        if (val) filled++;
        if (val === 'BM') {
            bm++;
            if (sub.is_kritis) kritisBm++;
        }
    });

    return {
        filled,
        total: grp.subs.length,
        bm,
        kritisBm,
    };
}

function autoSavePenilaian() {
    if (!props.schedule.can_edit_self) return;

    form.evaluations = Object.entries(evaluationMap.value).map(([subId, item]) => ({
        sub_komponen_id: Number(subId),
        komponen_kelayakan_id: item.komponen_kelayakan_id,
        hasil_penilaian: item.hasil_penilaian,
        catatan: item.catatan || '',
    }));

    form.post(`/dosen/uji-kelayakan/${props.schedule.id}`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            toast.success('Penilaian tersimpan otomatis.', { duration: 1500 });
        },
        onError: () => {
            toast.error('Gagal menyimpan penilaian. Mohon periksa isian.');
        },
    });
}

function setNilai(subId: number, val: 'M' | 'BM' | 'TR') {
    if (!props.schedule.can_edit_self) return;

    if (!evaluationMap.value[subId]) {
        evaluationMap.value[subId] = { hasil_penilaian: val, catatan: '', komponen_kelayakan_id: 0 };
    } else {
        evaluationMap.value[subId].hasil_penilaian = val;
    }
    autoSavePenilaian();
}

function setStatusFinal(status: string) {
    if (!props.schedule.is_ketua) return;
    form.status_final = status;
    autoSavePenilaian();
}

// Collapsible groups tracking
const collapsedGroups = ref<{ [id: number]: boolean }>({});

function toggleGroup(id: number) {
    collapsedGroups.value[id] = !collapsedGroups.value[id];
}

const allGroupsCollapsed = computed(
    () =>
        props.schedule.groups_evaluations.length > 0 &&
        props.schedule.groups_evaluations.every((g) => !!collapsedGroups.value[g.komponen_kelayakan_id]),
);

function toggleAllGroups() {
    const nextState = !allGroupsCollapsed.value;
    props.schedule.groups_evaluations.forEach((g) => {
        collapsedGroups.value[g.komponen_kelayakan_id] = nextState;
    });
}

const submittedExaminersCount = computed(
    () => props.schedule.rekap_penguji.filter((tp) => tp.has_submitted).length,
);

const statusOptions = computed<
    Array<{ value: string; label: string; description: string; tone: 'positive' | 'caution' | 'negative' }>
>(() => {
    if (isCapstone1.value) {
        return [
            {
                value: 'go',
                label: 'Go',
                description: 'Layak melanjutkan ke Capstone II',
                tone: 'positive',
            },
            {
                value: 'go_with_correction',
                label: 'Go with Correction',
                description: 'Layak dengan revisi minor',
                tone: 'positive',
            },
            {
                value: 'hold',
                label: 'Hold',
                description: 'Item wajib belum terpenuhi',
                tone: 'caution',
            },
            {
                value: 'redesign',
                label: 'Redesign',
                description: 'Perlu perubahan substansial',
                tone: 'negative',
            },
            {
                value: 'redefine_project',
                label: 'Redefine Project',
                description: 'Perlu perumusan ulang proyek',
                tone: 'negative',
            },
        ];
    }

    return [
        {
            value: 'layak',
            label: 'Layak',
            description: 'Desain akhir disetujui',
            tone: 'positive',
        },
        {
            value: 'layak_revisi_minor',
            label: 'Layak dengan Revisi Minor',
            description: 'Disetujui dengan perbaikan kecil',
            tone: 'positive',
        },
        {
            value: 'revisi',
            label: 'Revisi Mayor',
            description: 'Perlu perbaikan dan review ulang',
            tone: 'caution',
        },
        {
            value: 'tidak_layak',
            label: 'Belum Layak',
            description: 'Belum memenuhi kriteria kelayakan',
            tone: 'negative',
        },
    ];
});

// Override modal for Ketua Penguji
const isOverrideModalOpen = ref(false);
const selectedTargetExaminer = ref<RekapPengujiItem | null>(null);
const overrideForm = useForm({
    evaluations: [] as OverrideEvaluationItem[],
});

function openOverrideModal(examiner: RekapPengujiItem) {
    selectedTargetExaminer.value = examiner;
    const flatSubs: OverrideEvaluationItem[] = [];

    examiner.groups.forEach((grp) => {
        grp.subs.forEach((s) => {
            flatSubs.push({
                sub_komponen_id: s.sub_komponen_id,
                komponen_kelayakan_id: grp.komponen_id,
                komponen_nama: grp.komponen_nama,
                sub_komponen_nama: s.sub_komponen_nama,
                is_kritis: s.is_kritis,
                hasil_penilaian: s.hasil_penilaian,
                catatan: s.catatan || '',
            });
        });
    });

    overrideForm.evaluations = flatSubs;
    isOverrideModalOpen.value = true;
}

function submitOverridePenilaian() {
    if (!selectedTargetExaminer.value) return;

    overrideForm.post(
        `/dosen/uji-kelayakan/${props.schedule.id}/dosen-lain/${selectedTargetExaminer.value.dosen_id}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                isOverrideModalOpen.value = false;
                toast.success(`Penilaian milik ${selectedTargetExaminer.value?.name} berhasil diperbarui.`);
            },
            onError: () => {
                toast.error('Gagal memperbarui nilai dosen penguji target.');
            },
        },
    );
}

const nilaiChoices: Array<{ value: 'M' | 'BM' | 'TR'; title: string; activeClass: string }> = [
    {
        value: 'M',
        title: 'Memenuhi (M)',
        activeClass: 'bg-emerald-700 text-white dark:bg-emerald-600',
    },
    {
        value: 'BM',
        title: 'Belum Memenuhi (BM)',
        activeClass: 'bg-rose-700 text-white dark:bg-rose-600',
    },
    {
        value: 'TR',
        title: 'Tidak Relevan (TR)',
        activeClass: 'bg-slate-700 text-white dark:bg-slate-300 dark:text-slate-900',
    },
];

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    {
                        title: 'Penilaian Uji Kelayakan',
                        href: '/dosen/uji-kelayakan',
                    },
                    {
                        title: 'Formulir Checklist Kelayakan',
                        href: '#',
                    },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head :title="`Form Checklist Kelayakan - ${props.schedule.nama_kelompok}`" />

    <div class="mx-auto w-full max-w-7xl px-4 py-5 md:px-6 md:py-6 space-y-5">
        <!-- Header -->
        <header class="space-y-3">
            <Link
                href="/dosen/uji-kelayakan"
                class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors"
            >
                <ArrowLeft class="w-3.5 h-3.5" />
                <span>Kembali ke Daftar Penugasan</span>
            </Link>

            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted-foreground">
                        <span class="font-medium text-primary">{{ props.schedule.matakuliah_nama }}</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ props.schedule.is_ketua ? 'Ketua Penguji' : 'Dosen Penguji' }}</span>
                    </div>

                    <h1 class="text-xl font-semibold tracking-tight text-foreground">
                        {{ props.schedule.nama_kelompok }}
                    </h1>

                    <p class="text-sm text-foreground/85 leading-snug max-w-3xl">
                        {{ props.schedule.judul_proyek }}
                    </p>

                    <p class="text-xs text-muted-foreground">
                        Anggota: {{ props.schedule.anggota_str }}
                    </p>
                </div>

                <div v-if="props.schedule.link_berkas" class="shrink-0 flex items-center gap-2">
                    <a
                        :href="props.schedule.link_berkas"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md border border-border bg-background text-xs font-medium text-foreground hover:bg-muted transition-colors"
                    >
                        <ExternalLink class="w-3.5 h-3.5 text-muted-foreground" />
                        <span>Berkas Mahasiswa</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Quiet Lock Notice -->
        <div
            v-if="props.schedule.regular_examiners_locked"
            class="rounded-md border border-border border-l-2 bg-muted/35 px-3.5 py-2.5 text-xs flex items-start gap-2.5"
            :class="props.schedule.is_effective_locked ? 'border-l-rose-600' : 'border-l-amber-600'"
        >
            <Lock class="w-3.5 h-3.5 mt-0.5 shrink-0 text-muted-foreground" />
            <div>
                <p class="font-medium text-foreground">
                    <span v-if="props.schedule.is_effective_locked">
                        Pengisian Nilai Terkunci (+1 Hari / Koordinator)
                    </span>
                    <span v-else>Keputusan Final Telah Ditetapkan</span>
                </p>
                <p class="text-muted-foreground mt-0.5">
                    <span v-if="!props.schedule.is_ketua">
                        Pengisian dan penyuntingan nilai untuk Dosen Anggota telah ditutup. Hubungi Ketua Penguji jika diperlukan penyesuaian.
                    </span>
                    <span v-else>
                        Sebagai Ketua Penguji, Anda masih dapat menetapkan keputusan akhir dan menyesuaikan nilai penguji lain bila diperlukan.
                    </span>
                </p>
            </div>
        </div>

        <!-- Unified Context & Summary Bar -->
        <div
            class="rounded-lg border border-border bg-card grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border"
        >
            <!-- Jadwal & Ruang -->
            <div class="px-4 py-3 space-y-0.5">
                <div class="text-[11px] font-medium text-muted-foreground">Jadwal &amp; Ruang</div>
                <div class="text-xs font-medium text-foreground tabular-nums">
                    {{ props.schedule.tanggal_uji }} · {{ props.schedule.jam_mulai }}–{{ props.schedule.jam_selesai }} WIB
                </div>
                <div class="text-xs text-muted-foreground">Ruang {{ props.schedule.ruang }}</div>
            </div>

            <!-- Progres Penilaian -->
            <div class="px-4 py-3 space-y-1.5">
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="font-medium text-muted-foreground">Progres Penilaian</span>
                    <span class="font-medium text-foreground tabular-nums">
                        {{ currentCounts.totalFilled }}/{{ currentCounts.totalSubs }} ({{ progressPercent }}%)
                    </span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-muted overflow-hidden">
                    <div
                        class="h-full bg-primary transition-all duration-200"
                        :style="{ width: `${progressPercent}%` }"
                    />
                </div>
                <div class="text-[11px] text-muted-foreground">
                    {{ currentCounts.totalSubs - currentCounts.totalFilled }} item belum dinilai
                </div>
            </div>

            <!-- Distribusi Nilai -->
            <div class="px-4 py-3 space-y-1">
                <div class="text-[11px] font-medium text-muted-foreground">Distribusi Nilai</div>
                <div class="flex items-center gap-4 text-xs tabular-nums">
                    <span>
                        <span class="text-muted-foreground">M</span>
                        <span
                            class="ml-1 font-semibold"
                            :class="currentCounts.m > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-foreground'"
                        >
                            {{ currentCounts.m }}
                        </span>
                    </span>
                    <span>
                        <span class="text-muted-foreground">BM</span>
                        <span
                            class="ml-1 font-semibold"
                            :class="currentCounts.bm > 0 ? 'text-rose-700 dark:text-rose-400' : 'text-foreground'"
                        >
                            {{ currentCounts.bm }}
                        </span>
                    </span>
                    <span>
                        <span class="text-muted-foreground">TR</span>
                        <span
                            class="ml-1 font-semibold"
                            :class="currentCounts.tr > 0 ? 'text-foreground' : 'text-muted-foreground'"
                        >
                            {{ currentCounts.tr }}
                        </span>
                    </span>
                </div>
                <div class="text-[11px] text-muted-foreground">Dari {{ currentCounts.totalSubs }} kriteria</div>
            </div>

            <!-- Syarat Kritis (Hard Gate) -->
            <div class="px-4 py-3 space-y-0.5">
                <div class="text-[11px] font-medium text-muted-foreground">Syarat Kritis (Hard Gate)</div>
                <div class="flex items-center gap-2 text-xs font-medium text-foreground tabular-nums">
                    <span
                        class="w-2 h-2 rounded-full shrink-0"
                        :class="currentCounts.kritisBm > 0 ? 'bg-rose-600' : 'bg-emerald-600'"
                    />
                    <span v-if="currentCounts.kritisBm > 0" class="text-rose-700 dark:text-rose-400">
                        {{ currentCounts.kritisBm }} item kritis BM
                    </span>
                    <span v-else>Tidak ada kritis BM</span>
                </div>
                <div class="text-[11px] text-muted-foreground tabular-nums">
                    <span v-if="currentCounts.kritisBm > 0">Perlu perbaikan</span>
                    <span v-else>Dari {{ currentCounts.totalKritis }} item kritis</span>
                </div>
            </div>
        </div>

        <!-- Main Body -->
        <div class="grid grid-cols-1 gap-6 items-start" :class="props.schedule.is_ketua ? 'lg:grid-cols-12' : ''">
            <!-- Left / Main Rubric Column -->
            <section
                class="rounded-lg border border-border bg-card overflow-hidden"
                :class="props.schedule.is_ketua ? 'lg:col-span-8' : ''"
            >
                <!-- Toolbar -->
                <div class="px-4 py-3 border-b border-border flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-foreground">Rubrik Evaluasi Kelayakan</h2>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            M = Memenuhi · BM = Belum Memenuhi · TR = Tidak Relevan
                        </p>
                    </div>

                    <div class="flex items-center gap-3 text-[11px]">
                        <div v-if="props.schedule.can_edit_self" class="text-muted-foreground">
                            <span v-if="form.processing" class="inline-flex items-center gap-1.5 text-foreground">
                                <Loader2 class="w-3 h-3 animate-spin" />
                                <span>Menyimpan...</span>
                            </span>
                            <span v-else>Tersimpan otomatis</span>
                        </div>

                        <button
                            v-if="props.schedule.groups_evaluations.length > 1"
                            type="button"
                            @click="toggleAllGroups"
                            class="text-xs font-medium text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                        >
                            {{ allGroupsCollapsed ? 'Buka semua' : 'Tutup semua' }}
                        </button>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-if="props.schedule.groups_evaluations.length === 0"
                    class="p-8 text-center text-xs text-muted-foreground"
                >
                    Belum ada komponen dan sub komponen uji kelayakan yang ditentukan untuk mata kuliah ini.
                </div>

                <!-- Groups List -->
                <div v-else class="divide-y divide-border">
                    <div
                        v-for="(grp, gIdx) in props.schedule.groups_evaluations"
                        :key="grp.komponen_kelayakan_id"
                    >
                        <!-- Group Header -->
                        <button
                            type="button"
                            @click="toggleGroup(grp.komponen_kelayakan_id)"
                            class="w-full px-4 py-2.5 bg-muted/40 hover:bg-muted/60 transition-colors flex items-center justify-between gap-3 text-left cursor-pointer"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="text-[11px] font-mono text-muted-foreground tabular-nums shrink-0">
                                    {{ String(gIdx + 1).padStart(2, '0') }}
                                </span>
                                <span class="text-[13px] font-semibold text-foreground truncate">
                                    {{ grp.komponen_nama }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2.5 shrink-0 text-[11px] tabular-nums">
                                <span
                                    v-if="getGroupStats(grp).kritisBm > 0"
                                    class="text-rose-700 dark:text-rose-400 font-medium"
                                >
                                    {{ getGroupStats(grp).kritisBm }} kritis BM
                                </span>
                                <span class="text-muted-foreground">
                                    {{ getGroupStats(grp).filled }}/{{ getGroupStats(grp).total }}
                                </span>
                                <ChevronDown
                                    class="w-4 h-4 text-muted-foreground transition-transform duration-150"
                                    :class="collapsedGroups[grp.komponen_kelayakan_id] ? '-rotate-90' : ''"
                                />
                            </div>
                        </button>

                        <!-- Sub Components Rows -->
                        <div
                            v-show="!collapsedGroups[grp.komponen_kelayakan_id]"
                            class="divide-y divide-border/70"
                        >
                            <div
                                v-for="(sub, sIdx) in grp.subs"
                                :key="sub.sub_komponen_id"
                                class="px-4 py-3 transition-colors hover:bg-muted/20"
                                :class="
                                    sub.is_kritis && evaluationMap[sub.sub_komponen_id]?.hasil_penilaian === 'BM'
                                        ? 'border-l-2 border-l-rose-600 bg-rose-50/35 dark:bg-rose-950/15'
                                        : ''
                                "
                            >
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <!-- Criterion -->
                                    <div class="flex items-start gap-2.5 flex-1 min-w-0">
                                        <span class="text-[11px] font-mono text-muted-foreground pt-0.5 tabular-nums shrink-0 w-7">
                                            {{ gIdx + 1 }}.{{ sIdx + 1 }}
                                        </span>
                                        <p class="text-[13px] leading-snug text-foreground">
                                            {{ sub.sub_komponen_nama }}
                                            <span
                                                v-if="sub.is_kritis"
                                                class="ml-1.5 inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-medium bg-amber-500/15 text-amber-800 dark:text-amber-300 align-middle"
                                            >
                                                Kritis
                                            </span>
                                        </p>
                                    </div>

                                    <!-- Actions: Note toggle + Segmented Control -->
                                    <div class="flex items-center gap-2 shrink-0 self-end sm:self-start">
                                        <button
                                            v-if="props.schedule.can_edit_self && !shouldShowNote(sub.sub_komponen_id)"
                                            type="button"
                                            @click="toggleNote(sub.sub_komponen_id)"
                                            title="Tambah catatan"
                                            class="inline-flex items-center gap-1 h-7 px-2 rounded text-[11px] font-medium text-muted-foreground hover:text-foreground hover:bg-muted/60 transition-colors cursor-pointer"
                                        >
                                            <MessageSquarePlus class="w-3.5 h-3.5" />
                                            <span class="hidden sm:inline">Catatan</span>
                                        </button>

                                        <div
                                            role="radiogroup"
                                            :aria-label="sub.sub_komponen_nama"
                                            class="inline-flex items-center rounded-md border border-border bg-muted/40 p-0.5"
                                        >
                                            <button
                                                v-for="choice in nilaiChoices"
                                                :key="choice.value"
                                                type="button"
                                                role="radio"
                                                :aria-checked="
                                                    evaluationMap[sub.sub_komponen_id]?.hasil_penilaian === choice.value
                                                "
                                                :disabled="!props.schedule.can_edit_self"
                                                :title="choice.title"
                                                @click="setNilai(sub.sub_komponen_id, choice.value)"
                                                class="min-w-[36px] h-6 px-2 rounded-[4px] text-xs font-medium transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                                :class="
                                                    evaluationMap[sub.sub_komponen_id]?.hasil_penilaian === choice.value
                                                        ? choice.activeClass
                                                        : 'text-muted-foreground hover:text-foreground'
                                                "
                                            >
                                                {{ choice.value }}
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Conditional Note Row -->
                                <div v-if="shouldShowNote(sub.sub_komponen_id)" class="mt-2 pl-9">
                                    <input
                                        v-if="props.schedule.can_edit_self"
                                        type="text"
                                        v-model="evaluationMap[sub.sub_komponen_id].catatan"
                                        @blur="autoSavePenilaian"
                                        @change="autoSavePenilaian"
                                        placeholder="Catatan atau perbaikan yang diperlukan..."
                                        class="w-full text-xs rounded-md border border-border bg-background px-2.5 py-1.5 text-foreground placeholder:text-muted-foreground/60 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20"
                                    />
                                    <p
                                        v-else-if="(evaluationMap[sub.sub_komponen_id]?.catatan || '').trim()"
                                        class="text-xs text-muted-foreground"
                                    >
                                        Catatan: {{ evaluationMap[sub.sub_komponen_id].catatan }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Right Column: Final Decision & Examiner Recap (Ketua Penguji) -->
            <aside v-if="props.schedule.is_ketua" class="lg:col-span-4 lg:sticky lg:top-6 space-y-5">
                <!-- Card 1: Keputusan Kelayakan -->
                <div class="rounded-lg border border-border bg-card overflow-hidden">
                    <div class="px-4 py-3 border-b border-border flex items-baseline justify-between gap-2">
                        <h3 class="text-sm font-semibold text-foreground">Keputusan Kelayakan</h3>
                        <span class="text-[11px] text-muted-foreground">Ketua Penguji</span>
                    </div>

                    <div class="p-4 space-y-4">
                        <div class="space-y-1.5">
                            <span class="block text-xs font-medium text-muted-foreground">Status Kelayakan</span>
                            <div
                                role="radiogroup"
                                aria-label="Status Kelayakan"
                                class="rounded-md border border-border divide-y divide-border overflow-hidden"
                            >
                                <button
                                    v-for="opt in statusOptions"
                                    :key="opt.value"
                                    type="button"
                                    role="radio"
                                    :aria-checked="form.status_final === opt.value"
                                    @click="setStatusFinal(opt.value)"
                                    class="w-full px-3 py-2.5 text-left flex items-start gap-2.5 transition-colors cursor-pointer"
                                    :class="
                                        form.status_final === opt.value
                                            ? [
                                                  'bg-muted/60 border-l-2',
                                                  opt.tone === 'positive'
                                                      ? 'border-l-emerald-600'
                                                      : opt.tone === 'caution'
                                                        ? 'border-l-amber-600'
                                                        : 'border-l-rose-600',
                                              ]
                                            : 'bg-card hover:bg-muted/30'
                                    "
                                >
                                    <span
                                        class="mt-0.5 w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0"
                                        :class="
                                            form.status_final === opt.value
                                                ? opt.tone === 'positive'
                                                    ? 'border-emerald-600'
                                                    : opt.tone === 'caution'
                                                      ? 'border-amber-600'
                                                      : 'border-rose-600'
                                                : 'border-muted-foreground/40'
                                        "
                                    >
                                        <span
                                            v-if="form.status_final === opt.value"
                                            class="w-1.5 h-1.5 rounded-full"
                                            :class="
                                                opt.tone === 'positive'
                                                    ? 'bg-emerald-600'
                                                    : opt.tone === 'caution'
                                                      ? 'bg-amber-600'
                                                      : 'bg-rose-600'
                                            "
                                        />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-xs font-medium text-foreground">{{ opt.label }}</span>
                                        <span class="block text-[11px] text-muted-foreground mt-0.5">
                                            {{ opt.description }}
                                        </span>
                                    </span>
                                </button>
                            </div>

                            <p v-if="currentCounts.kritisBm > 0" class="text-[11px] text-rose-700 dark:text-rose-400">
                                Masih terdapat {{ currentCounts.kritisBm }} item kritis bernilai BM pada evaluasi Anda.
                            </p>
                        </div>

                        <!-- Catatan Umum -->
                        <div class="space-y-1">
                            <label class="block text-xs font-medium text-muted-foreground">Catatan Umum</label>
                            <textarea
                                v-model="form.catatan_final"
                                @blur="autoSavePenilaian"
                                rows="2"
                                placeholder="Catatan umum kelayakan dari tim penguji..."
                                class="w-full text-xs rounded-md border border-border px-2.5 py-2 bg-background text-foreground placeholder:text-muted-foreground/60 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20"
                            ></textarea>
                        </div>

                        <!-- Revisi Wajib -->
                        <div class="space-y-1">
                            <label class="block text-xs font-medium text-muted-foreground">Revisi Wajib</label>
                            <textarea
                                v-model="form.revisi_wajib"
                                @blur="autoSavePenilaian"
                                rows="2"
                                placeholder="Daftar revisi wajib yang harus diselesaikan kelompok..."
                                class="w-full text-xs rounded-md border border-border px-2.5 py-2 bg-background text-foreground placeholder:text-muted-foreground/60 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20"
                            ></textarea>
                        </div>

                        <!-- Dates -->
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label class="block text-xs font-medium text-muted-foreground">
                                    Batas Penyelesaian
                                </label>
                                <input
                                    type="date"
                                    v-model="form.batas_penyelesaian"
                                    @change="autoSavePenilaian"
                                    class="w-full text-xs rounded-md border border-border px-2.5 py-1.5 bg-background text-foreground focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20"
                                />
                            </div>
                            <div class="space-y-1">
                                <label class="block text-xs font-medium text-muted-foreground">
                                    Review Ulang (Opsional)
                                </label>
                                <input
                                    type="date"
                                    v-model="form.tanggal_review_ulang"
                                    @change="autoSavePenilaian"
                                    class="w-full text-xs rounded-md border border-border px-2.5 py-1.5 bg-background text-foreground focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20"
                                />
                            </div>
                        </div>

                        <Button
                            type="button"
                            class="w-full h-9 text-xs font-medium cursor-pointer"
                            @click="autoSavePenilaian"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Keputusan' }}
                        </Button>
                    </div>
                </div>

                <!-- Card 2: Tim Penguji -->
                <div class="rounded-lg border border-border bg-card overflow-hidden">
                    <div class="px-4 py-3 border-b border-border flex items-baseline justify-between gap-2">
                        <h3 class="text-sm font-semibold text-foreground">Tim Penguji</h3>
                        <span class="text-[11px] text-muted-foreground tabular-nums">
                            {{ submittedExaminersCount }}/{{ props.schedule.rekap_penguji.length }} mengisi
                        </span>
                    </div>

                    <div class="divide-y divide-border">
                        <div
                            v-for="tp in props.schedule.rekap_penguji"
                            :key="tp.dosen_id"
                            class="px-4 py-3 space-y-1.5"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-medium text-foreground truncate">{{ tp.name }}</div>
                                    <div class="text-[11px] text-muted-foreground flex items-center gap-1.5 mt-0.5">
                                        <span>{{ tp.peran }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span
                                            class="w-1.5 h-1.5 rounded-full shrink-0"
                                            :class="tp.has_submitted ? 'bg-emerald-600' : 'bg-muted-foreground/40'"
                                        />
                                        <span>{{ tp.has_submitted ? 'Sudah mengisi' : 'Belum mengisi' }}</span>
                                    </div>
                                </div>

                                <button
                                    v-if="tp.dosen_id !== props.schedule.ketua_penguji_id"
                                    type="button"
                                    @click="openOverrideModal(tp)"
                                    class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline cursor-pointer shrink-0 pt-0.5"
                                >
                                    <Pencil class="w-3 h-3" />
                                    <span>Ubah</span>
                                </button>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-muted-foreground tabular-nums">
                                <span>
                                    M <span class="font-medium text-foreground">{{ tp.m_count }}</span>
                                </span>
                                <span>
                                    BM
                                    <span
                                        class="font-medium"
                                        :class="tp.bm_count > 0 ? 'text-rose-700 dark:text-rose-400' : 'text-foreground'"
                                    >
                                        {{ tp.bm_count }}
                                    </span>
                                </span>
                                <span>
                                    TR <span class="font-medium text-foreground">{{ tp.tr_count }}</span>
                                </span>
                                <span
                                    v-if="tp.kritis_bm_count > 0"
                                    class="font-medium text-rose-700 dark:text-rose-400"
                                >
                                    {{ tp.kritis_bm_count }} kritis BM
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <!-- Dialog Penyesuaian Penilaian Dosen Lain (Khusus Ketua Penguji) -->
        <Dialog v-model:open="isOverrideModalOpen">
            <DialogContent class="sm:max-w-[700px] max-h-[85vh] flex flex-col">
                <DialogHeader>
                    <DialogTitle class="text-base font-semibold">Penyesuaian Penilaian</DialogTitle>
                    <DialogDescription class="text-xs">
                        Ubah checklist evaluasi milik {{ selectedTargetExaminer?.name }} sesuai hasil kesepakatan tim penguji.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitOverridePenilaian" class="space-y-4 py-1">
                    <div class="max-h-[58vh] overflow-y-auto -mx-1 px-1 divide-y divide-border/70">
                        <template v-for="(ev, idx) in overrideForm.evaluations" :key="ev.sub_komponen_id">
                            <div
                                v-if="
                                    idx === 0 ||
                                    ev.komponen_kelayakan_id !==
                                        overrideForm.evaluations[idx - 1].komponen_kelayakan_id
                                "
                                class="px-1 py-2 bg-muted/40 text-xs font-semibold text-foreground sticky top-0 z-10 border-b border-border"
                            >
                                {{ ev.komponen_nama }}
                            </div>

                            <div class="py-3 space-y-2">
                                <div class="flex items-start justify-between gap-3 text-xs">
                                    <div class="flex items-start gap-2 flex-1 min-w-0">
                                        <span class="text-[11px] font-mono text-muted-foreground pt-0.5 tabular-nums shrink-0">
                                            {{ idx + 1 }}.
                                        </span>
                                        <span class="text-[13px] leading-snug text-foreground">
                                            {{ ev.sub_komponen_nama }}
                                            <span
                                                v-if="ev.is_kritis"
                                                class="ml-1.5 inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-medium bg-amber-500/15 text-amber-800 dark:text-amber-300 align-middle"
                                            >
                                                Kritis
                                            </span>
                                        </span>
                                    </div>

                                    <div
                                        role="radiogroup"
                                        :aria-label="ev.sub_komponen_nama"
                                        class="inline-flex items-center rounded-md border border-border bg-muted/40 p-0.5 shrink-0"
                                    >
                                        <button
                                            v-for="choice in nilaiChoices"
                                            :key="choice.value"
                                            type="button"
                                            role="radio"
                                            :aria-checked="ev.hasil_penilaian === choice.value"
                                            :title="choice.title"
                                            @click="ev.hasil_penilaian = choice.value"
                                            class="min-w-[34px] h-6 px-2 rounded-[4px] text-xs font-medium transition-colors cursor-pointer"
                                            :class="
                                                ev.hasil_penilaian === choice.value
                                                    ? choice.activeClass
                                                    : 'text-muted-foreground hover:text-foreground'
                                            "
                                        >
                                            {{ choice.value }}
                                        </button>
                                    </div>
                                </div>

                                <div class="pl-5">
                                    <input
                                        type="text"
                                        v-model="ev.catatan"
                                        placeholder="Catatan atau masukan..."
                                        class="w-full text-xs rounded-md border border-border bg-background px-2.5 py-1.5 text-foreground placeholder:text-muted-foreground/60 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20"
                                    />
                                </div>
                            </div>
                        </template>
                    </div>

                    <DialogFooter class="flex justify-end gap-2 pt-3 border-t border-border">
                        <Button type="button" variant="outline" @click="isOverrideModalOpen = false">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="overrideForm.processing">
                            {{ overrideForm.processing ? 'Menyimpan...' : 'Simpan Penyesuaian' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
