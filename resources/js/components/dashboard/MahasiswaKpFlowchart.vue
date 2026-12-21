<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    BookOpen,
    Briefcase,
    Building2,
    Calendar,
    Check,
    CheckCircle2,
    ChevronRight,
    FileCheck,
    FileSignature,
    FileText,
    GraduationCap,
    HelpCircle,
    Info,
    ListChecks,
    Printer,
    Sparkles,
    Users,
    Workflow,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

interface KpSummaryProps {
    has_kp: boolean;
    current_stage: number;
    stage_status: string;
    progress_percent: number;
    status_badge: string;
    status_description: string;
    action_url: string;
    action_label: string;
    detail?: {
        nama_perusahaan?: string | null;
        rencana_topik?: string | null;
        nomor_surat?: string | null;
        status_diterima_perusahaan?: string | null;
        dosen_wali?: string | null;
        pembimbing?: string | null;
        judul_proyek?: string | null;
        logbook_total?: number;
        logbook_approved?: number;
        tanggal_ujian?: string | null;
        dokumen_final_verified?: boolean;
    };
}

const props = defineProps<{
    summary?: KpSummaryProps | null;
}>();

// Active tab view: 'flowchart' (diagram) vs 'steps' (checklist guide)
const activeView = ref<'flowchart' | 'steps'>('flowchart');

// Selected stage for detail dialog
const selectedStage = ref<number | null>(null);
const isDialogOpen = ref(false);

const openDetailDialog = (stageNumber: number) => {
    selectedStage.value = stageNumber;
    isDialogOpen.value = true;
};

// Current student active stage (default to 1 if no summary)
const currentActiveStage = computed(() => props.summary?.current_stage ?? 1);
const progressPercent = computed(() => props.summary?.progress_percent ?? 10);

interface StageDefinition {
    id: number;
    title: string;
    shortTitle: string;
    subtitle: string;
    badge: string;
    color: string;
    accentClass: string;
    bgAccentClass: string;
    borderAccentClass: string;
    textAccentClass: string;
    icon: any;
    targetRoute: string;
    routeLabel: string;
    keyPoints: string[];
    checklist: string[];
    documents: string[];
    actors: string[];
    tips: string;
}

const stages: StageDefinition[] = [
    {
        id: 1,
        title: 'Pengajuan & Verifikasi Awal',
        shortTitle: 'Pengajuan KP',
        subtitle: 'Pengecekan Kelayakan & Pengajuan Instansi',
        badge: 'Tahap 01',
        color: 'blue',
        accentClass: 'bg-blue-600 dark:bg-blue-500',
        bgAccentClass: 'bg-blue-50 dark:bg-blue-950/40',
        borderAccentClass: 'border-blue-200 dark:border-blue-800',
        textAccentClass: 'text-blue-600 dark:text-blue-400',
        icon: FileText,
        targetRoute: '/mahasiswa/kp-pengajuan',
        routeLabel: 'Buka Pengajuan KP',
        keyPoints: [
            'Unggah Transkrip Nilai Akademik (PDF)',
            'Pilih instansi / perusahaan & dosen wali',
            'Persetujuan perwalian dosen & koordinator',
        ],
        checklist: [
            'Memastikan memenuhi syarat kelayakan SKS & matakuliah prasyarat',
            'Mengunggah file transkrip nilai resmi terbaru (format PDF)',
            'Memilih atau mendaftarkan instansi tujuan serta mengisi rencana topik',
            'Mengirimkan pengajuan ke Dosen Pembimbing Akademik / Perwalian',
            'Menunggu persetujuan Dosen Wali dan verifikasi dari Koordinator KP',
        ],
        documents: ['Formulir KP', 'Transkrip Nilai Resmi', 'Persetujuan Perwalian'],
        actors: ['Mahasiswa', 'Dosen Wali (Pembimbing Akademik)', 'Koordinator KP'],
        tips: 'Pastikan transkrip nilai yang diunggah sudah ter-update dan jelas agar proses verifikasi kelayakan berlangsung cepat tanpa penolakan.',
    },
    {
        id: 2,
        title: 'Penerbitan Surat & Izin Instansi',
        shortTitle: 'Penerbitan Surat',
        subtitle: 'Pengesahan Surat & Permohonan ke Instansi',
        badge: 'Tahap 02',
        color: 'amber',
        accentClass: 'bg-amber-600 dark:bg-amber-500',
        bgAccentClass: 'bg-amber-50 dark:bg-amber-950/40',
        borderAccentClass: 'border-amber-200 dark:border-amber-800',
        textAccentClass: 'text-amber-600 dark:text-amber-400',
        icon: FileSignature,
        targetRoute: '/mahasiswa/kp-pengajuan',
        routeLabel: 'Cetak Surat & Lapor Balasan',
        keyPoints: [
            'Admin terbitkan Surat Pengantar ber-nomor',
            'Cetak mandiri di kertas A4 & paraf Koordinator',
            'TTD Dekan di TU Fakultas lalu serahkan ke instansi',
            'Lapor hasil balasan (Diterima / Ditolak)',
        ],
        checklist: [
            'Memantau notifikasi penerbitan Surat Pengantar ber-nomor resmi dari Admin/Sekretariat',
            'Mencetak surat pengantar secara mandiri di kertas A4 putih',
            'Menemui Koordinator KP untuk meminta paraf verifikasi pada lembar surat',
            'Membawa surat ke loket TU Fakultas untuk tanda tangan Dekan & stempel dinas',
            'Menyerahkan surat pengantar ke instansi/perusahaan tujuan',
            'Melaporkan surat balasan perusahaan di sistem (Diterima / Ditolak) beserta tanggal aktual',
        ],
        documents: ['Surat Pengantar KP Resmi', 'Form KP-A1 (Permohonan)', 'Form KP-A2 (Izin Kuliah)', 'Surat Balasan Instansi'],
        actors: ['Admin Sekretariat TU', 'Koordinator KP', 'Dekan Fakultas', 'Instansi / Perusahaan', 'Mahasiswa'],
        tips: 'Jika perusahaan menolak, segera laporkan status DITOLAK di sistem untuk mengajukan surat ke instansi pengganti tanpa memulai dari awal.',
    },
    {
        id: 3,
        title: 'Pelaksanaan KP & Bimbingan (Logbook)',
        shortTitle: 'Pelaksanaan & Logbook',
        subtitle: 'Aktivitas Lapangan & Bimbingan Berkala',
        badge: 'Tahap 03',
        color: 'emerald',
        accentClass: 'bg-emerald-600 dark:bg-emerald-500',
        bgAccentClass: 'bg-emerald-50 dark:bg-emerald-950/40',
        borderAccentClass: 'border-emerald-200 dark:border-emerald-800',
        textAccentClass: 'text-emerald-600 dark:text-emerald-400',
        icon: BookOpen,
        targetRoute: '/mahasiswa/logbook',
        routeLabel: 'Buka Logbook Bimbingan',
        keyPoints: [
            'Kelas & kelompok bimbingan dibuat otomatis',
            'Pelaksanaan KP di instansi minimal durasi ketentuan',
            'Pengisian logbook mingguan di sistem',
            'Bimbingan dosen & penetapan Judul Proyek KP',
        ],
        checklist: [
            'Sistem otomatis membuat kelompok bimbingan dan menugaskan Dosen Pembimbing KP',
            'Melaksanakan kegiatan kerja praktik di instansi sesuai tanggal pelaksanaan',
            'Mencatat aktivitas mingguan, deskripsi pekerjaan, dan link dokumentasi di Logbook',
            'Melakukan konsultasi/bimbingan rutin dengan Dosen Pembimbing KP',
            'Memastikan Dosen Pembimbing me-review dan menyetujui (approve) catatan logbook',
            'Mengisi dan mengunci Judul Proyek KP final bersama Dosen Pembimbing',
        ],
        documents: ['Catatan Logbook Mingguan', 'Judul Proyek KP Final', 'Lembar Penilaian Pembimbing Lapangan'],
        actors: ['Mahasiswa', 'Pembimbing Lapangan Perusahaan', 'Dosen Pembimbing KP'],
        tips: 'Isi logbook secara berkala setiap akhir pekan kegiatan. Bimbingan logbook yang lengkap dan disetujui merupakan syarat mutlak untuk dapat mendaftar ujian KP.',
    },
    {
        id: 4,
        title: 'Pendaftaran & Ujian KP (Sidang)',
        shortTitle: 'Ujian / Sidang KP',
        subtitle: 'Evaluasi Naskah & Penilaian Penguji',
        badge: 'Tahap 04',
        color: 'indigo',
        accentClass: 'bg-indigo-600 dark:bg-indigo-500',
        bgAccentClass: 'bg-indigo-50 dark:bg-indigo-950/40',
        borderAccentClass: 'border-indigo-200 dark:border-indigo-800',
        textAccentClass: 'text-indigo-600 dark:text-indigo-400',
        icon: GraduationCap,
        targetRoute: '/mahasiswa/jadwal-ujian',
        routeLabel: 'Lihat Jadwal Ujian',
        keyPoints: [
            'Unggah berkas syarat ujian di halaman Logbook',
            'Verifikasi berkas oleh admin/koordinator',
            'Koordinator terbitkan jadwal sidang & penguji',
            'Pelaksanaan ujian sidang & perolehan catatan revisi',
        ],
        checklist: [
            'Mengunggah berkas syarat ujian (Draft Laporan KP, Lembar Persetujuan Bimbingan, KP-A1/A2, & Surat Selesai KP)',
            'Admin dan Koordinator memverifikasi kelengkapan berkas ujian',
            'Koordinator menyusun jadwal ujian, ruang/media daring, dan menetapkan tim dosen penguji',
            'Mahasiswa melihat jadwal ujian dan mempersiapkan materi presentasi / slide sidang',
            'Mengikuti ujian sidang evaluasi KP di hadapan tim penguji',
            'Menerima catatan revisi dan berita acara penilaian ujian dari tim penguji',
        ],
        documents: ['Draft Laporan KP', 'Form KP-A1 & KP-A2', 'Bukti Selesai KP Perusahaan', 'Jadwal Ujian', 'Berita Acara Penilaian'],
        actors: ['Mahasiswa', 'Koordinator KP', 'Dosen Pembimbing', 'Tim Dosen Penguji'],
        tips: 'Siapkan slide presentasi yang memuat latar belakang, perancangan solusi/metode kerja, demonstrasi hasil proyek, serta evaluasi kerja praktik secara lugas dan profesional.',
    },
    {
        id: 5,
        title: 'Revisi & Dokumen Final (Lulus KP)',
        shortTitle: 'Dokumen Final',
        subtitle: 'Penyempurnaan Laporan & Kelulusan Akhir',
        badge: 'Tahap 05',
        color: 'teal',
        accentClass: 'bg-teal-600 dark:bg-teal-500',
        bgAccentClass: 'bg-teal-50 dark:bg-teal-950/40',
        borderAccentClass: 'border-teal-200 dark:border-teal-800',
        textAccentClass: 'text-teal-600 dark:text-teal-400',
        icon: CheckCircle2,
        targetRoute: '/mahasiswa/dokumen-final',
        routeLabel: 'Upload Dokumen Final',
        keyPoints: [
            'Revisi laporan sesuai catatan tim penguji',
            'Pengesahan lembar persetujuan oleh penguji & pembimbing',
            'Unggah Laporan Final, Manuscript/Jurnal & Tautan Program',
            'Validasi akhir, nilai resmi keluar & Lulus KP',
        ],
        checklist: [
            'Memperbaiki laporan naskah KP sesuai masukan dan catatan revisi saat ujian sidang',
            'Meminta tanda tangan lembar pengesahan kepada Dosen Pembimbing dan Penguji',
            'Mengunggah file PDF Laporan Final yang telah disahkan dan file docx pendukung',
            'Mengunggah naskah manuscript publikasi serta tautan repositori source code / video demo',
            'Menunggu verifikasi dan validasi akhir dari Dosen Pembimbing & Koordinator KP',
            'Nilai akhir KP diterbitkan pada KHS/rekap dan mahasiswa dinyatakan resmi Lulus KP!',
        ],
        documents: ['Laporan KP Final Disahkan (PDF)', 'Lembar Pengesahan Bertanda Tangan', 'Manuscript Publikasi', 'Tautan Repositori / Demo'],
        actors: ['Mahasiswa', 'Dosen Pembimbing', 'Tim Dosen Penguji', 'Koordinator KP'],
        tips: 'Pastikan lembar pengesahan sudah dipindai (scan) dalam posisi rapi dan terbaca jelas sebelum digabungkan menjadi dokumen PDF laporan final.',
    },
];

const selectedStageData = computed(() => {
    return stages.find((s) => s.id === selectedStage.value) ?? stages[0];
});

const getStageStatusLabel = (stageId: number) => {
    if (stageId < currentActiveStage.value) {
        return 'Selesai';
    }

    if (stageId === currentActiveStage.value) {
        return 'Sedang Berjalan';
    }

    return 'Berikutnya';
};

const getStageStatusVariant = (stageId: number) => {
    if (stageId < currentActiveStage.value) {
        return 'secondary';
    }

    if (stageId === currentActiveStage.value) {
        return 'default';
    }

    return 'outline';
};
</script>

<template>
    <div class="space-y-5 w-full">
        <!-- Hero & Status Tracker Banner -->
        <div class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-card via-card to-primary/5 p-5 md:p-6 shadow-xs">
            <!-- Decorative background gradient blur -->
            <div class="absolute -top-12 -right-12 w-64 h-64 bg-primary/10 rounded-full blur-3xl pointer-events-none" />
            <div class="absolute -bottom-12 -left-12 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none" />

            <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="space-y-2 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20">
                        <Sparkles class="w-3.5 h-3.5 animate-pulse" />
                        <span>Panduan Navigasi Akademik Mahasiswa</span>
                    </div>

                    <h2 class="text-xl md:text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-100">
                        Alur Kerja Praktik (KP)
                    </h2>

                    <p class="text-xs md:text-sm text-muted-foreground leading-relaxed">
                        Diagram alur dan panduan langkah demi langkah pelaksanaan Kerja Praktik mulai dari kelayakan akademik, permohonan instansi, pelaksanaan logbook, ujian sidang, hingga penyerahan dokumen final.
                    </p>
                </div>

                <!-- View Switcher Tabs -->
                <div class="flex items-center gap-1.5 p-1 bg-muted/70 dark:bg-slate-900/80 rounded-xl border self-start md:self-center shrink-0">
                    <button
                        type="button"
                        @click="activeView = 'flowchart'"
                        :class="[
                            'flex items-center gap-2 px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer',
                            activeView === 'flowchart'
                                ? 'bg-card text-foreground shadow-xs border'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        <Workflow class="w-3.5 h-3.5" />
                        <span>Diagram Alur</span>
                    </button>
                    <button
                        type="button"
                        @click="activeView = 'steps'"
                        :class="[
                            'flex items-center gap-2 px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer',
                            activeView === 'steps'
                                ? 'bg-card text-foreground shadow-xs border'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        <ListChecks class="w-3.5 h-3.5" />
                        <span>Rincian Langkah</span>
                    </button>
                </div>
            </div>

            <!-- Student Current Progress Bar & Status Pill -->
            <div class="mt-5 pt-4 border-t border-border/60">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="relative flex items-center justify-center w-10 h-10 rounded-xl bg-primary/10 text-primary font-bold text-sm shrink-0 border border-primary/20">
                            <span>{{ currentActiveStage }}</span>
                            <span class="absolute -top-1 -right-1 flex h-3 w-3">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-primary"></span>
                            </span>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold text-foreground">
                                    Posisi Anda: Tahap {{ currentActiveStage }} dari 5
                                </span>
                                <Badge variant="secondary" class="text-[10px] uppercase font-bold tracking-wide">
                                    {{ summary?.status_badge || 'Tahap Aktif' }}
                                </Badge>
                            </div>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                {{ summary?.status_description || 'Ikuti alur tahapan di bawah untuk menyelesaikan proses Kerja Praktik Anda.' }}
                            </p>
                        </div>
                    </div>

                    <!-- Direct Action Button -->
                    <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                        <Link :href="summary?.action_url || '/mahasiswa/kp-pengajuan'">
                            <Button size="sm" class="h-9 px-4 text-xs font-bold gap-2 shadow-xs cursor-pointer">
                                <span>{{ summary?.action_label || 'Lanjutkan Proses' }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Button>
                        </Link>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="mt-3 space-y-1">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Progres Penyelesaian KP</span>
                        <span class="font-bold text-foreground">{{ progressPercent }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-muted overflow-hidden">
                        <div
                            class="h-full bg-gradient-to-r from-primary to-indigo-600 rounded-full transition-all duration-700 ease-out"
                            :style="{ width: `${progressPercent}%` }"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- VIEW 1: DIAGRAM ALUR / FLOWCHART MODE -->
        <div v-if="activeView === 'flowchart'" class="space-y-4">
            <!-- Flowchart Canvas / Container -->
            <div class="rounded-2xl border bg-card/60 backdrop-blur-xs p-4 md:p-6 shadow-2xs space-y-6">
                <!-- Instruction Header -->
                <div class="flex items-center justify-between pb-3 border-b text-xs text-muted-foreground">
                    <span class="flex items-center gap-1.5 font-medium">
                        <Info class="w-4 h-4 text-primary shrink-0" />
                        Klik pada kartu tahap manapun untuk melihat rincian prasyarat, dokumen, dan panduan lengkap.
                    </span>
                    <span class="hidden md:inline-flex items-center gap-1 text-[11px]">
                        <span class="inline-block w-2.5 h-2.5 rounded-full bg-primary animate-pulse" />
                        Kartu bercahaya = Posisi Anda Saat Ini
                    </span>
                </div>

                <!-- Desktop / Tablet Flowchart Grid (5 Stages + Decision Branch) -->
                <div class="space-y-6">
                    <!-- Top Row: Stage 1, Stage 2, Decision Diamond -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6 items-stretch">
                        <!-- Step 1 Card -->
                        <div
                            @click="openDetailDialog(1)"
                            :class="[
                                'group relative p-4 rounded-xl border transition-all duration-200 cursor-pointer flex flex-col justify-between hover:shadow-md',
                                currentActiveStage === 1
                                    ? 'border-primary ring-2 ring-primary/20 bg-primary/5 dark:bg-primary/10 shadow-sm'
                                    : currentActiveStage > 1
                                        ? 'border-emerald-300 dark:border-emerald-800/80 bg-emerald-50/40 dark:bg-emerald-950/20'
                                        : 'bg-card hover:border-border/80'
                            ]"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-xs shrink-0">
                                            <FileText class="w-4 h-4" />
                                        </div>
                                        <Badge :variant="getStageStatusVariant(1)" class="text-[10px] font-bold">
                                            Tahap 01
                                        </Badge>
                                    </div>

                                    <div v-if="currentActiveStage > 1" class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1 text-[11px] font-bold">
                                        <Check class="w-4 h-4" />
                                        <span class="hidden sm:inline">Selesai</span>
                                    </div>
                                    <div v-else-if="currentActiveStage === 1" class="text-primary flex items-center gap-1 text-[11px] font-bold animate-pulse">
                                        <span>Aktif</span>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-sm font-bold text-foreground group-hover:text-primary transition-colors">
                                        1. Pengajuan & Verifikasi Awal
                                    </h3>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        Unggah transkrip nilai akademik (PDF) untuk validasi syarat kelayakan & ajukan instansi tujuan ke Dosen Wali.
                                    </p>
                                </div>

                                <div class="space-y-1.5 pt-2 border-t text-[11px] text-muted-foreground">
                                    <div class="flex items-center gap-1.5">
                                        <CheckCircle2 class="w-3.5 h-3.5 text-blue-500 shrink-0" />
                                        <span>Cek kelayakan SKS & prasyarat</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <CheckCircle2 class="w-3.5 h-3.5 text-blue-500 shrink-0" />
                                        <span>Persetujuan Dosen Wali & Koordinator</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-2.5 border-t flex items-center justify-between text-xs font-semibold text-primary">
                                <span class="text-[11px] text-muted-foreground group-hover:text-foreground">Lihat Panduan</span>
                                <ChevronRight class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                            </div>
                        </div>

                        <!-- Step 2 Card -->
                        <div
                            @click="openDetailDialog(2)"
                            :class="[
                                'group relative p-4 rounded-xl border transition-all duration-200 cursor-pointer flex flex-col justify-between hover:shadow-md',
                                currentActiveStage === 2
                                    ? 'border-amber-500 ring-2 ring-amber-500/20 bg-amber-50/40 dark:bg-amber-950/20 shadow-sm'
                                    : currentActiveStage > 2
                                        ? 'border-emerald-300 dark:border-emerald-800/80 bg-emerald-50/40 dark:bg-emerald-950/20'
                                        : 'bg-card hover:border-border/80'
                            ]"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold text-xs shrink-0">
                                            <FileSignature class="w-4 h-4" />
                                        </div>
                                        <Badge :variant="getStageStatusVariant(2)" class="text-[10px] font-bold">
                                            Tahap 02
                                        </Badge>
                                    </div>

                                    <div v-if="currentActiveStage > 2" class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1 text-[11px] font-bold">
                                        <Check class="w-4 h-4" />
                                        <span class="hidden sm:inline">Selesai</span>
                                    </div>
                                    <div v-else-if="currentActiveStage === 2" class="text-amber-600 dark:text-amber-400 flex items-center gap-1 text-[11px] font-bold animate-pulse">
                                        <span>Aktif</span>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-sm font-bold text-foreground group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">
                                        2. Penerbitan Surat & Izin Instansi
                                    </h3>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        Admin terbitkan nomor surat, cetak mandiri (A4), minta paraf Koordinator & TTD Dekan di TU Fakultas.
                                    </p>
                                </div>

                                <div class="space-y-1.5 pt-2 border-t text-[11px] text-muted-foreground">
                                    <div class="flex items-center gap-1.5">
                                        <Printer class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                        <span>Cetak Surat Pengantar & Form KP-A1</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <Building2 class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                        <span>Serahkan surat fisik ke perusahaan</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-2.5 border-t flex items-center justify-between text-xs font-semibold text-amber-600 dark:text-amber-400">
                                <span class="text-[11px] text-muted-foreground group-hover:text-foreground">Lihat Panduan</span>
                                <ChevronRight class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                            </div>
                        </div>

                        <!-- Decision Branch Node: Balasan Instansi -->
                        <div class="p-4 rounded-xl border-2 border-dashed border-amber-300 dark:border-amber-700/60 bg-amber-50/30 dark:bg-amber-950/15 flex flex-col justify-between">
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400 flex items-center gap-1.5">
                                        <HelpCircle class="w-3.5 h-3.5" />
                                        Titik Keputusan (Branch)
                                    </span>
                                    <Badge variant="outline" class="text-[10px] border-amber-300 text-amber-800 dark:text-amber-300">
                                        Balasan Instansi
                                    </Badge>
                                </div>

                                <h4 class="text-xs font-bold text-foreground">
                                    Konfirmasi Jawaban Perusahaan:
                                </h4>

                                <!-- Branch A: Ditolak -->
                                <div class="p-2.5 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900/60 text-[11px] space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-red-700 dark:text-red-400">
                                        <AlertCircle class="w-3.5 h-3.5 shrink-0" />
                                        <span>Jika DITOLAK Perusahaan</span>
                                    </div>
                                    <p class="text-[10px] text-red-600 dark:text-red-300 leading-tight">
                                        Laporkan balasan ditolak, lalu ajukan kembali instansi baru pada Form KP.
                                    </p>
                                </div>

                                <!-- Branch B: Diterima -->
                                <div class="p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 text-[11px] space-y-1">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-700 dark:text-emerald-400">
                                        <CheckCircle2 class="w-3.5 h-3.5 shrink-0" />
                                        <span>Jika DITERIMA Perusahaan</span>
                                    </div>
                                    <p class="text-[10px] text-emerald-600 dark:text-emerald-300 leading-tight">
                                        Unggah bukti balasan & tanggal aktual. Sistem otomatis mengaktifkan status KP & membuat kelompok bimbingan.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-3 pt-2 border-t border-amber-200 dark:border-amber-800/50">
                                <Link href="/mahasiswa/kp-pengajuan" class="w-full block">
                                    <Button variant="outline" size="sm" class="w-full h-7 text-[11px] justify-between cursor-pointer">
                                        <span>Lapor Balasan Instansi</span>
                                        <ArrowRight class="w-3 h-3" />
                                    </Button>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Flow Connector Arrow between rows -->
                    <div class="flex items-center justify-center gap-2 py-1 text-muted-foreground/70">
                        <div class="h-px flex-1 bg-border/60" />
                        <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-muted/60 text-[11px] font-semibold text-muted-foreground">
                            <span>Setelah Diterima Instansi</span>
                            <ArrowRight class="w-3.5 h-3.5 text-primary" />
                            <span>Memulai Bimbingan & Evaluasi</span>
                        </div>
                        <div class="h-px flex-1 bg-border/60" />
                    </div>

                    <!-- Bottom Row: Stage 3, Stage 4, Stage 5 -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6 items-stretch">
                        <!-- Step 3 Card -->
                        <div
                            @click="openDetailDialog(3)"
                            :class="[
                                'group relative p-4 rounded-xl border transition-all duration-200 cursor-pointer flex flex-col justify-between hover:shadow-md',
                                currentActiveStage === 3
                                    ? 'border-emerald-500 ring-2 ring-emerald-500/20 bg-emerald-50/40 dark:bg-emerald-950/20 shadow-sm'
                                    : currentActiveStage > 3
                                        ? 'border-emerald-300 dark:border-emerald-800/80 bg-emerald-50/40 dark:bg-emerald-950/20'
                                        : 'bg-card hover:border-border/80'
                            ]"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0">
                                            <BookOpen class="w-4 h-4" />
                                        </div>
                                        <Badge :variant="getStageStatusVariant(3)" class="text-[10px] font-bold">
                                            Tahap 03
                                        </Badge>
                                    </div>

                                    <div v-if="currentActiveStage > 3" class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1 text-[11px] font-bold">
                                        <Check class="w-4 h-4" />
                                        <span class="hidden sm:inline">Selesai</span>
                                    </div>
                                    <div v-else-if="currentActiveStage === 3" class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1 text-[11px] font-bold animate-pulse">
                                        <span>Aktif</span>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-sm font-bold text-foreground group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                                        3. Pelaksanaan & Bimbingan (Logbook)
                                    </h3>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        Melaksanakan KP di perusahaan, mencatat kegiatan harian/mingguan di Logbook, dan bimbingan bersama Dosen Pembimbing.
                                    </p>
                                </div>

                                <div class="space-y-1.5 pt-2 border-t text-[11px] text-muted-foreground">
                                    <div class="flex items-center gap-1.5">
                                        <BookOpen class="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                                        <span>Pengisian & approval logbook rutin</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <Briefcase class="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                                        <span>Penetapan Judul Proyek KP final</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-2.5 border-t flex items-center justify-between text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                <span class="text-[11px] text-muted-foreground group-hover:text-foreground">Lihat Panduan</span>
                                <ChevronRight class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                            </div>
                        </div>

                        <!-- Step 4 Card -->
                        <div
                            @click="openDetailDialog(4)"
                            :class="[
                                'group relative p-4 rounded-xl border transition-all duration-200 cursor-pointer flex flex-col justify-between hover:shadow-md',
                                currentActiveStage === 4
                                    ? 'border-indigo-500 ring-2 ring-indigo-500/20 bg-indigo-50/40 dark:bg-indigo-950/20 shadow-sm'
                                    : currentActiveStage > 4
                                        ? 'border-emerald-300 dark:border-emerald-800/80 bg-emerald-50/40 dark:bg-emerald-950/20'
                                        : 'bg-card hover:border-border/80'
                            ]"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xs shrink-0">
                                            <GraduationCap class="w-4 h-4" />
                                        </div>
                                        <Badge :variant="getStageStatusVariant(4)" class="text-[10px] font-bold">
                                            Tahap 04
                                        </Badge>
                                    </div>

                                    <div v-if="currentActiveStage > 4" class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1 text-[11px] font-bold">
                                        <Check class="w-4 h-4" />
                                        <span class="hidden sm:inline">Selesai</span>
                                    </div>
                                    <div v-else-if="currentActiveStage === 4" class="text-indigo-600 dark:text-indigo-400 flex items-center gap-1 text-[11px] font-bold animate-pulse">
                                        <span>Aktif</span>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-sm font-bold text-foreground group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                        4. Pendaftaran & Ujian KP (Sidang)
                                    </h3>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        Unggah draft naskah & berkas syarat ujian di Logbook, koordinator jadwalkan sidang, lalu ikuti ujian evaluasi.
                                    </p>
                                </div>

                                <div class="space-y-1.5 pt-2 border-t text-[11px] text-muted-foreground">
                                    <div class="flex items-center gap-1.5">
                                        <Calendar class="w-3.5 h-3.5 text-indigo-500 shrink-0" />
                                        <span>Jadwal & tim penguji diterbitkan</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <FileCheck class="w-3.5 h-3.5 text-indigo-500 shrink-0" />
                                        <span>Ujian sidang & berita acara nilai</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-2.5 border-t flex items-center justify-between text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                                <span class="text-[11px] text-muted-foreground group-hover:text-foreground">Lihat Panduan</span>
                                <ChevronRight class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                            </div>
                        </div>

                        <!-- Step 5 Card -->
                        <div
                            @click="openDetailDialog(5)"
                            :class="[
                                'group relative p-4 rounded-xl border transition-all duration-200 cursor-pointer flex flex-col justify-between hover:shadow-md',
                                currentActiveStage === 5
                                    ? 'border-teal-500 ring-2 ring-teal-500/20 bg-teal-50/40 dark:bg-teal-950/20 shadow-sm'
                                    : 'bg-card hover:border-border/80'
                            ]"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center font-bold text-xs shrink-0">
                                            <CheckCircle2 class="w-4 h-4" />
                                        </div>
                                        <Badge :variant="getStageStatusVariant(5)" class="text-[10px] font-bold">
                                            Tahap 05 (Selesai)
                                        </Badge>
                                    </div>

                                    <div v-if="summary?.detail?.dokumen_final_verified" class="text-teal-600 dark:text-teal-400 flex items-center gap-1 text-[11px] font-bold">
                                        <Check class="w-4 h-4" />
                                        <span>Lulus KP 🎉</span>
                                    </div>
                                    <div v-else-if="currentActiveStage === 5" class="text-teal-600 dark:text-teal-400 flex items-center gap-1 text-[11px] font-bold animate-pulse">
                                        <span>Aktif</span>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-sm font-bold text-foreground group-hover:text-teal-600 dark:group-hover:text-teal-400 transition-colors">
                                        5. Dokumen Final & Kelulusan KP
                                    </h3>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        Revisi laporan sesuai masukan penguji, unggah berkas final yang disahkan, validasi koordinator & penerbitan nilai akhir.
                                    </p>
                                </div>

                                <div class="space-y-1.5 pt-2 border-t text-[11px] text-muted-foreground">
                                    <div class="flex items-center gap-1.5">
                                        <FileCheck class="w-3.5 h-3.5 text-teal-500 shrink-0" />
                                        <span>Upload Laporan Final & Manuscript</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <Sparkles class="w-3.5 h-3.5 text-teal-500 shrink-0" />
                                        <span>Validasi akhir & bebas tanggungan</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-2.5 border-t flex items-center justify-between text-xs font-semibold text-teal-600 dark:text-teal-400">
                                <span class="text-[11px] text-muted-foreground group-hover:text-foreground">Lihat Panduan</span>
                                <ChevronRight class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- VIEW 2: STEP-BY-STEP DETAILED LIST VIEW -->
        <div v-else class="space-y-4">
            <div class="space-y-3">
                <div
                    v-for="stage in stages"
                    :key="stage.id"
                    :class="[
                        'p-5 rounded-xl border bg-card transition-all hover:border-primary/40 space-y-4',
                        stage.id === currentActiveStage
                            ? 'border-primary ring-1 ring-primary/20 shadow-xs'
                            : ''
                    ]"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start sm:items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold text-sm shrink-0">
                                <component :is="stage.icon" class="w-5 h-5" />
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <Badge :variant="getStageStatusVariant(stage.id)" class="text-[10px] font-bold">
                                        {{ stage.badge }}
                                    </Badge>
                                    <span class="text-xs text-muted-foreground font-medium">
                                        Status: {{ getStageStatusLabel(stage.id) }}
                                    </span>
                                </div>
                                <h3 class="text-base font-bold text-foreground mt-0.5">
                                    {{ stage.title }}
                                </h3>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-center">
                            <Button
                                variant="outline"
                                size="sm"
                                @click="openDetailDialog(stage.id)"
                                class="h-8 text-xs cursor-pointer"
                            >
                                <Info class="w-3.5 h-3.5 mr-1" />
                                <span>Rincian Panduan</span>
                            </Button>
                            <Link :href="stage.targetRoute">
                                <Button size="sm" class="h-8 text-xs cursor-pointer gap-1.5">
                                    <span>{{ stage.routeLabel }}</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Button>
                            </Link>
                        </div>
                    </div>

                    <!-- Checklist Box -->
                    <div class="p-3.5 rounded-lg bg-muted/40 dark:bg-slate-900/40 border border-border/60 space-y-2">
                        <span class="text-xs font-bold text-foreground block">
                            Daftar Tindakan Mahasiswa:
                        </span>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs text-muted-foreground">
                            <div
                                v-for="(item, idx) in stage.checklist"
                                :key="idx"
                                class="flex items-start gap-2"
                            >
                                <CheckCircle2 class="w-3.5 h-3.5 text-primary shrink-0 mt-0.5" />
                                <span class="leading-relaxed">{{ item }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Meta Tags: Documents & Actors -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-muted-foreground font-semibold text-[11px] mr-1">Dokumen:</span>
                            <span
                                v-for="(doc, dIdx) in stage.documents"
                                :key="dIdx"
                                class="px-2 py-0.5 rounded-md bg-muted text-[11px] text-foreground font-medium"
                            >
                                {{ doc }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-muted-foreground font-semibold text-[11px] mr-1">Pihak Terlibat:</span>
                            <span
                                v-for="(actor, aIdx) in stage.actors"
                                :key="aIdx"
                                class="px-2 py-0.5 rounded-md bg-primary/10 text-primary text-[11px] font-semibold"
                            >
                                {{ actor }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Access KP Feature Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
            <Link href="/mahasiswa/kp-pengajuan" class="block group">
                <div class="p-3 rounded-xl border bg-card hover:border-primary/40 transition-colors shadow-2xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <div class="p-1.5 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                            <FileText class="w-4 h-4" />
                        </div>
                        <ChevronRight class="w-3.5 h-3.5 text-muted-foreground group-hover:text-primary transition-transform group-hover:translate-x-0.5" />
                    </div>
                    <div>
                        <span class="text-xs font-bold text-foreground block group-hover:text-primary transition-colors">Pengajuan KP</span>
                        <span class="text-[10px] text-muted-foreground">Form & surat pengantar</span>
                    </div>
                </div>
            </Link>

            <Link href="/mahasiswa/logbook" class="block group">
                <div class="p-3 rounded-xl border bg-card hover:border-emerald-500/40 transition-colors shadow-2xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <div class="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                            <BookOpen class="w-4 h-4" />
                        </div>
                        <ChevronRight class="w-3.5 h-3.5 text-muted-foreground group-hover:text-emerald-500 transition-transform group-hover:translate-x-0.5" />
                    </div>
                    <div>
                        <span class="text-xs font-bold text-foreground block group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">Logbook Bimbingan</span>
                        <span class="text-[10px] text-muted-foreground">Catatan berkala & judul</span>
                    </div>
                </div>
            </Link>

            <Link href="/mahasiswa/jadwal-ujian" class="block group">
                <div class="p-3 rounded-xl border bg-card hover:border-indigo-500/40 transition-colors shadow-2xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <div class="p-1.5 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                            <GraduationCap class="w-4 h-4" />
                        </div>
                        <ChevronRight class="w-3.5 h-3.5 text-muted-foreground group-hover:text-indigo-500 transition-transform group-hover:translate-x-0.5" />
                    </div>
                    <div>
                        <span class="text-xs font-bold text-foreground block group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">Jadwal Ujian</span>
                        <span class="text-[10px] text-muted-foreground">Sidang evaluasi & penguji</span>
                    </div>
                </div>
            </Link>

            <Link href="/mahasiswa/dokumen-final" class="block group">
                <div class="p-3 rounded-xl border bg-card hover:border-teal-500/40 transition-colors shadow-2xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <div class="p-1.5 rounded-lg bg-teal-500/10 text-teal-600 dark:text-teal-400">
                            <CheckCircle2 class="w-4 h-4" />
                        </div>
                        <ChevronRight class="w-3.5 h-3.5 text-muted-foreground group-hover:text-teal-500 transition-transform group-hover:translate-x-0.5" />
                    </div>
                    <div>
                        <span class="text-xs font-bold text-foreground block group-hover:text-teal-600 dark:group-hover:text-teal-400 transition-colors">Dokumen Final</span>
                        <span class="text-[10px] text-muted-foreground">Upload naskah & kelulusan</span>
                    </div>
                </div>
            </Link>
        </div>

        <!-- Detail Modal Dialog for Stage Deep-Dive -->
        <Dialog :open="isDialogOpen" @update:open="(val) => isDialogOpen = val">
            <DialogContent class="max-w-2xl max-h-[90vh] overflow-y-auto p-0">
                <div class="p-6 space-y-5">
                    <!-- Dialog Header -->
                    <DialogHeader class="border-b pb-4 text-left">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold text-sm shrink-0">
                                <component :is="selectedStageData.icon" class="w-5 h-5" />
                            </div>
                            <div class="space-y-0.5">
                                <Badge variant="outline" class="text-[10px] font-bold">
                                    {{ selectedStageData.badge }}
                                </Badge>
                                <DialogTitle class="text-lg font-bold text-foreground">
                                    {{ selectedStageData.title }}
                                </DialogTitle>
                                <DialogDescription class="text-xs text-muted-foreground">
                                    {{ selectedStageData.subtitle }}
                                </DialogDescription>
                            </div>
                        </div>
                    </DialogHeader>

                    <!-- Checklist Tindakan -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-muted-foreground">
                            Langkah & Tindakan Mahasiswa:
                        </h4>
                        <div class="space-y-2">
                            <div
                                v-for="(checkItem, idx) in selectedStageData.checklist"
                                :key="idx"
                                class="flex items-start gap-2.5 p-2.5 rounded-lg bg-muted/40 text-xs text-foreground"
                            >
                                <span class="w-5 h-5 rounded-full bg-primary/10 text-primary font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">
                                    {{ idx + 1 }}
                                </span>
                                <span class="leading-relaxed">{{ checkItem }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Dokumen Terkait & Pihak Terlibat -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-lg border bg-card space-y-2">
                            <span class="font-bold text-foreground flex items-center gap-1.5">
                                <FileText class="w-3.5 h-3.5 text-primary" />
                                Dokumen & Berkas:
                            </span>
                            <ul class="space-y-1 text-muted-foreground text-[11px]">
                                <li v-for="(doc, dIdx) in selectedStageData.documents" :key="dIdx" class="flex items-center gap-1.5">
                                    <div class="w-1.5 h-1.5 rounded-full bg-primary" />
                                    <span>{{ doc }}</span>
                                </li>
                            </ul>
                        </div>

                        <div class="p-3.5 rounded-lg border bg-card space-y-2">
                            <span class="font-bold text-foreground flex items-center gap-1.5">
                                <Users class="w-3.5 h-3.5 text-primary" />
                                Pihak yang Terlibat:
                            </span>
                            <ul class="space-y-1 text-muted-foreground text-[11px]">
                                <li v-for="(actor, aIdx) in selectedStageData.actors" :key="aIdx" class="flex items-center gap-1.5">
                                    <div class="w-1.5 h-1.5 rounded-full bg-indigo-500" />
                                    <span>{{ actor }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Tips Penting Alert -->
                    <div class="p-3.5 rounded-xl border border-amber-200 bg-amber-50/70 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200 text-xs space-y-1">
                        <div class="flex items-center gap-1.5 font-bold">
                            <Sparkles class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" />
                            <span>Tips Penting untuk Mahasiswa:</span>
                        </div>
                        <p class="text-[11px] text-amber-800 dark:text-amber-300 leading-relaxed pl-5">
                            {{ selectedStageData.tips }}
                        </p>
                    </div>

                    <!-- Dialog Footer Action -->
                    <div class="flex items-center justify-end gap-2 pt-2 border-t">
                        <Button variant="outline" size="sm" @click="isDialogOpen = false" class="text-xs cursor-pointer">
                            Tutup
                        </Button>
                        <Link :href="selectedStageData.targetRoute" class="inline-block">
                            <Button size="sm" class="text-xs font-bold gap-1.5 cursor-pointer">
                                <span>{{ selectedStageData.routeLabel }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Button>
                        </Link>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
