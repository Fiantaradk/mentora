<script setup lang="ts">
import { Head, useForm, Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import {
    GraduationCap,
    CheckCircle2,
    Clock,
    UserCheck,
    Lock,
    ArrowLeft,
    Printer,
    User,
    Users,
    HelpCircle,
    RotateCw,
    AlertTriangle,
    ExternalLink,
    Award,
    ShieldCheck,
    Info,
    ChevronDown,
    ChevronUp,
    ChevronRight,
    Lightbulb,
    Sparkles,
    Check,
    X,
    MessageSquare,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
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

interface SubKomponenItem {
    id: number;
    sub_komponen: string;
    bobot: number;
    urutan: number;
    deskripsi?: string | null;
}

interface KomponenItem {
    id: number;
    matakuliah_id?: number;
    matakuliah?: {
        id: number;
        kode: string;
        nama: string;
    };
    komponen: string;
    kategori_penilai: string;
    bobot: number;
    urutan: number;
    sub_komponen?: SubKomponenItem[];
    subKomponenPenilaian?: SubKomponenItem[];
}

interface PesertaItem {
    id: number;
    name: string;
    npp_nim: string;
    link_berkas?: string | null;
    status_publikasi?: number | null;
    profile_url?: string | null;
}

interface ExistingPenilaianItem {
    id: number;
    dosen_id: number;
    mahasiswa_user_id: number;
    komponen_penilaian_id: number;
    sub_komponen_penilaian_id?: number | null;
    nilai: number;
    catatan?: string | null;
}

interface PengujiStatusItem {
    dosen_id: number;
    name: string;
    npp_nim: string;
    peran: string;
    has_submitted: boolean;
    submitted_count: number;
}

interface ScheduleDetail {
    id: number;
    kelompok_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    judul_proyek: string;
    tanggal_ujian: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    status_final: string;
    catatan_final?: string | null;
    is_effective_locked: boolean;
}

interface MbkmCpmkItem {
    id: number;
    kode_cpmk: string;
    deskripsi: string;
    bobot: number;
    urutan: number;
}

interface MbkmPlotCourseItem {
    mbkm_matakuliah_konversi_id: number;
    kode_mk: string;
    nama_mk: string;
    sks: number;
    dosen_id: number;
    dosen_name: string;
    dosen_npp: string;
    can_edit: boolean;
    cpmks: MbkmCpmkItem[];
}

interface MbkmExistingPenilaianCpmkItem {
    id?: number;
    mahasiswa_user_id: number;
    mbkm_matakuliah_konversi_id: number;
    mbkm_cpmk_id: number;
    dosen_id?: number;
    nilai: number;
    catatan?: string | null;
}

interface MbkmExistingNilaiMkItem {
    mahasiswa_user_id: number;
    mbkm_matakuliah_konversi_id: number;
    nilai_angka: number;
    nilai_huruf: string;
    bobot_mutu: number;
    status: string;
}

interface BobotSummary {
    skema: 'combined_100' | 'average' | string;
    skema_label: string;
    bobot_pembimbing: number;
    bobot_penguji: number;
    total_bobot: number;
    ada_komponen_pembimbing: boolean;
    ada_komponen_penguji: boolean;
}

const props = defineProps<{
    jadwal: ScheduleDetail;
    is_ketua: boolean;
    current_peran?: string;
    user_perans?: string[];
    is_pembimbing?: boolean;
    is_penguji?: boolean;
    has_dual_role?: boolean;
    ketua_penguji_id?: number;
    peserta_list: PesertaItem[];
    komponen_penilaian: KomponenItem[];
    bobot_summary?: BobotSummary;
    penguji_status: PengujiStatusItem[];
    existing_penilaian: ExistingPenilaianItem[];
    is_mbkm?: boolean;
    mbkm_plot_courses?: MbkmPlotCourseItem[];
    mbkm_penilaian_cpmk?: MbkmExistingPenilaianCpmkItem[];
    mbkm_nilai_matakuliah?: MbkmExistingNilaiMkItem[];
}>();

/* ---------------------------------------------------------------------- */
/* State                                                                  */
/* ---------------------------------------------------------------------- */

const activeStudentId = ref<number>(props.peserta_list[0]?.id ?? 0);

// Default role mode: jika dosen hanya pembimbing, default ke 'pembimbing', selain itu 'penguji'
const initialRoleMode = (props.is_pembimbing && !props.is_penguji) ? 'pembimbing' : 'penguji';
const activeRoleMode = ref<'penguji' | 'pembimbing'>(initialRoleMode);

const isSeminarPublikasi = computed(() => {
    const mk = (props.jadwal.matakuliah_nama || '').toLowerCase();
    return mk.includes('seminar') || mk.includes('publikasi');
});

const hasPembimbingComponents = computed(() => {
    return (props.komponen_penilaian || []).some(
        (k) => (k.kategori_penilai || '').toLowerCase() === 'pembimbing'
    );
});

const hasPengujiComponents = computed(() => {
    return (props.komponen_penilaian || []).some(
        (k) => (k.kategori_penilai || 'penguji').toLowerCase() !== 'pembimbing'
    );
});

const hasDualRoleOptions = computed(() => {
    if (props.is_mbkm) return false;
    return (props.has_dual_role || (props.is_pembimbing && props.is_penguji)) && hasPembimbingComponents.value && hasPengujiComponents.value;
});

const displayedKomponenList = computed(() => {
    if (props.is_mbkm) return [];
    const list = props.komponen_penilaian || [];
    const filtered = list.filter((komp) => {
        const kat = (komp.kategori_penilai || 'penguji').toLowerCase();
        return activeRoleMode.value === 'pembimbing' ? kat === 'pembimbing' : kat !== 'pembimbing';
    });

    if (filtered.length === 0 && activeRoleMode.value === 'penguji') {
        return list;
    }

    return filtered;
});

function getRoleMaxBobot(roleMode: 'penguji' | 'pembimbing'): number {
    if (props.bobot_summary) {
        const val = roleMode === 'pembimbing'
            ? props.bobot_summary.bobot_pembimbing
            : props.bobot_summary.bobot_penguji;
        if (val > 0) return Math.round(val * 100) / 100;
    }

    const list = props.komponen_penilaian || [];
    const filtered = list.filter((komp) => {
        const kat = (komp.kategori_penilai || 'penguji').toLowerCase();
        return roleMode === 'pembimbing' ? kat === 'pembimbing' : kat !== 'pembimbing';
    });
    const target = filtered.length > 0 ? filtered : (roleMode === 'penguji' ? list : []);
    const sum = target.reduce((acc, k) => acc + Number(k.bobot || 0), 0);
    return sum > 0 ? Math.round(sum * 100) / 100 : 100;
}

const activeRoleMaxBobot = computed<number>(() => getRoleMaxBobot(activeRoleMode.value));

const isCombinedScheme = computed<boolean>(() => {
    if (props.bobot_summary) {
        return props.bobot_summary.skema === 'combined_100';
    }
    const list = props.komponen_penilaian || [];
    const bobotPembimbing = list
        .filter((k) => (k.kategori_penilai || '').toLowerCase() === 'pembimbing')
        .reduce((s, k) => s + Number(k.bobot || 0), 0);
    const bobotPenguji = list
        .filter((k) => (k.kategori_penilai || 'penguji').toLowerCase() !== 'pembimbing')
        .reduce((s, k) => s + Number(k.bobot || 0), 0);
    return bobotPembimbing > 0 && bobotPenguji > 0 && (bobotPembimbing + bobotPenguji) <= 100.01;
});

const isStatusModalOpen = ref(false);
const isProfileModalOpen = ref(false);
const isIndikatorModalOpen = ref(false);

/* ---------------------------------------------------------------------- */
/* Spotlight Guided Tour for Dual Role (3-Step Onboarding with Backdrop)  */
/* ---------------------------------------------------------------------- */
const page = usePage();
const isTourActive = ref(false);
const currentTourStep = ref<1 | 2 | 3>(1);
const canCloseTour = ref(false);

const currentUserId = computed(() => (page.props as any).auth?.user?.id ?? 'default');
const tourStorageKey = computed(() => `dual_role_tour_v1_user_${currentUserId.value}`);

onMounted(() => {
    if (hasDualRoleOptions.value) {
        const hasCompletedBefore = localStorage.getItem(tourStorageKey.value);
        if (!hasCompletedBefore) {
            // First time: cannot close with X, must step through
            canCloseTour.value = false;
            isTourActive.value = true;
            currentTourStep.value = 1;
        } else {
            // Has seen before: can be closed anytime
            canCloseTour.value = true;
            isTourActive.value = false;
        }
    }
});

function startTour() {
    currentTourStep.value = 1;
    isTourActive.value = true;
}

function nextTourStep() {
    if (currentTourStep.value === 1) {
        currentTourStep.value = 2;
        activeRoleMode.value = 'penguji';
    } else if (currentTourStep.value === 2) {
        currentTourStep.value = 3;
        activeRoleMode.value = 'pembimbing';
    } else {
        finishTour();
    }
}

function prevTourStep() {
    if (currentTourStep.value === 3) {
        currentTourStep.value = 2;
        activeRoleMode.value = 'penguji';
    } else if (currentTourStep.value === 2) {
        currentTourStep.value = 1;
    }
}

function finishTour() {
    isTourActive.value = false;
    canCloseTour.value = true;
    localStorage.setItem(tourStorageKey.value, '1');
}

function closeTour() {
    if (!canCloseTour.value) return;
    isTourActive.value = false;
}

const selectedProfileStudent = ref<PesertaItem | null>(null);
const selectedIndikatorSub = ref<{ name: string; bobot: number; deskripsi?: string | null } | null>(null);

const isAutoSaving = ref(false);
const lastSavedTime = ref<string | null>(null);

const ratingOptions = [
    { value: 1, label: '1 - Kurang' },
    { value: 2, label: '2 - Cukup' },
    { value: 3, label: '3 - Baik' },
    { value: 4, label: '4 - Sangat Baik' },
];

const rubrikItems = [
    { level: 1, label: 'Kurang', color: 'rose', desc: 'Hasil kerja belum sesuai standar minimal dan membutuhkan banyak perbaikan.' },
    { level: 2, label: 'Cukup', color: 'amber', desc: 'Memenuhi kriteria standar dasar namun terdapat beberapa kekurangan teknis/konsep.' },
    { level: 3, label: 'Baik', color: 'blue', desc: 'Memenuhi seluruh kriteria standar dengan penyampaian dan dokumentasi yang baik.' },
    { level: 4, label: 'Sangat Baik', color: 'emerald', desc: 'Melebihi standar ekspektasi dengan hasil kerja, analisis, dan penguasaan sempurna.' },
];

/* ---------------------------------------------------------------------- */
/* Helpers & Score Calculation                                            */
/* ---------------------------------------------------------------------- */

function getSubItems(komp: KomponenItem): SubKomponenItem[] {
    return komp.sub_komponen ?? komp.subKomponenPenilaian ?? [];
}

function findExisting(mhsId: number, kompId: number, subKompId?: number | null) {
    return props.existing_penilaian.find(
        (p) =>
            p.mahasiswa_user_id === mhsId &&
            p.komponen_penilaian_id === kompId &&
            (subKompId ? p.sub_komponen_penilaian_id === subKompId : true),
    );
}

// Build the flat list of gradeable rows
const initialPenilaianEntries: any[] = [];
props.peserta_list.forEach((mhs) => {
    props.komponen_penilaian.forEach((komp) => {
        const subs = getSubItems(komp);
        const rows = subs.length > 0 ? subs.map((s) => ({ id: s.id })) : [{ id: null }];
        rows.forEach(({ id: subId }) => {
            const existing = findExisting(mhs.id, komp.id, subId);
            initialPenilaianEntries.push({
                mahasiswa_user_id: mhs.id,
                komponen_penilaian_id: komp.id,
                sub_komponen_penilaian_id: subId,
                nilai: existing?.nilai ?? 1,
                catatan: existing?.catatan ?? '',
            });
        });
    });
});

const form = useForm({
    penilaian: initialPenilaianEntries,
});

/* ---------------------------------------------------------------------- */
/* MBKM CPMK Form & Score Calculations (Independent Per-Course)           */
/* ---------------------------------------------------------------------- */

interface MbkmCpmkScoreEntry {
    mahasiswa_user_id: number;
    mbkm_matakuliah_konversi_id: number;
    mbkm_cpmk_id: number;
    nilai: number;
    catatan?: string;
    [key: string]: any;
}

const initialMbkmCpmkEntries: MbkmCpmkScoreEntry[] = [];
if (props.is_mbkm && props.mbkm_plot_courses) {
    props.peserta_list.forEach((mhs) => {
        props.mbkm_plot_courses!.forEach((course) => {
            course.cpmks.forEach((cpmk) => {
                const existing = props.mbkm_penilaian_cpmk?.find(
                    (p) => p.mahasiswa_user_id === mhs.id && p.mbkm_cpmk_id === cpmk.id,
                );
                initialMbkmCpmkEntries.push({
                    mahasiswa_user_id: mhs.id,
                    mbkm_matakuliah_konversi_id: course.mbkm_matakuliah_konversi_id,
                    mbkm_cpmk_id: cpmk.id,
                    nilai: existing ? Number(existing.nilai) : 0,
                    catatan: existing?.catatan || '',
                });
            });
        });
    });
}

const mbkmForm = useForm({
    cpmk_scores: initialMbkmCpmkEntries,
});

function getMbkmEntry(mhsId: number, courseId: number, cpmkId: number): MbkmCpmkScoreEntry {
    let entry = mbkmForm.cpmk_scores.find(
        (p) => p.mahasiswa_user_id === mhsId && p.mbkm_matakuliah_konversi_id === courseId && p.mbkm_cpmk_id === cpmkId,
    );
    if (!entry) {
        entry = {
            mahasiswa_user_id: mhsId,
            mbkm_matakuliah_konversi_id: courseId,
            mbkm_cpmk_id: cpmkId,
            nilai: 0,
            catatan: '',
        };
        mbkmForm.cpmk_scores.push(entry);
    }
    return entry;
}

const isSavingMbkm = ref<Record<string, boolean>>({});

function saveMbkmCourseScores(courseId: number, mhsId: number) {
    if (props.jadwal.is_effective_locked) return;
    const key = `${courseId}_${mhsId}`;
    isSavingMbkm.value[key] = true;

    const courseScores = mbkmForm.cpmk_scores.filter(
        (s) => s.mbkm_matakuliah_konversi_id === courseId && s.mahasiswa_user_id === mhsId,
    );

    router.post(`/dosen/ujian/${props.jadwal.id}/mbkm-cpmk`, {
        cpmk_scores: courseScores,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            isSavingMbkm.value[key] = false;
            toast.success('Nilai CPMK berhasil disimpan!');
        },
        onError: () => {
            isSavingMbkm.value[key] = false;
            toast.error('Gagal menyimpan nilai CPMK.');
        },
    });
}

function getCourseAverageScore(mhsId: number, courseId: number): number {
    const course = props.mbkm_plot_courses?.find((c) => c.mbkm_matakuliah_konversi_id === courseId);
    if (!course || !course.cpmks || course.cpmks.length === 0) return 0;

    let total = 0;
    let count = 0;
    const hasBobot = course.cpmks.some((c) => c.bobot > 0);

    if (hasBobot) {
        course.cpmks.forEach((c) => {
            const entry = getMbkmEntry(mhsId, courseId, c.id);
            const val = entry?.nilai ?? 0;
            total += val * (c.bobot / 100);
        });
        return Math.round(total * 100) / 100;
    }

    course.cpmks.forEach((c) => {
        const entry = getMbkmEntry(mhsId, courseId, c.id);
        total += entry?.nilai ?? 0;
        count++;
    });

    return count > 0 ? Math.round((total / count) * 100) / 100 : 0;
}

function getCourseGradeLetter(mhsId: number, courseId: number): string {
    const score = getCourseAverageScore(mhsId, courseId);
    if (score >= 85) return 'A';
    if (score >= 80) return 'AB';
    if (score >= 70) return 'B';
    if (score >= 65) return 'BC';
    if (score >= 60) return 'C';
    if (score >= 50) return 'D';
    return 'E';
}

function getCourseGradePoint(mhsId: number, courseId: number): number {
    const score = getCourseAverageScore(mhsId, courseId);
    if (score >= 85) return 4.0;
    if (score >= 80) return 3.5;
    if (score >= 70) return 3.0;
    if (score >= 65) return 2.5;
    if (score >= 60) return 2.0;
    if (score >= 50) return 1.0;
    return 0.0;
}

function getEntry(mhsId: number, kompId: number, subKompId: number | null) {
    return form.penilaian.find(
        (p) =>
            p.mahasiswa_user_id === mhsId &&
            p.komponen_penilaian_id === kompId &&
            p.sub_komponen_penilaian_id === subKompId,
    )!;
}

function getStudentNote(mhsId: number): string {
    const entry = form.penilaian.find((p) => p.mahasiswa_user_id === mhsId && p.catatan && p.catatan.trim() !== '');
    if (entry) return entry.catatan;
    const anyEntry = form.penilaian.find((p) => p.mahasiswa_user_id === mhsId);
    return anyEntry?.catatan ?? '';
}

function updateStudentNoteState(mhsId: number, noteValue: string) {
    form.penilaian.forEach((p) => {
        if (p.mahasiswa_user_id === mhsId) {
            p.catatan = noteValue;
        }
    });
}

function handleNoteChange(mhsId: number, noteValue: string) {
    updateStudentNoteState(mhsId, noteValue);
    autoSavePenilaian();
}

function komponenWeightedScore(mhsId: number, komp: KomponenItem): number {
    const subs = getSubItems(komp);
    if (subs.length > 0) {
        return subs.reduce((sum, sub) => {
            const nilai = getEntry(mhsId, komp.id, sub.id)?.nilai ?? 1;
            return sum + (sub.bobot * nilai);
        }, 0);
    }
    const nilai = getEntry(mhsId, komp.id, null)?.nilai ?? 1;
    return komp.bobot * nilai;
}

function isRoleComplete(mhsId: number, role: 'penguji' | 'pembimbing'): boolean {
    const targetKomponens = props.komponen_penilaian.filter((komp) => {
        const kat = (komp.kategori_penilai || 'penguji').toLowerCase();
        return role === 'pembimbing' ? kat === 'pembimbing' : kat !== 'pembimbing';
    });
    if (targetKomponens.length === 0) return true;

    return targetKomponens.every((komp) => {
        const subs = getSubItems(komp);
        if (subs.length > 0) {
            return subs.every((sub) =>
                props.existing_penilaian.some(
                    (p) =>
                        p.mahasiswa_user_id === mhsId &&
                        p.komponen_penilaian_id === komp.id &&
                        p.sub_komponen_penilaian_id === sub.id &&
                        p.nilai !== null &&
                        p.nilai !== undefined
                )
            );
        }
        return props.existing_penilaian.some(
            (p) =>
                p.mahasiswa_user_id === mhsId &&
                p.komponen_penilaian_id === komp.id &&
                (p.sub_komponen_penilaian_id === null || p.sub_komponen_penilaian_id === undefined) &&
                p.nilai !== null &&
                p.nilai !== undefined
        );
    });
}

function calculateStudentTotalScore(mhsId: number, roleMode?: 'penguji' | 'pembimbing'): number {
    const targetRole = roleMode ?? activeRoleMode.value;
    const targetKomponens = props.komponen_penilaian.filter((komp) => {
        const kat = (komp.kategori_penilai || 'penguji').toLowerCase();
        return targetRole === 'pembimbing' ? kat === 'pembimbing' : kat !== 'pembimbing';
    });

    const finalKomponens = targetKomponens.length > 0 ? targetKomponens : props.komponen_penilaian;
    const total = finalKomponens.reduce((sum, komp) => sum + komponenWeightedScore(mhsId, komp), 0);
    return Math.round(total * 100) / 100;
}

function calculateStudentScoreFinal(mhsId: number, roleMode?: 'penguji' | 'pembimbing'): number {
    const totalScore = calculateStudentTotalScore(mhsId, roleMode);
    let finalScore = totalScore / 4;

    const mhs = props.peserta_list.find((p) => p.id === mhsId);

    // Rule: khusus MK seminar publikasi jika status_publikasi !== 1 maka nilai akhir dibatasi <= 80
    // Pada skema gabungan 100%, pembatasan 80 diterapkan pada nilai gabungan akhir (Pembimbing + Penguji)
    if (!isCombinedScheme.value && isSeminarPublikasi.value && mhs && mhs.status_publikasi !== 1) {
        finalScore = Math.min(80, finalScore);
    }

    return Math.round(finalScore * 100) / 100;
}

function getKetuaFinalScore(mhsId: number): number | null {
    const ketuaStatus = props.penguji_status.find((p) => p.peran === 'ketua');
    if (!ketuaStatus || !ketuaStatus.has_submitted) return null;

    const ketuaId = ketuaStatus.dosen_id;
    const targetKomponens = props.komponen_penilaian.filter((komp) => {
        const kat = (komp.kategori_penilai || 'penguji').toLowerCase();
        return kat !== 'pembimbing';
    });

    const finalKomponens = targetKomponens.length > 0 ? targetKomponens : props.komponen_penilaian;

    const total = finalKomponens.reduce((sum, komp) => {
        const subs = getSubItems(komp);
        if (subs.length > 0) {
            return sum + subs.reduce((subSum, sub) => {
                const p = props.existing_penilaian.find(
                    (x) => x.dosen_id === ketuaId && x.mahasiswa_user_id === mhsId && x.komponen_penilaian_id === komp.id && x.sub_komponen_penilaian_id === sub.id
                );
                return subSum + (sub.bobot * (p?.nilai ?? 1));
            }, 0);
        }
        const p = props.existing_penilaian.find(
            (x) => x.dosen_id === ketuaId && x.mahasiswa_user_id === mhsId && x.komponen_penilaian_id === komp.id && x.sub_komponen_penilaian_id === null
        );
        return sum + (komp.bobot * (p?.nilai ?? 1));
    }, 0);

    let rawScore = total / 4;
    const mhs = props.peserta_list.find((p) => p.id === mhsId);

    if (!isCombinedScheme.value && isSeminarPublikasi.value && mhs && mhs.status_publikasi !== 1) {
        rawScore = Math.min(80, rawScore);
    }

    return Math.round(rawScore * 100) / 100;
}

function getScoreDifferenceWarning(mhsId: number): string | null {
    if (props.is_ketua) return null;
    const ketuaScore = getKetuaFinalScore(mhsId);
    if (ketuaScore === null) return null;

    const myScore = calculateStudentScoreFinal(mhsId);
    const peran = activeRoleMode.value === 'pembimbing' ? 'pembimbing' : (props.current_peran ?? 'anggota');

    if (peran === 'pembimbing') {
        const myMax = getRoleMaxBobot('pembimbing');
        const ketuaMax = getRoleMaxBobot('penguji');
        const normalizedMy = myMax > 0 ? (myScore / myMax) * 100 : myScore;
        const normalizedKetua = ketuaMax > 0 ? (ketuaScore / ketuaMax) * 100 : ketuaScore;
        const diff = Math.abs(normalizedMy - normalizedKetua);

        if (diff > 10) {
            if (isCombinedScheme.value) {
                return `Perhatian: Nilai setara skala 100 Anda (${normalizedMy.toFixed(1)}) selisih ${diff.toFixed(1)} poin dari Ketua Penguji (${normalizedKetua.toFixed(1)}). Batas toleransi selisih Pembimbing adalah 10 poin.`;
            }
            return `Perhatian: Nilai Anda (${myScore}) selisih ${diff.toFixed(1)} poin dari Ketua Penguji (${ketuaScore}). Batas toleransi selisih Pembimbing adalah 10 poin.`;
        }
        return null;
    }

    const diff = Math.abs(myScore - ketuaScore);
    if (diff > 5) {
        return `Perhatian: Nilai Anda (${myScore}) selisih ${diff.toFixed(1)} poin dari Ketua Penguji (${ketuaScore}). Batas toleransi selisih Anggota adalah 5 poin.`;
    }
    return null;
}

function getExaminerScore(dosenId: number, mhsId: number, peran: string = 'penguji'): number | null {
    const isPembimbingPeran = (peran === 'pembimbing');
    const targetKomponens = props.komponen_penilaian.filter((komp) => {
        const kat = (komp.kategori_penilai || 'penguji').toLowerCase();
        return isPembimbingPeran ? kat === 'pembimbing' : kat !== 'pembimbing';
    });

    const finalKomponens = targetKomponens.length > 0 ? targetKomponens : props.komponen_penilaian;

    const hasSubmitted = props.existing_penilaian.some(
        (p) => p.dosen_id === dosenId && p.mahasiswa_user_id === mhsId && finalKomponens.some((tk) => tk.id === p.komponen_penilaian_id)
    );
    if (!hasSubmitted) return null;

    const total = finalKomponens.reduce((sum, komp) => {
        const subs = getSubItems(komp);
        if (subs.length > 0) {
            return sum + subs.reduce((subSum, sub) => {
                const p = props.existing_penilaian.find(
                    (x) => x.dosen_id === dosenId && x.mahasiswa_user_id === mhsId && x.komponen_penilaian_id === komp.id && x.sub_komponen_penilaian_id === sub.id
                );
                return subSum + (sub.bobot * (p?.nilai ?? 0));
            }, 0);
        }
        const p = props.existing_penilaian.find(
            (x) => x.dosen_id === dosenId && x.mahasiswa_user_id === mhsId && x.komponen_penilaian_id === komp.id && x.sub_komponen_penilaian_id === null
        );
        return sum + (komp.bobot * (p?.nilai ?? 0));
    }, 0);

    let rawScore = total / 4;
    const mhs = props.peserta_list.find((p) => p.id === mhsId);

    if (!isCombinedScheme.value && isSeminarPublikasi.value && mhs && mhs.status_publikasi !== 1) {
        rawScore = Math.min(80, rawScore);
    }

    return Math.round(rawScore * 100) / 100;
}

function autoSavePenilaian() {
    if (props.jadwal.is_effective_locked) return;
    isAutoSaving.value = true;
    form.post(`/dosen/ujian/${props.jadwal.id}`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isAutoSaving.value = false;
            lastSavedTime.value = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        },
        onError: () => {
            isAutoSaving.value = false;
            toast.error('Gagal menyimpan otomatis.');
        },
    });
}

function openProfileModal(mhs: PesertaItem) {
    selectedProfileStudent.value = mhs;
    isProfileModalOpen.value = true;
}

function openIndikatorModal(sub: SubKomponenItem) {
    selectedIndikatorSub.value = { name: sub.sub_komponen, bobot: sub.bobot, deskripsi: sub.deskripsi };
    isIndikatorModalOpen.value = true;
}

function cetakBeritaAcara(mhsId: number) {
    window.open(`/dosen/ujian/${props.jadwal.id}/cetak-berita-acara?mahasiswa_id=${mhsId}`, '_blank');
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Penilaian Ujian', href: '/dosen/ujian' },
                    { title: 'Form Penilaian', href: '#' },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Form Penilaian Ujian" />

    <!-- Backdrop Overlay for Dual Role Spotlight Tour -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isTourActive"
                class="fixed inset-0 bg-slate-950/70 z-40 backdrop-blur-[2px] pointer-events-auto"
                @click.self="closeTour"
            />
        </Transition>
    </Teleport>

    <div class="flex flex-col gap-4 p-4 max-w-7xl mx-auto w-full">
        <!-- Header -->
        <div class="flex flex-col gap-1">
            <div class="flex items-center justify-between gap-4">
                <Link href="/dosen/ujian" class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted-foreground hover:text-foreground transition-colors">
                    <ArrowLeft class="w-3.5 h-3.5" />
                    <span>Kembali</span>
                </Link>

                <div class="flex items-center gap-2">
                    <span v-if="isAutoSaving" class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 dark:text-blue-400">
                        <RotateCw class="w-3 h-3 animate-spin" /> Menyimpan...
                    </span>
                    <span v-else-if="lastSavedTime" class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                        <CheckCircle2 class="w-3 h-3" /> Tersimpan ({{ lastSavedTime }})
                    </span>

                    <Badge
                        :variant="props.is_ketua ? 'default' : 'outline'"
                        class="text-[11px] font-bold uppercase"
                        :class="props.is_ketua ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-blue-100 text-blue-800 border-blue-200'"
                    >
                        {{ props.current_peran === 'pembimbing' ? 'Pembimbing' : (props.is_ketua ? 'Ketua Penguji' : 'Anggota Penguji') }}
                    </Badge>
                </div>
            </div>

            <h1 class="text-lg font-semibold tracking-tight text-foreground flex items-center gap-2 mt-1">
                <GraduationCap class="w-5 h-5 text-emerald-600" />
                Form Penilaian Ujian
            </h1>
        </div>

        <!-- Schedule info -->
        <div class="rounded-lg border bg-card p-4 shadow-xs space-y-2">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                <div class="space-y-0.5">
                    <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-200">
                        {{ props.jadwal.matakuliah_nama }}
                    </span>
                    <h2 class="text-sm font-bold text-foreground">{{ props.jadwal.nama_kelompok }}</h2>
                </div>
                <div class="text-[11px] text-muted-foreground">
                    Ruang <strong>{{ props.jadwal.ruang }}</strong> · <strong>{{ props.jadwal.tanggal_ujian }}</strong>
                    ({{ props.jadwal.jam_mulai }}–{{ props.jadwal.jam_selesai }} WIB)
                </div>
            </div>
            <div class="text-[11px] text-muted-foreground pt-1.5 border-t">
                Judul Proyek: <strong class="text-foreground font-semibold">{{ props.jadwal.judul_proyek }}</strong>
            </div>
        </div>

        <!-- Locked warning -->
        <div
            v-if="props.jadwal.is_effective_locked"
            class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 dark:bg-rose-950/40 dark:text-rose-200 text-xs flex items-center gap-2 font-semibold"
        >
            <Lock class="w-3.5 h-3.5 text-rose-600 shrink-0" />
            <span>Jadwal Ujian ini telah TERKUNCI. Nilai tidak dapat diubah lagi.</span>
        </div>

        <!-- Student tabs + status button -->
        <div class="rounded-lg border bg-card p-2.5 shadow-xs flex items-center justify-between gap-3">
            <div class="flex items-center gap-1.5 overflow-x-auto">
                <button
                    v-for="mhs in props.peserta_list"
                    :key="mhs.id"
                    type="button"
                    @click="activeStudentId = mhs.id"
                    class="px-3 py-1.5 rounded-md text-xs font-bold transition-all cursor-pointer whitespace-nowrap flex items-center gap-1.5"
                    :class="activeStudentId === mhs.id
                        ? 'bg-blue-600 text-white shadow-xs dark:bg-blue-700'
                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200'"
                >
                    <span>{{ mhs.name }}</span>
                    <span class="text-[10px] opacity-75 font-mono">({{ mhs.npp_nim }})</span>
                </button>
            </div>

            <Button variant="outline" size="sm" class="h-7 text-xs font-semibold gap-1.5 shrink-0 cursor-pointer" @click="isStatusModalOpen = true">
                <UserCheck class="w-3.5 h-3.5 text-blue-600" />
                <span class="hidden sm:inline">Status Penguji</span>
            </Button>
        </div>

        <!-- Form -->
        <form @submit.prevent class="space-y-4">
            <template v-for="mhs in props.peserta_list" :key="mhs.id">
                <div v-show="activeStudentId === mhs.id" class="space-y-3">
                    <!-- Student card -->
                    <div class="rounded-lg border bg-card p-4 shadow-xs space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-2.5">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full overflow-hidden shrink-0 border border-blue-200 dark:border-blue-800 flex items-center justify-center bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 font-bold text-sm shadow-2xs">
                                    <img
                                        v-if="mhs.profile_url"
                                        :src="mhs.profile_url"
                                        :alt="mhs.name"
                                        class="w-full h-full object-cover"
                                    />
                                    <span v-else>
                                        {{ mhs.name.charAt(0) }}
                                    </span>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-foreground leading-tight">{{ mhs.name }}</h3>
                                    <p class="text-[11px] text-muted-foreground font-mono">NIM: {{ mhs.npp_nim }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <Button type="button" variant="outline" size="sm" class="h-7 text-xs gap-1.5 cursor-pointer" @click="openProfileModal(mhs)">
                                    <User class="w-3.5 h-3.5 text-blue-600" />
                                    <span>Profil & Berkas</span>
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="h-7 text-xs gap-1.5 font-bold cursor-pointer text-emerald-700 border-emerald-300 hover:bg-emerald-50"
                                    @click="cetakBeritaAcara(mhs.id)"
                                >
                                    <Printer class="w-3.5 h-3.5" />
                                    <span>Berita Acara</span>
                                </Button>
                            </div>
                        </div>

                        <!-- KHUSUS UJIAN MBKM: PENILAIAN CPMK PER MATA KULIAH OLEH DOSEN PENGAMPU -->
                        <div v-if="props.is_mbkm && props.mbkm_plot_courses && props.mbkm_plot_courses.length > 0" class="space-y-4 mb-6">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 bg-emerald-50 dark:bg-emerald-950/30 rounded-xl border border-emerald-200 dark:border-emerald-800/50">
                                <div class="flex items-center gap-2">
                                    <GraduationCap class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                                    <div>
                                        <h3 class="font-black text-xs uppercase tracking-wide text-emerald-950 dark:text-emerald-200">
                                            Penilaian Konversi SKS & CPMK MBKM (Skala 1 - 100)
                                        </h3>
                                        <p class="text-[11px] text-emerald-800 dark:text-emerald-300">
                                            Setiap mata kuliah dinilai secara independen berdasarkan indikator CPMK oleh masing-masing Dosen Pengampu.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Cards per Mata Kuliah -->
                            <div
                                v-for="course in props.mbkm_plot_courses"
                                :key="course.mbkm_matakuliah_konversi_id"
                                class="rounded-xl border bg-card p-4 space-y-3 shadow-xs"
                                :class="course.can_edit ? 'ring-1 ring-emerald-500/50' : 'opacity-90'"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-2.5">
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-bold px-1.5 py-0.5 rounded bg-muted border">
                                                {{ course.kode_mk }}
                                            </span>
                                            <h4 class="font-extrabold text-sm text-foreground">{{ course.nama_mk }}</h4>
                                            <Badge variant="outline" class="text-[10px] font-bold bg-emerald-50 text-emerald-700 border-emerald-300">
                                                {{ course.sks }} SKS
                                            </Badge>
                                        </div>
                                        <div class="text-[11px] text-muted-foreground flex items-center gap-1.5">
                                            <span>Dosen Pengampu: <b>{{ course.dosen_name }}</b> ({{ course.dosen_npp }})</span>
                                        </div>
                                    </div>

                                    <!-- Permission Badge -->
                                    <div class="flex items-center gap-2">
                                        <Badge :variant="course.can_edit ? 'default' : 'secondary'" class="text-[10px] font-bold">
                                            {{ course.can_edit ? '✓ Anda Pengampu MK Ini' : 'Read-Only (Diampu Dosen Terkait)' }}
                                        </Badge>
                                    </div>
                                </div>

                                <!-- CPMK List Table -->
                                <div class="space-y-2">
                                    <div v-if="course.cpmks.length > 0" class="overflow-x-auto">
                                        <table class="w-full border-collapse text-xs">
                                            <thead>
                                                <tr class="bg-muted/40 text-left border-b font-semibold">
                                                    <th class="p-2 w-20">Kode</th>
                                                    <th class="p-2">Deskripsi Capaian (CPMK)</th>
                                                    <th class="p-2 text-center w-24">Bobot</th>
                                                    <th class="p-2 text-center w-36">Nilai (1 - 100)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="cpmk in course.cpmks" :key="cpmk.id" class="border-b hover:bg-muted/20">
                                                    <td class="p-2 font-mono font-bold text-emerald-700 dark:text-emerald-400">
                                                        {{ cpmk.kode_cpmk }}
                                                    </td>
                                                    <td class="p-2 text-foreground leading-snug">
                                                        {{ cpmk.deskripsi }}
                                                    </td>
                                                    <td class="p-2 text-center text-muted-foreground">
                                                        {{ cpmk.bobot > 0 ? cpmk.bobot + '%' : 'Rata-rata' }}
                                                    </td>
                                                    <td class="p-2 text-center">
                                                        <input
                                                            v-if="course.can_edit && !props.jadwal.is_effective_locked"
                                                            type="number"
                                                            min="0"
                                                            max="100"
                                                            step="0.1"
                                                            v-model.number="getMbkmEntry(mhs.id, course.mbkm_matakuliah_konversi_id, cpmk.id).nilai"
                                                            class="w-24 text-center font-bold text-xs rounded border border-input px-2 py-1 bg-background text-foreground focus:ring-2 focus:ring-emerald-500"
                                                            placeholder="0 - 100"
                                                        />
                                                        <span v-else class="font-bold text-sm">
                                                            {{ getMbkmEntry(mhs.id, course.mbkm_matakuliah_konversi_id, cpmk.id).nilai }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div v-else class="text-xs text-muted-foreground p-3 border rounded-lg bg-muted/20 text-center">
                                        Belum ada CPMK yang didefinisikan untuk mata kuliah ini di Master Data.
                                    </div>
                                </div>

                                <!-- Course Summary & Save Action Footer -->
                                <div class="pt-2 border-t flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-muted/20 p-2.5 rounded-lg">
                                    <div class="flex flex-wrap items-center gap-3 text-xs">
                                        <div>
                                            <span class="text-muted-foreground">Nilai Akhir MK: </span>
                                            <strong class="font-mono text-sm text-foreground font-black">
                                                {{ getCourseAverageScore(mhs.id, course.mbkm_matakuliah_konversi_id) }}
                                            </strong>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-muted-foreground">Nilai Huruf:</span>
                                            <Badge variant="outline" class="font-black text-xs px-2 py-0.5 bg-background font-mono">
                                                {{ getCourseGradeLetter(mhs.id, course.mbkm_matakuliah_konversi_id) }}
                                            </Badge>
                                        </div>
                                        <div>
                                            <span class="text-muted-foreground">Bobot Mutu: </span>
                                            <strong class="font-mono text-xs">{{ getCourseGradePoint(mhs.id, course.mbkm_matakuliah_konversi_id).toFixed(2) }}</strong>
                                        </div>
                                        <div>
                                            <Badge :variant="getCourseGradePoint(mhs.id, course.mbkm_matakuliah_konversi_id) >= 2.0 ? 'default' : 'destructive'" class="text-[10px] font-bold">
                                                {{ getCourseGradePoint(mhs.id, course.mbkm_matakuliah_konversi_id) >= 2.0 ? 'LULUS' : 'TIDAK LULUS' }}
                                            </Badge>
                                        </div>
                                    </div>

                                    <div v-if="course.can_edit && !props.jadwal.is_effective_locked" class="flex justify-end">
                                        <Button
                                            type="button"
                                            size="sm"
                                            :disabled="isSavingMbkm[`${course.mbkm_matakuliah_konversi_id}_${mhs.id}`]"
                                            @click="saveMbkmCourseScores(course.mbkm_matakuliah_konversi_id, mhs.id)"
                                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs h-7 gap-1.5 cursor-pointer"
                                        >
                                            <CheckCircle2 class="w-3.5 h-3.5" />
                                            <span>{{ isSavingMbkm[`${course.mbkm_matakuliah_konversi_id}_${mhs.id}`] ? 'Menyimpan...' : 'Simpan Nilai MK Ini' }}</span>
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Role Selector Tabs when user has multiple roles or is admin/koordinator -->
                        <div v-if="!props.is_mbkm && hasDualRoleOptions" class="space-y-3 mb-5" :class="isTourActive ? 'relative z-50' : ''">
                            <!-- Floating Speech Bubble Tour (White with Sidebar Light Mode Blue Border & Dynamic Pointer) -->
                            <div v-if="isTourActive" class="relative z-50 mb-3.5 animate-in fade-in slide-in-from-bottom-2 duration-300">
                                <div class="relative bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 p-4 sm:p-5 rounded-2xl shadow-2xl border-2 border-[hsl(217_81%_23%)]">
                                    <!-- Header of Chat Bubble -->
                                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200 dark:border-slate-800">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-50 text-[hsl(217,81%,23%)] border border-[hsl(217,81%,23%)]/30">
                                                Langkah {{ currentTourStep }} dari 3
                                            </span>
                                            <span class="text-xs font-bold text-foreground">
                                                {{ currentTourStep === 1
                                                    ? 'Perhatian: Anda Terdaftar dalam 2 Peran'
                                                    : (currentTourStep === 2
                                                        ? 'Langkah 1: Tab Penilaian Tim Penguji'
                                                        : 'Langkah 2: Tab Penilaian Dosen Pembimbing')
                                                }}
                                            </span>
                                        </div>

                                        <!-- Close 'X' Button: Only shown if canCloseTour is true -->
                                        <button
                                            v-if="canCloseTour"
                                            type="button"
                                            @click="closeTour"
                                            class="p-1 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                                            title="Tutup Panduan"
                                        >
                                            <X class="w-4 h-4" />
                                        </button>
                                        <span
                                            v-else
                                            class="text-[10px] font-bold text-amber-700 bg-amber-50 dark:bg-amber-950/50 px-2 py-0.5 rounded border border-amber-300"
                                        >
                                            Wajib Dibaca
                                        </span>
                                    </div>

                                    <!-- Content of Chat Bubble -->
                                    <div class="py-3 text-xs leading-relaxed text-slate-700 dark:text-slate-300">
                                        <div v-if="currentTourStep === 1" class="space-y-1.5">
                                            <p>
                                                Pada jadwal ujian ini, Anda terdaftar sebagai <b>Tim Penguji</b> sekaligus <b>Dosen Pembimbing</b>.
                                            </p>
                                            <p>
                                                Pengisian nilai sengaja dipisahkan menjadi <b>2 tab terpisah</b> di bawah agar masing-masing peran berbobot 100% (skala nilai 0 – 100) dan <b>tidak menumpuk melebihi 100</b>.
                                            </p>
                                            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-[hsl(217,81%,23%)] dark:text-blue-400 pt-1">
                                                <Sparkles class="w-3.5 h-3.5 shrink-0" />
                                                <span>Silakan perhatikan kedua tab di bawah ini (yang ditunjuk panah).</span>
                                            </div>
                                        </div>

                                        <div v-else-if="currentTourStep === 2" class="space-y-1.5">
                                            <p>
                                                Ini adalah <b>Tab Penilaian Tim Penguji</b> (Bobot 100%).
                                            </p>
                                            <p>
                                                Klik tab ini untuk menginput nilai rubrik presentasi, tanya jawab, dan laporan proyek. Nilai akhir penguji akan terkunci pada skala <b>0 – 100</b>.
                                            </p>
                                            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-blue-600 dark:text-blue-400 pt-1">
                                                <Check class="w-3.5 h-3.5 shrink-0" />
                                                <span>Tab Penguji saat ini aktif dipilih.</span>
                                            </div>
                                        </div>

                                        <div v-else-if="currentTourStep === 3" class="space-y-1.5">
                                            <p>
                                                Ini adalah <b>Tab Penilaian Dosen Pembimbing</b> (Bobot 100%).
                                            </p>
                                            <p>
                                                Setelah selesai menilai penguji, beralihlah ke tab ini untuk melengkapi nilai proses bimbingan dan keaktifan. Nilai kedua peran akan otomatis tercetak di Berita Acara masing-masing.
                                            </p>
                                            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-purple-600 dark:text-purple-400 pt-1">
                                                <Check class="w-3.5 h-3.5 shrink-0" />
                                                <span>Tab Pembimbing saat ini aktif dipilih.</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Footer / Navigation Buttons of Chat Bubble -->
                                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-slate-200 dark:border-slate-800">
                                        <div class="flex items-center gap-2">
                                            <button
                                                v-if="currentTourStep > 1"
                                                type="button"
                                                @click="prevTourStep"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-300 hover:bg-slate-100 text-slate-700 dark:text-slate-300 transition-colors cursor-pointer"
                                            >
                                                ← Kembali
                                            </button>
                                            <button
                                                v-if="canCloseTour"
                                                type="button"
                                                @click="closeTour"
                                                class="text-xs text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 underline ml-1 cursor-pointer"
                                            >
                                                Lewati Panduan
                                            </button>
                                        </div>

                                        <div class="flex items-center gap-2 ml-auto">
                                            <button
                                                v-if="currentTourStep < 3"
                                                type="button"
                                                @click="nextTourStep"
                                                class="px-4 py-1.5 rounded-lg text-xs font-bold text-white bg-[hsl(217_81%_23%)] hover:opacity-90 transition-opacity flex items-center gap-1.5 shadow-sm cursor-pointer"
                                            >
                                                <span>Lanjut</span>
                                                <ChevronRight class="w-3.5 h-3.5" />
                                            </button>
                                            <button
                                                v-else
                                                type="button"
                                                @click="nextTourStep"
                                                class="px-4 py-1.5 rounded-lg text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors flex items-center gap-1.5 shadow-sm cursor-pointer"
                                            >
                                                <Check class="w-3.5 h-3.5" />
                                                <span>Selesai & Mulai Menilai</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Pointer Arrow (White with border [hsl(217 81% 23%)]) pointing down to tab -->
                                    <div
                                        class="absolute -bottom-2.5 w-5 h-5 bg-white dark:bg-slate-900 border-r-2 border-b-2 border-[hsl(217_81%_23%)] rotate-45 transition-all duration-300 hidden sm:block"
                                        :class="{
                                            'left-1/2 -translate-x-1/2': currentTourStep === 1,
                                            'left-1/4 -translate-x-1/2': currentTourStep === 2,
                                            'left-3/4 -translate-x-1/2': currentTourStep === 3,
                                        }"
                                    />
                                    <div
                                        class="absolute -bottom-2.5 left-1/2 -translate-x-1/2 w-5 h-5 bg-white dark:bg-slate-900 border-r-2 border-b-2 border-[hsl(217_81%_23%)] rotate-45 transition-all duration-300 sm:hidden"
                                    />
                                </div>
                            </div>

                            <!-- Header Bar: Tabs Title & Reopen Tour Button -->
                            <div class="flex items-center justify-between gap-2 px-1">
                                <div class="flex items-center gap-1.5">
                                    <ShieldCheck class="w-4 h-4 text-primary shrink-0" />
                                    <span class="text-xs font-bold text-foreground">Tab Penilaian yang Sedang Diisi:</span>
                                </div>

                                <button
                                    v-if="!isTourActive"
                                    type="button"
                                    @click="startTour"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-800 transition-colors cursor-pointer"
                                >
                                    <Lightbulb class="w-3.5 h-3.5 text-amber-500" />
                                    <span>Panduan Dual Role (?)</span>
                                </button>
                            </div>

                            <!-- The 2 Tabs: Sebagai Tim Penguji & Sebagai Dosen Pembimbing (with Spotlight during tour) -->
                            <div
                                class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 transition-all duration-300"
                                :class="isTourActive && currentTourStep === 1 ? 'p-1.5 rounded-2xl ring-4 ring-[hsl(217_81%_23%)]/60 bg-white dark:bg-slate-900 shadow-2xl' : ''"
                            >
                                <button
                                    type="button"
                                    @click="activeRoleMode = 'penguji'"
                                    class="flex items-center justify-between p-3 rounded-xl border text-left transition-all cursor-pointer shadow-xs"
                                    :class="[
                                        isTourActive && currentTourStep === 2
                                            ? 'ring-4 ring-[hsl(217_81%_23%)] shadow-2xl scale-[1.02] bg-white dark:bg-slate-900 border-[hsl(217_81%_23%)] z-50 ring-offset-2 ring-offset-background'
                                            : (isTourActive && currentTourStep === 3 ? 'opacity-40 transition-opacity' : ''),
                                        activeRoleMode === 'penguji' && !(isTourActive && currentTourStep === 2)
                                            ? 'bg-blue-50/90 dark:bg-blue-950/50 border-blue-500 text-blue-900 dark:text-blue-100 ring-2 ring-blue-500/40'
                                            : 'bg-card hover:bg-muted/40 border-border text-muted-foreground'
                                    ]"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                            :class="activeRoleMode === 'penguji' ? 'bg-blue-600 text-white' : 'bg-muted text-muted-foreground'"
                                        >
                                            <Award class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <div class="text-xs font-bold flex items-center gap-1.5">
                                                <span>Sebagai Tim Penguji</span>
                                                <Badge v-if="activeRoleMode === 'penguji'" class="bg-blue-600 text-white text-[9px] font-bold">
                                                    Aktif
                                                </Badge>
                                            </div>
                                            <div class="text-[10px] text-muted-foreground">Komponen Penguji (Bobot 100%)</div>
                                        </div>
                                    </div>
                                    <div>
                                        <span
                                            v-if="isRoleComplete(activeStudentId, 'penguji')"
                                            class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-950/50 px-2 py-0.5 rounded border border-emerald-200"
                                        >
                                            <CheckCircle2 class="w-3 h-3" /> Lengkap
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 bg-amber-50 dark:bg-amber-950/50 px-2 py-0.5 rounded border border-amber-200"
                                        >
                                            <Clock class="w-3 h-3" /> Perlu Diisi
                                        </span>
                                    </div>
                                </button>

                                <button
                                    type="button"
                                    @click="activeRoleMode = 'pembimbing'"
                                    class="flex items-center justify-between p-3 rounded-xl border text-left transition-all cursor-pointer shadow-xs"
                                    :class="[
                                        isTourActive && currentTourStep === 3
                                            ? 'ring-4 ring-purple-600 shadow-2xl scale-[1.02] bg-white dark:bg-slate-900 border-purple-600 z-50 ring-offset-2 ring-offset-background'
                                            : (isTourActive && currentTourStep === 2 ? 'opacity-40 transition-opacity' : ''),
                                        activeRoleMode === 'pembimbing' && !(isTourActive && currentTourStep === 3)
                                            ? 'bg-purple-50/90 dark:bg-purple-950/50 border-purple-500 text-purple-900 dark:text-purple-100 ring-2 ring-purple-500/40'
                                            : 'bg-card hover:bg-muted/40 border-border text-muted-foreground'
                                    ]"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                            :class="activeRoleMode === 'pembimbing' ? 'bg-purple-600 text-white' : 'bg-muted text-muted-foreground'"
                                        >
                                            <UserCheck class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <div class="text-xs font-bold flex items-center gap-1.5">
                                                <span>Sebagai Dosen Pembimbing</span>
                                                <Badge v-if="activeRoleMode === 'pembimbing'" class="bg-purple-600 text-white text-[9px] font-bold">
                                                    Aktif
                                                </Badge>
                                            </div>
                                            <div class="text-[10px] text-muted-foreground">Komponen Pembimbing (Bobot 100%)</div>
                                        </div>
                                    </div>
                                    <div>
                                        <span
                                            v-if="isRoleComplete(activeStudentId, 'pembimbing')"
                                            class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-950/50 px-2 py-0.5 rounded border border-emerald-200"
                                        >
                                            <CheckCircle2 class="w-3 h-3" /> Lengkap
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 text-[10px] font-bold text-purple-700 bg-purple-50 dark:bg-purple-950/50 px-2 py-0.5 rounded border border-purple-200"
                                        >
                                            <Clock class="w-3 h-3" /> Perlu Diisi
                                        </span>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Single Role Active Indicator when not dual role and is pembimbing -->
                        <div v-else-if="!props.is_mbkm && activeRoleMode === 'pembimbing'" class="mb-4 flex items-center gap-2 p-2.5 rounded-lg bg-purple-50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800 text-purple-900 dark:text-purple-200 text-xs">
                            <UserCheck class="w-4 h-4 text-purple-600 shrink-0" />
                            <span>Anda mengisi form penilaian dalam kapasitas sebagai <b>Dosen Pembimbing</b>.</span>
                        </div>

                        <!-- Komponen list -->
                        <div v-if="!props.is_mbkm || (props.komponen_penilaian && props.komponen_penilaian.length > 0)" class="space-y-3">
                            <div v-if="displayedKomponenList.length === 0" class="text-xs text-muted-foreground p-6 border rounded-lg bg-muted/20 text-center space-y-1">
                                <div class="font-bold text-foreground">Tidak Ada Komponen Penilaian {{ activeRoleMode === 'pembimbing' ? 'Pembimbing' : 'Penguji' }}</div>
                                <p>Mata kuliah ini belum memiliki komponen penilaian khusus kategori tersebut.</p>
                            </div>

                            <div
                                v-for="(komp, kompIdx) in displayedKomponenList"
                                :key="komp.id"
                                class="rounded-md border bg-slate-50/50 dark:bg-slate-900/40 p-3 space-y-2"
                            >
                                <div class="flex items-center justify-between border-b pb-1.5">
                                    <div class="flex items-center gap-2">
                                        <h4 class="font-bold text-[11px] text-foreground uppercase tracking-wide">
                                            {{ String.fromCharCode(65 + kompIdx) }}. {{ komp.komponen }}
                                        </h4>
                                        <span v-if="komp.matakuliah" class="text-[10px] font-semibold text-emerald-800 bg-emerald-100 border border-emerald-300 px-1.5 py-0.5 rounded">
                                            {{ komp.matakuliah.nama }}
                                        </span>
                                        <Badge variant="outline" class="text-[9px] capitalize" :class="komp.kategori_penilai === 'pembimbing' ? 'bg-purple-50 text-purple-700 border-purple-200' : 'bg-blue-50 text-blue-700 border-blue-200'">
                                            {{ komp.kategori_penilai || 'penguji' }}
                                        </Badge>
                                    </div>
                                    <span class="text-[10px] font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950 px-1.5 py-0.5 rounded border border-blue-200 dark:border-blue-800">
                                        {{ komp.bobot }}%
                                    </span>
                                </div>

                                <!-- Unified rows: sub-komponen if present, otherwise the komponen itself -->
                                <div
                                    v-for="row in (getSubItems(komp).length > 0 ? getSubItems(komp) : [{ id: null, sub_komponen: komp.komponen, bobot: komp.bobot, deskripsi: null }])"
                                    :key="row.id ?? 'self'"
                                    class="flex flex-col gap-2 bg-card p-2.5 rounded-md border"
                                >
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                                        <div class="md:col-span-6 flex items-center gap-1.5 text-xs">
                                            <span class="font-semibold text-foreground leading-relaxed">{{ row.sub_komponen }}</span>
                                            <button
                                                v-if="row.id"
                                                type="button"
                                                @click="openIndikatorModal(row as SubKomponenItem)"
                                                class="text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 cursor-pointer transition-colors"
                                                title="Lihat Indikator Rubrik"
                                            >
                                                <HelpCircle class="w-3.5 h-3.5" />
                                            </button>
                                        </div>

                                        <div class="md:col-span-2 text-center text-[11px]">
                                            <span class="text-muted-foreground">Bobot </span><strong class="text-foreground">{{ row.bobot }}%</strong>
                                        </div>

                                        <div class="md:col-span-2">
                                            <select
                                                v-model="getEntry(mhs.id, komp.id, row.id).nilai"
                                                @change="autoSavePenilaian"
                                                :disabled="props.jadwal.is_effective_locked"
                                                class="w-full rounded-md border border-input px-2 py-1.5 text-xs font-bold bg-background text-foreground focus:ring-2 focus:ring-primary cursor-pointer"
                                            >
                                                <option v-for="opt in ratingOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                            </select>
                                        </div>

                                        <div class="md:col-span-2 text-center font-bold text-xs text-blue-600 dark:text-blue-400">
                                            {{ (row.bobot * (getEntry(mhs.id, komp.id, row.id)?.nilai ?? 1)).toFixed(1) }}
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- Single Note Input for Student -->
                    <div class="rounded-lg border bg-card p-4 shadow-xs space-y-2">
                        <label class="block text-xs font-bold text-foreground">Catatan / Masukan Penguji untuk {{ mhs.name }}</label>
                        <textarea
                            :value="getStudentNote(mhs.id)"
                            @input="(e) => updateStudentNoteState(mhs.id, (e.target as HTMLTextAreaElement).value)"
                            @change="(e) => handleNoteChange(mhs.id, (e.target as HTMLTextAreaElement).value)"
                            :disabled="props.jadwal.is_effective_locked"
                            rows="3"
                            placeholder="Masukkan catatan/revisi/masukan penguji untuk mahasiswa ini (opsional)..."
                            class="w-full rounded-md border border-input p-2.5 text-xs bg-background text-foreground focus:ring-2 focus:ring-primary resize-none"
                        ></textarea>
                    </div>

                    <!-- Score summary -->
                    <div class="rounded-lg border bg-card p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="text-[11px] font-bold text-muted-foreground uppercase tracking-wider block">Ringkasan Nilai Ujian</span>
                            <div class="text-sm font-semibold text-foreground flex flex-wrap items-center gap-2 mt-0.5">
                                <span>{{ mhs.name }}</span>
                                <span v-if="isCombinedScheme" class="text-[10px] font-bold px-2 py-0.5 rounded bg-purple-100 text-purple-800 border border-purple-300 dark:bg-purple-900/40 dark:text-purple-200 dark:border-purple-700">
                                    Skema Gabungan 100% (Kontribusi {{ activeRoleMaxBobot }}%)
                                </span>
                                <span v-if="isSeminarPublikasi && mhs.status_publikasi !== null && mhs.status_publikasi !== 1" class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300">
                                    Belum Publikasi (Max 80)
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <div class="text-[10px] font-bold text-muted-foreground uppercase">Total Score (Maks {{ activeRoleMaxBobot * 4 }})</div>
                                <div class="bg-slate-100 dark:bg-slate-800 text-foreground px-3 py-1 rounded-md font-bold text-sm border shadow-xs text-center min-w-[70px]">
                                    {{ calculateStudentTotalScore(mhs.id) }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[10px] font-bold text-muted-foreground uppercase">
                                    Nilai {{ activeRoleMode === 'pembimbing' ? 'Pembimbing' : 'Penguji' }} (0-{{ activeRoleMaxBobot }})
                                </div>
                                <div
                                    class="px-3.5 py-1 rounded-md font-bold text-sm shadow-xs text-center min-w-[70px] text-white transition-colors"
                                    :class="activeRoleMode === 'pembimbing' ? 'bg-purple-600' : 'bg-blue-600'"
                                >
                                    {{ calculateStudentScoreFinal(mhs.id) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Bottom actions -->
            <div class="rounded-lg border bg-card p-3 shadow-xs flex items-center justify-between gap-3">
                <Link href="/dosen/ujian" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold rounded-md bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-foreground transition-colors">
                    <ArrowLeft class="w-3.5 h-3.5" />
                    <span>Kembali</span>
                </Link>

                <div class="flex items-center gap-2 text-xs font-semibold">
                    <span v-if="isAutoSaving" class="inline-flex items-center gap-1.5 text-blue-600 animate-pulse">
                        <RotateCw class="w-3.5 h-3.5 animate-spin" /> Menyimpan otomatis...
                    </span>
                    <span v-else-if="lastSavedTime" class="inline-flex items-center gap-1.5 text-emerald-600">
                        <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600" /> Tersimpan otomatis ({{ lastSavedTime }})
                    </span>
                    <span v-else class="text-slate-400">
                        Pilihan nilai tersimpan otomatis secara realtime.
                    </span>
                </div>
            </div>
        </form>

        <!-- Modal: Status Dosen Penguji -->
        <Dialog v-model:open="isStatusModalOpen">
            <DialogContent class="sm:max-w-[640px]">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-sm font-bold">
                        <Users class="w-4 h-4 text-blue-600" />
                        Status Dosen Penguji
                    </DialogTitle>
                    <DialogDescription class="text-xs">Progres pengisian nilai oleh tim dosen penguji.</DialogDescription>
                </DialogHeader>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border rounded-md">
                        <thead class="bg-muted text-muted-foreground font-bold uppercase border-b">
                            <tr>
                                <th class="p-2 text-center w-10">No</th>
                                <th class="p-2">Nama Dosen</th>
                                <th class="p-2 text-center">Peran</th>
                                <th class="p-2 text-center">Nilai Akhir</th>
                                <th class="p-2 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(ps, idx) in props.penguji_status" :key="`${ps.dosen_id}_${ps.peran}`" class="bg-card">
                                <td class="p-2 text-center font-mono font-bold">{{ idx + 1 }}</td>
                                <td class="p-2 font-semibold text-foreground">{{ ps.name }}</td>
                                <td class="p-2 text-center">
                                    <span
                                        class="px-1.5 py-0.5 rounded text-[10px] font-bold border uppercase"
                                        :class="ps.peran === 'ketua' ? 'bg-amber-100 text-amber-900 border-amber-300' : (ps.peran === 'pembimbing' ? 'bg-purple-100 text-purple-800 border-purple-200' : 'bg-slate-100 text-slate-700 border-slate-200')"
                                    >
                                        {{ ps.peran === 'ketua' ? 'Ketua' : (ps.peran === 'pembimbing' ? 'Pembimbing' : 'Anggota') }}
                                    </span>
                                </td>
                                <td class="p-2 text-center font-bold">
                                    <span v-if="getExaminerScore(ps.dosen_id, activeStudentId, ps.peran) !== null">
                                        {{ getExaminerScore(ps.dosen_id, activeStudentId, ps.peran) }}
                                    </span>
                                    <span v-else class="text-muted-foreground font-normal italic">-</span>
                                </td>
                                <td class="p-2 text-center">
                                    <span
                                        v-if="ps.has_submitted"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300"
                                    >
                                        <CheckCircle2 class="w-3 h-3" /> Sudah
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300"
                                    >
                                        <Clock class="w-3 h-3" /> Belum
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>


                <DialogFooter>
                    <Button variant="outline" @click="isStatusModalOpen = false">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Modal: Profil Mahasiswa -->
        <Dialog v-model:open="isProfileModalOpen">
            <DialogContent class="sm:max-w-[440px]">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-sm font-bold">
                        <User class="w-4 h-4 text-blue-600" />
                        Profil & Berkas Mahasiswa
                    </DialogTitle>
                </DialogHeader>

                <div v-if="selectedProfileStudent" class="space-y-3 text-xs">
                    <div class="text-center space-y-1">
                        <div class="w-16 h-16 rounded-full overflow-hidden mx-auto border-2 border-blue-400 flex items-center justify-center bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 font-bold text-lg shadow-xs">
                            <img
                                v-if="selectedProfileStudent.profile_url"
                                :src="selectedProfileStudent.profile_url"
                                :alt="selectedProfileStudent.name"
                                class="w-full h-full object-cover"
                            />
                            <span v-else>
                                {{ selectedProfileStudent.name.charAt(0) }}
                            </span>
                        </div>
                        <h4 class="font-bold text-sm text-foreground">{{ selectedProfileStudent.name }}</h4>
                        <p class="text-muted-foreground font-mono">NIM: {{ selectedProfileStudent.npp_nim }}</p>
                    </div>

                    <div class="p-3 bg-muted/40 rounded-md border space-y-1.5">
                        <div class="flex justify-between border-b pb-1">
                            <span class="text-muted-foreground font-medium">Kelompok:</span>
                            <span class="font-bold text-foreground">{{ props.jadwal.nama_kelompok }}</span>
                        </div>
                        <div class="flex justify-between border-b pb-1">
                            <span class="text-muted-foreground font-medium">Mata Kuliah:</span>
                            <span class="font-bold text-foreground">{{ props.jadwal.matakuliah_nama }}</span>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <span class="text-muted-foreground font-medium">Judul Proyek:</span>
                            <span class="font-semibold text-foreground">{{ props.jadwal.judul_proyek }}</span>
                        </div>
                    </div>

                    <!-- Dokumen / Link Berkas -->
                    <div v-if="selectedProfileStudent.link_berkas" class="p-3 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-lg text-xs space-y-1">
                        <div class="font-bold text-blue-900 dark:text-blue-200">Tautan Berkas / Google Drive:</div>
                        <a
                            :href="selectedProfileStudent.link_berkas"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 font-bold text-blue-600 hover:underline text-xs"
                        >
                            <ExternalLink class="w-3.5 h-3.5" />
                            <span>Buka Link Dokumen Mahasiswa</span>
                        </a>
                    </div>
                    <div v-else class="p-2.5 bg-slate-50 dark:bg-slate-900 border rounded text-xs text-muted-foreground text-center italic">
                        Belum ada tautan berkas / Google Drive yang diunggah.
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="isProfileModalOpen = false">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Modal: Indikator Penilaian -->
        <Dialog v-model:open="isIndikatorModalOpen">
            <DialogContent class="sm:max-w-[420px]">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-sm font-bold">
                        <HelpCircle class="w-4 h-4 text-blue-600" />
                        Indikator & Rubrik Penilaian
                    </DialogTitle>
                </DialogHeader>

                <div v-if="selectedIndikatorSub" class="space-y-2.5 text-xs">
                    <div class="p-2.5 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 rounded-md">
                        <div class="font-bold text-blue-900 dark:text-blue-300 text-sm">{{ selectedIndikatorSub.name }}</div>
                        <div class="text-blue-700 dark:text-blue-400 font-medium">Bobot Sub: {{ selectedIndikatorSub.bobot }}%</div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="font-bold text-foreground uppercase tracking-wider text-[10px]">Rubrik Skala 1–4</div>
                        <div
                            v-for="r in rubrikItems"
                            :key="r.level"
                            class="p-2 rounded border bg-card flex items-start gap-2"
                        >
                            <span
                                class="font-bold px-1.5 py-0.5 rounded shrink-0"
                                :class="{
                                    'text-rose-600 bg-rose-50 dark:bg-rose-950': r.color === 'rose',
                                    'text-amber-600 bg-amber-50 dark:bg-amber-950': r.color === 'amber',
                                    'text-blue-600 bg-blue-50 dark:bg-blue-950': r.color === 'blue',
                                    'text-emerald-600 bg-emerald-50 dark:bg-emerald-950': r.color === 'emerald',
                                }"
                            >
                                {{ r.level }}
                            </span>
                            <div><strong class="text-foreground">{{ r.label }}:</strong> {{ r.desc }}</div>
                        </div>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="isIndikatorModalOpen = false">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

    </div>
</template>