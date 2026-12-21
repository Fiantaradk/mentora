<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';

import {
    Briefcase,
    Building2,
    Calendar,
    Check,
    CheckCircle2,
    Clock,
    ExternalLink,
    FileCheck,
    GraduationCap,
    MessageSquare,
    PhoneCall,
    Search,
    ShieldCheck,
    Sparkles,
    User,
    UserCheck,
    XCircle,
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

interface AcademicInfo {
    semester: number | string;
    ipk: string;
    sks: number | string;
    lulus_statistika: boolean;
    ambil_metopel: boolean;
}

interface ParsedCourseItem {
    no?: number | null;
    nama: string;
    semester: number;
    sks: number;
    nilai: string;
    lulus: boolean;
}

interface ParsedCourseStatus {
    found: boolean;
    courses?: ParsedCourseItem[];
    nilai: string | null;
    lulus: boolean | null;
    all_lulus?: boolean;
    summary?: string;
    snippet?: string | null;
}

interface TranskripStudentInfo {
    nama: string | null;
    nim: string | null;
}

interface TranskripData {
    parsed_success: boolean;
    ipk: number | null;
    ipk_status: boolean | null;
    sks: number | null;
    statistika?: ParsedCourseStatus;
    metopel?: ParsedCourseStatus;
    semester?: number | null;
    student_info?: TranskripStudentInfo;
    note?: string;
    parsed_at?: string;
}

interface ApprovalLog {
    status: string;
    catatan: string | null;
    updated_at: string;
}

interface KpApplication {
    id: number;
    mahasiswa_id: number;
    mahasiswa_name: string;
    npp_nim: string;
    academic_info: AcademicInfo;
    matakuliah_kode: string;
    matakuliah_nama: string;
    periode_label: string;
    dosen_wali_id: number | null;
    dosen_wali_name: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    rencana_topik: string;
    rencana_tgl_mulai: string;
    rencana_tgl_selesai: string;
    contact_person: string;
    pembimbing_id: number | null;
    pembimbing_name: string;
    is_dosen_wali: boolean;
    is_dosen_pembimbing: boolean;
    status_diterima_perusahaan?: string | null;
    tanggal_lapor?: string | null;
    tanggal_mulai_aktual?: string | null;
    tanggal_selesai_aktual?: string | null;
    bukti_balasan_perusahaan?: string | null;
    status: string;
    status_label: string;
    jenis_kp?: 'PRA_KP' | 'KP';
    jenis_kp_label?: string;
    has_transkrip?: boolean;
    transkrip_data?: TranskripData | null;
    created_at: string;
    dosen_wali_approval: ApprovalLog | null;
    koordinator_approval: ApprovalLog | null;
    pembimbing_approval: ApprovalLog | null;
}

interface MbkmApplication {
    id: number;
    mahasiswa_id: number;
    nim: string;
    nama: string;
    prodi: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    link_berkas_gdrive: string | null;
    status: string;
    status_label: string;
    catatan_dosen_wali: string | null;
    catatan_koordinator: string | null;
    periode_label: string;
    created_at: string;
}

interface KpStats {
    total: number;
    pending_wali: number;
    pending_pembimbing: number;
    verified: number;
}

interface MbkmStats {
    total: number;
    pending: number;
    approved: number;
    rejected: number;
}

const props = defineProps<{
    kp?: {
        applications?: KpApplication[];
        stats?: KpStats;
    };
    mbkm?: {
        applications?: MbkmApplication[];
        stats?: MbkmStats;
    };
}>();

// Active main tab ('kp' or 'mbkm')
const activeMainTab = ref<'kp' | 'mbkm'>('kp');

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    if (tabParam === 'mbkm' || tabParam === 'kp') {
        activeMainTab.value = tabParam;
    }
});

// ==================== KP PERWALIAN LOGIC ====================
const kpApplicationsList = computed<KpApplication[]>(() => props.kp?.applications || []);
const kpStats = computed<KpStats>(() => props.kp?.stats || { total: 0, pending_wali: 0, pending_pembimbing: 0, verified: 0 });

const kpSubTab = ref<'pending_wali' | 'pending_pembimbing' | 'verified' | 'all'>('pending_wali');
const kpSearchQuery = ref('');
const selectedKpApp = ref<KpApplication | null>(null);
const isKpModalOpen = ref(false);

const verifyKpForm = useForm({
    status: 'DISETUJUI' as 'DISETUJUI' | 'DITOLAK',
    catatan: '',
    is_pembimbing: false,
});

const filteredKpApplications = computed(() => {
    let list = kpApplicationsList.value;

    if (kpSubTab.value === 'pending_wali') {
        list = list.filter((a) => a.is_dosen_wali && a.status === 'MENUNGGU_DOSEN_WALI');
    } else if (kpSubTab.value === 'pending_pembimbing') {
        list = list.filter((a) => a.is_dosen_pembimbing && a.status === 'MENUNGGU_DOSEN_PEMBIMBING');
    } else if (kpSubTab.value === 'verified') {
        list = list.filter((a) => {
            if (a.is_dosen_wali && a.status !== 'MENUNGGU_DOSEN_WALI') return true;
            if (a.is_dosen_pembimbing && a.status !== 'MENUNGGU_DOSEN_PEMBIMBING') return true;
            return false;
        });
    }

    if (kpSearchQuery.value.trim()) {
        const q = kpSearchQuery.value.toLowerCase();
        list = list.filter(
            (a) =>
                a.mahasiswa_name.toLowerCase().includes(q) ||
                a.npp_nim.toLowerCase().includes(q) ||
                a.nama_perusahaan.toLowerCase().includes(q) ||
                a.rencana_topik.toLowerCase().includes(q)
        );
    }

    return list;
});

function openKpVerifyModal(app: KpApplication, isPembimbing: boolean = false) {
    selectedKpApp.value = app;
    verifyKpForm.is_pembimbing = isPembimbing;
    verifyKpForm.status = 'DISETUJUI';
    verifyKpForm.catatan = isPembimbing
        ? app.pembimbing_approval?.catatan || ''
        : app.dosen_wali_approval?.catatan || '';
    isKpModalOpen.value = true;
}

function submitKpVerify() {
    if (!selectedKpApp.value) return;

    verifyKpForm.post(`/dosen/verifikasi-kp/${selectedKpApp.value.id}`, {
        onSuccess: () => {
            toast.success(
                verifyKpForm.is_pembimbing
                    ? 'Persetujuan Pembimbing KP berhasil disimpan!'
                    : 'Verifikasi pengajuan KP anak wali berhasil disimpan!'
            );
            isKpModalOpen.value = false;
        },
        onError: () => {
            toast.error('Gagal menyimpan verifikasi KP.');
        },
    });
}

function submitQuickApproveKp(app: KpApplication, isPembimbing: boolean = false) {
    router.post(
        `/dosen/verifikasi-kp/${app.id}`,
        {
            status: 'DISETUJUI',
            catatan: 'Disetujui langsung oleh Dosen ' + (isPembimbing ? 'Pembimbing' : 'Wali'),
        },
        {
            onSuccess: () => {
                toast.success(`Pengajuan ${app.mahasiswa_name} berhasil disetujui!`);
            },
            onError: () => {
                toast.error('Gagal menyetujui pengajuan.');
            },
        }
    );
}

// ==================== MBKM PERWALIAN LOGIC ====================
const mbkmApplicationsList = computed<MbkmApplication[]>(() => props.mbkm?.applications || []);
const mbkmStats = computed<MbkmStats>(() => props.mbkm?.stats || { total: 0, pending: 0, approved: 0, rejected: 0 });

const mbkmSubTab = ref<'pending' | 'approved' | 'rejected' | 'all'>('pending');
const mbkmSearchQuery = ref('');
const selectedMbkmApp = ref<MbkmApplication | null>(null);
const isMbkmModalOpen = ref(false);

const verifyMbkmForm = useForm({
    status: 'DISETUJUI',
    catatan: '',
});

const filteredMbkmApplications = computed(() => {
    let list = mbkmApplicationsList.value;

    if (mbkmSubTab.value === 'pending') {
        list = list.filter((a) => a.status === 'MENUNGGU_DOSEN_WALI');
    } else if (mbkmSubTab.value === 'approved') {
        list = list.filter((a) => ['DISETUJUI_DOSEN_WALI', 'MENUNGGU_KOORDINATOR', 'DISETUJUI'].includes(a.status));
    } else if (mbkmSubTab.value === 'rejected') {
        list = list.filter((a) => a.status === 'DITOLAK');
    }

    if (mbkmSearchQuery.value.trim()) {
        const q = mbkmSearchQuery.value.toLowerCase();
        list = list.filter(
            (a) =>
                a.nama.toLowerCase().includes(q) ||
                a.nim.toLowerCase().includes(q) ||
                a.nama_perusahaan.toLowerCase().includes(q) ||
                a.prodi.toLowerCase().includes(q)
        );
    }

    return list;
});

function openMbkmVerifyModal(app: MbkmApplication) {
    selectedMbkmApp.value = app;
    verifyMbkmForm.status = app.status === 'DITOLAK' ? 'DITOLAK' : 'DISETUJUI';
    verifyMbkmForm.catatan = app.catatan_dosen_wali || '';
    isMbkmModalOpen.value = true;
}

function submitMbkmVerify() {
    if (!selectedMbkmApp.value) return;

    verifyMbkmForm.post(`/dosen/verifikasi-mbkm/${selectedMbkmApp.value.id}`, {
        onSuccess: () => {
            toast.success('Verifikasi usulan MBKM berhasil disimpan!');
            isMbkmModalOpen.value = false;
        },
        onError: () => {
            toast.error('Gagal memverifikasi MBKM.');
        },
    });
}

function submitQuickApproveMbkm(app: MbkmApplication) {
    router.post(
        `/dosen/verifikasi-mbkm/${app.id}`,
        {
            status: 'DISETUJUI',
            catatan: 'Disetujui langsung oleh Dosen Wali',
        },
        {
            onSuccess: () => {
                toast.success(`Pengajuan MBKM ${app.nama} disetujui!`);
            },
            onError: () => {
                toast.error('Gagal menyetujui pengajuan MBKM.');
            },
        }
    );
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Persetujuan Perwalian', href: '/dosen/verifikasi-perwalian' },
                ],
            },
            () => page
        ),
});
</script>

<template>
    <Head title="Persetujuan Perwalian (KP & MBKM) - Dosen" />

    <div class="flex flex-col gap-5 p-4 md:p-6 mx-auto w-full relative pb-24">
        <!-- Header Section -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b pb-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground flex items-center gap-2">
                    <UserCheck class="w-6 h-6 text-primary" />
                    Persetujuan Perwalian Mahasiswa
                </h1>
                <p class="text-xs text-muted-foreground mt-1">
                    Validasi dan berikan persetujuan Dosen Wali untuk usulan Kerja Praktik (KP) serta Program Magang MBKM mahasiswa bimbingan Anda.
                </p>
            </div>

            <!-- Tab Switcher Header Buttons -->
            <div class="flex items-center gap-1.5 p-1 bg-muted/60 rounded-xl border border-border/80">
                <button
                    type="button"
                    @click="activeMainTab = 'kp'"
                    :class="[
                        'inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer',
                        activeMainTab === 'kp'
                            ? 'bg-background text-primary shadow-xs border border-border/60'
                            : 'text-muted-foreground hover:text-foreground hover:bg-background/40',
                    ]"
                >
                    <Briefcase class="w-4 h-4" />
                    <span>Perwalian KP</span>
                    <span
                        v-if="(kpStats.pending_wali + kpStats.pending_pembimbing) > 0"
                        class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500 text-white animate-pulse"
                    >
                        {{ kpStats.pending_wali + kpStats.pending_pembimbing }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="activeMainTab = 'mbkm'"
                    :class="[
                        'inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer',
                        activeMainTab === 'mbkm'
                            ? 'bg-background text-primary shadow-xs border border-border/60'
                            : 'text-muted-foreground hover:text-foreground hover:bg-background/40',
                    ]"
                >
                    <GraduationCap class="w-4 h-4" />
                    <span>Perwalian MBKM</span>
                    <span
                        v-if="mbkmStats.pending > 0"
                        class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500 text-white animate-pulse"
                    >
                        {{ mbkmStats.pending }}
                    </span>
                </button>
            </div>
        </div>

        <!-- ==================== TAB 1: PERWALIAN KP ==================== -->
        <div v-show="activeMainTab === 'kp'" class="flex flex-col gap-4">
            <!-- Filter & Search Toolbar KP -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-b border-border pb-2">
                <div class="flex flex-wrap items-center gap-1 w-full sm:w-auto text-xs overflow-x-auto">
                    <button
                        type="button"
                        @click="kpSubTab = 'pending_wali'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpSubTab === 'pending_wali'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Menunggu Wali <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.pending_wali }})</span>
                    </button>
                    <button
                        type="button"
                        @click="kpSubTab = 'pending_pembimbing'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpSubTab === 'pending_pembimbing'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Menunggu Pembimbing <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.pending_pembimbing }})</span>
                    </button>
                    <button
                        type="button"
                        @click="kpSubTab = 'verified'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpSubTab === 'verified'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Sudah Diverifikasi <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.verified }})</span>
                    </button>
                    <button
                        type="button"
                        @click="kpSubTab = 'all'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpSubTab === 'all'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Semua <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.total }})</span>
                    </button>
                </div>

                <div class="relative w-full sm:w-64">
                    <Search class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                    <Input
                        v-model="kpSearchQuery"
                        placeholder="Cari mahasiswa, NIM, topik..."
                        class="pl-8 text-xs h-8"
                    />
                </div>
            </div>

            <!-- List Cards KP -->
            <div v-if="filteredKpApplications.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                    v-for="app in filteredKpApplications"
                    :key="app.id"
                    class="rounded-xl border bg-card p-4 shadow-2xs hover:border-primary/40 transition-all flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-bold text-sm text-foreground">{{ app.mahasiswa_name }}</h3>
                                    <span
                                        :class="[
                                            'px-2 py-0.5 rounded-md text-[10px] font-semibold border',
                                            app.jenis_kp === 'PRA_KP'
                                                ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800'
                                                : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800'
                                        ]"
                                    >
                                        {{ app.jenis_kp === 'PRA_KP' ? 'Pra KP (Smt 5)' : 'Kerja Praktik (Smt ≥ 6)' }}
                                    </span>
                                </div>
                                <p class="text-xs text-muted-foreground font-mono">NIM: {{ app.npp_nim }}</p>
                            </div>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0',
                                    app.status.includes('MENUNGGU')
                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                        : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                ]"
                            >
                                {{ app.status_label }}
                            </span>
                        </div>

                        <!-- Panel Hasil Pembacaan Transkrip & Bukti PDF -->
                        <div class="p-3 rounded-lg border bg-muted/30 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 font-semibold text-xs text-foreground">
                                    <Sparkles class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                    <span>Pemeriksaan Transkrip Nilai</span>
                                </div>
                                <a
                                    v-if="app.has_transkrip"
                                    :href="`/dosen/verifikasi-kp/${app.id}/transkrip`"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold rounded-md bg-primary/10 hover:bg-primary/20 text-primary border border-primary/20 transition-colors"
                                >
                                    <ExternalLink class="w-3 h-3" />
                                    <span>Buka PDF Asli</span>
                                </a>
                                <span
                                    v-else
                                    class="text-[10px] text-muted-foreground italic flex items-center gap-1"
                                    title="File PDF otomatis dihapus dari server setelah keputusan disimpan demi efisiensi storage"
                                >
                                    <FileCheck class="w-3 h-3 text-emerald-500" />
                                    <span>PDF dibersihkan</span>
                                </span>
                            </div>

                            <!-- Indikator Auto-Extract -->
                            <div v-if="app.transkrip_data?.parsed_success" class="space-y-2 text-[11px]">
                                <div class="grid grid-cols-2 gap-1.5">
                                    <div class="bg-card p-2 rounded border border-border/70">
                                        <span class="text-muted-foreground block text-[10px]">IPK (Kolom Bawah)</span>
                                        <span :class="['font-bold font-mono text-base', (app.transkrip_data.ipk && app.transkrip_data.ipk >= 2.0) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400']">
                                            {{ app.transkrip_data.ipk !== null ? app.transkrip_data.ipk : '-' }}
                                        </span>
                                    </div>
                                    <div class="bg-card p-2 rounded border border-border/70">
                                        <span class="text-muted-foreground block text-[10px]">Total SKS (Kolom Bawah)</span>
                                        <span class="font-bold text-foreground text-base">
                                            {{ app.transkrip_data.sks ? `${app.transkrip_data.sks} SKS` : '-' }}
                                        </span>
                                    </div>
                                </div>

                                <!-- MK Statistik -->
                                <div class="bg-card p-2 rounded border border-border/70 space-y-1">
                                    <div class="flex items-center justify-between text-[10px]">
                                        <span class="font-medium text-muted-foreground">MK Terkait Statistik:</span>
                                        <span v-if="app.transkrip_data.statistika?.found" class="font-bold text-emerald-600 dark:text-emerald-400">
                                            {{ app.transkrip_data.statistika.lulus ? '✓ Memenuhi Syarat' : '✗ Belum Lulus' }}
                                        </span>
                                    </div>
                                    <div v-if="app.transkrip_data.statistika?.courses && app.transkrip_data.statistika.courses.length > 0" class="flex flex-wrap gap-1">
                                        <span
                                            v-for="(c, idx) in app.transkrip_data.statistika.courses"
                                            :key="idx"
                                            :class="[
                                                'px-1.5 py-0.5 rounded text-[10px] font-semibold border flex items-center gap-1',
                                                c.lulus
                                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800'
                                                    : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800'
                                            ]"
                                        >
                                            <span>{{ c.nama }}</span>
                                            <span class="font-bold font-mono">({{ c.nilai }})</span>
                                        </span>
                                    </div>
                                    <span v-else class="text-[10px] text-muted-foreground italic">
                                        Tidak ditemukan mata kuliah statistik di transkrip
                                    </span>
                                </div>

                                <!-- MK Metodologi Penelitian -->
                                <div class="bg-card p-2 rounded border border-border/70 space-y-1">
                                    <div class="flex items-center justify-between text-[10px]">
                                        <span class="font-medium text-muted-foreground">MK Metodologi Penelitian:</span>
                                        <span v-if="app.transkrip_data.metopel?.found" class="font-bold text-emerald-600 dark:text-emerald-400">
                                            {{ app.transkrip_data.metopel.lulus ? '✓ Memenuhi Syarat' : '✗ Belum Lulus' }}
                                        </span>
                                    </div>
                                    <div v-if="app.transkrip_data.metopel?.courses && app.transkrip_data.metopel.courses.length > 0" class="flex flex-wrap gap-1">
                                        <span
                                            v-for="(c, idx) in app.transkrip_data.metopel.courses"
                                            :key="idx"
                                            :class="[
                                                'px-1.5 py-0.5 rounded text-[10px] font-semibold border flex items-center gap-1',
                                                c.lulus
                                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800'
                                                    : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800'
                                            ]"
                                        >
                                            <span>{{ c.nama }}</span>
                                            <span class="font-bold font-mono">({{ c.nilai }})</span>
                                        </span>
                                    </div>
                                    <span v-else class="text-[10px] text-muted-foreground italic">
                                        Belum mengambil metodologi penelitian
                                    </span>
                                </div>

                                <!-- Identitas Dokumen Transkrip -->
                                <div v-if="app.transkrip_data.student_info?.nama || app.transkrip_data.student_info?.nim" class="pt-1 border-t border-border/50 text-[10px] text-muted-foreground flex items-center justify-between">
                                    <span>Transkrip: <strong>{{ app.transkrip_data.student_info.nama }}</strong> ({{ app.transkrip_data.student_info.nim }})</span>
                                    <span v-if="app.transkrip_data.student_info.nim && app.npp_nim && app.transkrip_data.student_info.nim.toUpperCase().replace(/[^A-Z0-9]/g, '') === app.npp_nim.toUpperCase().replace(/[^A-Z0-9]/g, '')" class="text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-0.5">
                                        <CheckCircle2 class="w-3 h-3" /> NIM Cocok
                                    </span>
                                </div>
                            </div>
                            <div v-else-if="app.transkrip_data && !app.transkrip_data.parsed_success" class="text-[11px] text-amber-700 dark:text-amber-300 bg-amber-50/50 dark:bg-amber-950/30 p-2 rounded border border-amber-200/60">
                                {{ app.transkrip_data.note || 'Teks tidak terbaca otomatis dari transkrip. Silakan buka file PDF untuk verifikasi manual.' }}
                            </div>
                        </div>

                        <!-- Perusahaan & Topik -->
                        <div class="space-y-1 text-xs">
                            <div class="flex items-center gap-1.5 font-semibold text-foreground">
                                <Building2 class="w-3.5 h-3.5 text-muted-foreground shrink-0" />
                                <span>{{ app.nama_perusahaan }}</span>
                            </div>
                            <div class="text-[11px] text-muted-foreground pl-5 line-clamp-2">
                                Topik: {{ app.rencana_topik || '-' }}
                            </div>
                            <div class="text-[10px] text-muted-foreground pl-5">
                                Periode: {{ app.rencana_tgl_mulai }} s/d {{ app.rencana_tgl_selesai }}
                            </div>
                        </div>
                    </div>

                    <!-- Actions Footer -->
                    <div class="pt-4 border-t mt-4 flex items-center justify-between gap-2">
                        <span class="text-[10px] text-muted-foreground">Diajukan: {{ app.created_at }}</span>

                        <div class="flex items-center gap-2">
                            <!-- Tombol Quick Approve jika menunggu wali -->
                            <Button
                                v-if="app.is_dosen_wali && app.status === 'MENUNGGU_DOSEN_WALI'"
                                size="sm"
                                variant="outline"
                                class="text-xs h-8 text-emerald-600 border-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/30"
                                @click="submitQuickApproveKp(app, false)"
                            >
                                <Check class="w-3.5 h-3.5 mr-1" />
                                <span>Setujui</span>
                            </Button>

                            <!-- Tombol Modal Detail/Tolak -->
                            <Button
                                size="sm"
                                class="text-xs h-8"
                                @click="openKpVerifyModal(app, app.status === 'MENUNGGU_DOSEN_PEMBIMBING')"
                            >
                                <span>Review & Catatan</span>
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State KP -->
            <div v-else class="text-center py-12 border rounded-xl bg-card">
                <Briefcase class="w-10 h-10 mx-auto text-muted-foreground/30 mb-2" />
                <h4 class="text-sm font-semibold text-foreground">Tidak Ada Data Pengajuan KP</h4>
                <p class="text-xs text-muted-foreground mt-1">Belum ada usulan KP yang memerlukan tindakan verifikasi saat ini.</p>
            </div>
        </div>

        <!-- ==================== TAB 2: PERWALIAN MBKM ==================== -->
        <div v-show="activeMainTab === 'mbkm'" class="flex flex-col gap-4">
            <!-- Filter & Search Toolbar MBKM -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-b border-border pb-2">
                <div class="flex flex-wrap items-center gap-1 w-full sm:w-auto text-xs overflow-x-auto">
                    <button
                        type="button"
                        @click="mbkmSubTab = 'pending'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmSubTab === 'pending'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Menunggu ACC <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.pending }})</span>
                    </button>
                    <button
                        type="button"
                        @click="mbkmSubTab = 'approved'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmSubTab === 'approved'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Disetujui <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.approved }})</span>
                    </button>
                    <button
                        type="button"
                        @click="mbkmSubTab = 'rejected'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmSubTab === 'rejected'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Ditolak <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.rejected }})</span>
                    </button>
                    <button
                        type="button"
                        @click="mbkmSubTab = 'all'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmSubTab === 'all'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Semua <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.total }})</span>
                    </button>
                </div>

                <div class="relative w-full sm:w-64">
                    <Search class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                    <Input
                        v-model="mbkmSearchQuery"
                        placeholder="Cari mahasiswa, mitra..."
                        class="pl-8 text-xs h-8"
                    />
                </div>
            </div>

            <!-- List Cards MBKM -->
            <div v-if="filteredMbkmApplications.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                    v-for="app in filteredMbkmApplications"
                    :key="app.id"
                    class="rounded-xl border bg-card p-4 shadow-2xs hover:border-primary/40 transition-all flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-sm text-foreground">{{ app.nama }}</h3>
                                <p class="text-xs text-muted-foreground font-mono">NIM: {{ app.nim }}</p>
                                <p class="text-[10px] text-muted-foreground">Prodi: {{ app.prodi }}</p>
                            </div>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-full text-[10px] font-bold uppercase',
                                    app.status === 'MENUNGGU_DOSEN_WALI'
                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                        : app.status === 'DITOLAK'
                                        ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300'
                                        : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                ]"
                            >
                                {{ app.status_label }}
                            </span>
                        </div>

                        <!-- Perusahaan & Link -->
                        <div class="space-y-1.5 text-xs">
                            <div class="flex items-center gap-1.5 font-semibold text-foreground">
                                <Building2 class="w-3.5 h-3.5 text-muted-foreground shrink-0" />
                                <span>{{ app.nama_perusahaan }}</span>
                            </div>
                            <div class="text-[11px] text-muted-foreground pl-5 line-clamp-1">
                                {{ app.alamat_perusahaan }}
                            </div>
                            <div v-if="app.link_berkas_gdrive" class="pl-5 pt-1">
                                <a
                                    :href="app.link_berkas_gdrive"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 text-[11px] text-primary hover:underline font-semibold"
                                >
                                    <ExternalLink class="w-3.5 h-3.5" />
                                    <span>Lihat Portofolio / Berkas MBKM</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Actions Footer -->
                    <div class="pt-4 border-t mt-4 flex items-center justify-between gap-2">
                        <span class="text-[10px] text-muted-foreground">Diajukan: {{ app.created_at }}</span>

                        <div class="flex items-center gap-2">
                            <!-- Quick Approve jika Menunggu Wali -->
                            <Button
                                v-if="app.status === 'MENUNGGU_DOSEN_WALI'"
                                size="sm"
                                variant="outline"
                                class="text-xs h-8 text-emerald-600 border-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/30"
                                @click="submitQuickApproveMbkm(app)"
                            >
                                <Check class="w-3.5 h-3.5 mr-1" />
                                <span>Setujui</span>
                            </Button>

                            <!-- Modal Detail -->
                            <Button
                                size="sm"
                                class="text-xs h-8"
                                @click="openMbkmVerifyModal(app)"
                            >
                                <span>Review & Catatan</span>
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State MBKM -->
            <div v-else class="text-center py-12 border rounded-xl bg-card">
                <GraduationCap class="w-10 h-10 mx-auto text-muted-foreground/30 mb-2" />
                <h4 class="text-sm font-semibold text-foreground">Tidak Ada Data Usulan MBKM</h4>
                <p class="text-xs text-muted-foreground mt-1">Belum ada usulan MBKM yang memerlukan tindakan verifikasi saat ini.</p>
            </div>
        </div>
    </div>

    <!-- ==================== MODAL REVIEW VERIFIKASI KP ==================== -->
    <Dialog :open="isKpModalOpen" @update:open="(val) => isKpModalOpen = val">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <UserCheck class="w-5 h-5 text-primary" />
                    Review & Persetujuan Pengajuan KP
                </DialogTitle>
                <DialogDescription class="text-xs">
                    Tentukan keputusan persetujuan untuk pengajuan Kerja Praktik mahasiswa bimbingan Anda.
                </DialogDescription>
            </DialogHeader>

            <div v-if="selectedKpApp" class="space-y-4 py-2 text-xs">
                <div class="p-3 rounded-lg bg-muted/50 border space-y-2">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <span class="font-bold text-foreground text-sm">{{ selectedKpApp.mahasiswa_name }}</span>
                            <span class="font-mono text-muted-foreground text-xs ml-2">({{ selectedKpApp.npp_nim }})</span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold border bg-primary/10 text-primary border-primary/20 shrink-0">
                            {{ selectedKpApp.jenis_kp_label || (selectedKpApp.jenis_kp === 'PRA_KP' ? 'Pra KP (Semester 5)' : 'Kerja Praktik (Semester ≥ 6)') }}
                        </span>
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        Perusahaan: <strong>{{ selectedKpApp.nama_perusahaan }}</strong>
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        Topik: {{ selectedKpApp.rencana_topik || '-' }}
                    </div>

                    <!-- Panel Transkrip Nilai di Modal Review -->
                    <div class="pt-2 border-t border-border/60 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-foreground flex items-center gap-1 text-[11px]">
                                <Sparkles class="w-3.5 h-3.5 text-amber-500" />
                                Data Auto-Extract Transkrip:
                            </span>
                            <a
                                v-if="selectedKpApp.has_transkrip"
                                :href="`/dosen/verifikasi-kp/${selectedKpApp.id}/transkrip`"
                                target="_blank"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-primary text-primary-foreground hover:bg-primary/90 transition-colors"
                            >
                                <ExternalLink class="w-3 h-3" />
                                <span>Buka File Transkrip PDF Asli</span>
                            </a>
                        </div>

                        <div v-if="selectedKpApp.transkrip_data?.parsed_success" class="space-y-2 text-[11px]">
                            <div class="grid grid-cols-2 gap-1.5">
                                <div class="bg-card p-1.5 rounded border">
                                    <div class="text-[10px] text-muted-foreground">IPK (Kolom Bawah)</div>
                                    <div :class="['font-bold font-mono text-sm', (selectedKpApp.transkrip_data.ipk && selectedKpApp.transkrip_data.ipk >= 2.0) ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400']">
                                        {{ selectedKpApp.transkrip_data.ipk !== null ? selectedKpApp.transkrip_data.ipk : '-' }}
                                    </div>
                                </div>
                                <div class="bg-card p-1.5 rounded border">
                                    <div class="text-[10px] text-muted-foreground">Total SKS (Kolom Bawah)</div>
                                    <div class="font-bold text-foreground text-sm">
                                        {{ selectedKpApp.transkrip_data.sks ? `${selectedKpApp.transkrip_data.sks} SKS` : '-' }}
                                    </div>
                                </div>
                            </div>

                            <!-- Statistik di Modal -->
                            <div class="bg-card p-1.5 rounded border space-y-1">
                                <div class="text-[10px] font-medium text-muted-foreground">Mata Kuliah Statistik:</div>
                                <div v-if="selectedKpApp.transkrip_data.statistika?.courses && selectedKpApp.transkrip_data.statistika.courses.length > 0" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="(c, idx) in selectedKpApp.transkrip_data.statistika.courses"
                                        :key="idx"
                                        :class="[
                                            'px-1.5 py-0.5 rounded text-[10px] font-semibold border flex items-center gap-1',
                                            c.lulus
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800'
                                                : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800'
                                        ]"
                                    >
                                        <span>{{ c.nama }}</span>
                                        <span class="font-bold font-mono">({{ c.nilai }})</span>
                                    </span>
                                </div>
                                <div v-else class="text-[10px] text-muted-foreground italic">
                                    Tidak ditemukan mata kuliah statistik di transkrip
                                </div>
                            </div>

                            <!-- Metodologi di Modal -->
                            <div class="bg-card p-1.5 rounded border space-y-1">
                                <div class="text-[10px] font-medium text-muted-foreground">Mata Kuliah Metodologi Penelitian:</div>
                                <div v-if="selectedKpApp.transkrip_data.metopel?.courses && selectedKpApp.transkrip_data.metopel.courses.length > 0" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="(c, idx) in selectedKpApp.transkrip_data.metopel.courses"
                                        :key="idx"
                                        :class="[
                                            'px-1.5 py-0.5 rounded text-[10px] font-semibold border flex items-center gap-1',
                                            c.lulus
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800'
                                                : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800'
                                        ]"
                                    >
                                        <span>{{ c.nama }}</span>
                                        <span class="font-bold font-mono">({{ c.nilai }})</span>
                                    </span>
                                </div>
                                <div v-else class="text-[10px] text-muted-foreground italic">
                                    Belum mengambil metodologi penelitian
                                </div>
                            </div>

                            <div v-if="selectedKpApp.transkrip_data.student_info?.nama || selectedKpApp.transkrip_data.student_info?.nim" class="pt-1 text-[10px] text-muted-foreground flex items-center justify-between">
                                <span>Dokumen Mahasiswa: <strong>{{ selectedKpApp.transkrip_data.student_info.nama }}</strong> ({{ selectedKpApp.transkrip_data.student_info.nim }})</span>
                                <span v-if="selectedKpApp.transkrip_data.student_info.nim && selectedKpApp.npp_nim && selectedKpApp.transkrip_data.student_info.nim.toUpperCase().replace(/[^A-Z0-9]/g, '') === selectedKpApp.npp_nim.toUpperCase().replace(/[^A-Z0-9]/g, '')" class="text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-0.5">
                                    <CheckCircle2 class="w-3 h-3" /> NIM Cocok
                                </span>
                            </div>
                        </div>

                        <div v-else-if="selectedKpApp.transkrip_data && !selectedKpApp.transkrip_data.parsed_success" class="text-[11px] text-amber-700 dark:text-amber-300 bg-amber-50/50 dark:bg-amber-950/30 p-2 rounded border border-amber-200/60">
                            {{ selectedKpApp.transkrip_data.note }}
                        </div>
                    </div>

                    <!-- Peringatan Storage Efisiensi -->
                    <div v-if="selectedKpApp.has_transkrip" class="p-2 rounded bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200/60 text-[10px] text-blue-700 dark:text-blue-300">
                        <strong>Catatan Storage:</strong> File fisik PDF disimpan sementara di disk server lokal dan akan <strong>langsung dihapus secara permanen</strong> seketika Anda menyimpan keputusan verifikasi ini.
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-semibold">Keputusan Verifikasi</Label>
                    <div class="flex gap-4">
                        <label class="flex items-center gap-2 cursor-pointer font-medium text-emerald-600">
                            <input
                                type="radio"
                                v-model="verifyKpForm.status"
                                value="DISETUJUI"
                                class="text-primary focus:ring-primary"
                            />
                            <span>Setujui Pengajuan</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer font-medium text-rose-600">
                            <input
                                type="radio"
                                v-model="verifyKpForm.status"
                                value="DITOLAK"
                                class="text-primary focus:ring-primary"
                            />
                            <span>Tolak Pengajuan</span>
                        </label>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-semibold">Catatan Dosen</Label>
                    <textarea
                        v-model="verifyKpForm.catatan"
                        rows="3"
                        class="w-full p-2.5 text-xs rounded-md border bg-background focus:ring-1 focus:ring-primary"
                        placeholder="Tuliskan catatan, rekomendasi, atau alasan jika ditolak..."
                    ></textarea>
                </div>
            </div>

            <DialogFooter class="gap-2">
                <Button variant="outline" size="sm" @click="isKpModalOpen = false">Batal</Button>
                <Button size="sm" :disabled="verifyKpForm.processing" @click="submitKpVerify">
                    Simpan Keputusan
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- ==================== MODAL REVIEW VERIFIKASI MBKM ==================== -->
    <Dialog :open="isMbkmModalOpen" @update:open="(val) => isMbkmModalOpen = val">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <GraduationCap class="w-5 h-5 text-primary" />
                    Review & Persetujuan Pengajuan MBKM
                </DialogTitle>
                <DialogDescription class="text-xs">
                    Tentukan keputusan persetujuan untuk pengajuan Program MBKM anak wali Anda.
                </DialogDescription>
            </DialogHeader>

            <div v-if="selectedMbkmApp" class="space-y-4 py-2 text-xs">
                <div class="p-3 rounded-lg bg-muted/50 border space-y-1.5">
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-foreground">{{ selectedMbkmApp.nama }}</span>
                        <span class="font-mono text-muted-foreground">{{ selectedMbkmApp.nim }}</span>
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        Mitra: <strong>{{ selectedMbkmApp.nama_perusahaan }}</strong>
                    </div>
                    <div v-if="selectedMbkmApp.link_berkas_gdrive" class="text-[11px] pt-1">
                        <a
                            :href="selectedMbkmApp.link_berkas_gdrive"
                            target="_blank"
                            class="inline-flex items-center gap-1 text-primary hover:underline font-semibold"
                        >
                            <ExternalLink class="w-3.5 h-3.5" />
                            <span>Buka Portofolio di Google Drive</span>
                        </a>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-semibold">Keputusan Dosen Wali</Label>
                    <div class="flex gap-4">
                        <label class="flex items-center gap-2 cursor-pointer font-medium text-emerald-600">
                            <input
                                type="radio"
                                v-model="verifyMbkmForm.status"
                                value="DISETUJUI"
                                class="text-primary focus:ring-primary"
                            />
                            <span>Setujui Usulan</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer font-medium text-rose-600">
                            <input
                                type="radio"
                                v-model="verifyMbkmForm.status"
                                value="DITOLAK"
                                class="text-primary focus:ring-primary"
                            />
                            <span>Tolak Usulan</span>
                        </label>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-semibold">Catatan Dosen Wali</Label>
                    <textarea
                        v-model="verifyMbkmForm.catatan"
                        rows="3"
                        class="w-full p-2.5 text-xs rounded-md border bg-background focus:ring-1 focus:ring-primary"
                        placeholder="Tuliskan catatan atau instruksi jika ada..."
                    ></textarea>
                </div>
            </div>

            <DialogFooter class="gap-2">
                <Button variant="outline" size="sm" @click="isMbkmModalOpen = false">Batal</Button>
                <Button size="sm" :disabled="verifyMbkmForm.processing" @click="submitMbkmVerify">
                    Simpan Keputusan
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
