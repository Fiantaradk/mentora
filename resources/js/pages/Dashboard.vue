<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    ArrowRight,
    BookOpen,
    Briefcase,
    Building2,
    Calendar,
    CheckCircle2,
    Clock,
    FileCheck,
    FileSignature,
    GraduationCap,
    School,
    ShieldCheck,
    UserCheck,
    Users,
} from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

const props = defineProps<{
    kp_summary?: any;
    academic_stats?: any;
    role_stats?: {
        metrics?: Array<{
            label: string;
            value: number | string;
            subtext: string;
            icon: string;
            color: string;
        }>;
        recent_submissions?: any[];
        recent_queue?: any[];
        managed_prodi_names?: string;
    };
    active_periode?: { id: number; label: string } | null;
    pengumuman_kelas?: any;
    panduan_akademik?: any;
    announcements?: any;
    system_features?: any;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const activeRoleName = computed(() => (page.props.auth as any)?.active_role?.name?.toLowerCase());
const activeRoleTitle = computed(() => (page.props.auth as any)?.active_role?.name || 'Pengguna');
const userRolesCount = computed(() => ((page.props.auth as any)?.user?.roles?.length || 1));
const capabilities = computed<Record<string, boolean>>(() => ((page.props.auth as any)?.capabilities || {}));

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

// Helper for dynamic icon component
const getMetricIcon = (iconName: string) => {
    switch (iconName) {
        case 'Briefcase': return Briefcase;
        case 'FileSignature': return FileSignature;
        case 'FileCheck': return FileCheck;
        case 'Building2': return Building2;
        case 'Clock': return Clock;
        case 'CheckCircle2': return CheckCircle2;
        case 'Calendar': return Calendar;
        case 'Users': return Users;
        case 'UserCheck': return UserCheck;
        case 'BookOpen': return BookOpen;
        case 'School': return School;
        default: return Briefcase;
    }
};

const getColorClasses = (color: string) => {
    switch (color) {
        case 'blue':
            return {
                bg: 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                text: 'text-blue-600 dark:text-blue-400',
            };
        case 'amber':
            return {
                bg: 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                text: 'text-amber-600 dark:text-amber-400',
            };
        case 'emerald':
            return {
                bg: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                text: 'text-emerald-600 dark:text-emerald-400',
            };
        case 'purple':
            return {
                bg: 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
                text: 'text-purple-600 dark:text-purple-400',
            };
        default:
            return {
                bg: 'bg-muted text-muted-foreground border-border',
                text: 'text-muted-foreground',
            };
    }
};
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-6 p-4 md:p-6 max-w-6xl mx-auto w-full">
        <!-- Header Summary Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl bg-card border border-border/70 shadow-xs">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Selamat Datang, {{ user?.name }}
                        </h1>
                        <Badge variant="outline" class="font-semibold text-xs capitalize bg-primary/10 text-primary border-primary/20">
                            {{ activeRoleTitle }}
                        </Badge>
                    </div>
                    <p class="text-xs text-muted-foreground mt-1 flex flex-wrap items-center gap-2">
                        <span v-if="role_stats?.managed_prodi_names">
                            Lingkup: <b class="text-foreground">{{ role_stats.managed_prodi_names }}</b>
                        </span>
                        <span v-else>
                            Sistem Informasi Akademik Kerja Praktik & Tugas Akhir
                        </span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <div v-if="active_periode" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-muted/60 border border-border/50 text-xs">
                        <Calendar class="w-3.5 h-3.5 text-muted-foreground" />
                        <span class="font-medium text-foreground">{{ active_periode.label }}</span>
                    </div>

                    <Link v-if="userRolesCount > 1" href="/pilih-role">
                        <Button variant="outline" size="sm" class="h-8 text-xs gap-1.5">
                            <ShieldCheck class="w-3.5 h-3.5" />
                            Ganti Peran
                        </Button>
                    </Link>
                </div>
            </div>

            <!-- KPI Metric Cards Grid -->
            <div v-if="role_stats?.metrics && role_stats.metrics.length > 0" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="(metric, idx) in role_stats.metrics"
                    :key="idx"
                    class="p-4 rounded-xl border border-border/60 bg-card shadow-xs flex flex-col justify-between hover:border-border transition-colors"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-muted-foreground line-clamp-1">{{ metric.label }}</span>
                        <div :class="['p-2 rounded-lg border shrink-0', getColorClasses(metric.color).bg]">
                            <component :is="getMetricIcon(metric.icon)" class="w-4 h-4" />
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline justify-between">
                        <span class="text-2xl font-bold tracking-tight text-foreground font-mono">
                            {{ metric.value }}
                        </span>
                        <span class="text-[11px] font-medium text-muted-foreground">
                            {{ metric.subtext }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Operational Shortcuts Toolbar -->
            <div class="rounded-xl border border-border/60 bg-card p-4 shadow-xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-3">
                    Akses Cepat Menu Kerja
                </div>

                <!-- Shortcuts for Super Admin -->
                <div v-if="activeRoleName === 'super admin'" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <Link href="/prodi">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Building2 class="w-4 h-4 text-primary" />
                            <span>Program Studi & Pejabat</span>
                        </Button>
                    </Link>
                    <Link href="/user">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Users class="w-4 h-4 text-purple-600" />
                            <span>Manajemen User</span>
                        </Button>
                    </Link>
                    <Link href="/penerbitan-surat">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <FileSignature class="w-4 h-4 text-amber-600" />
                            <span>Penerbitan Surat</span>
                        </Button>
                    </Link>
                    <Link href="/verifikasi-berkas">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <FileCheck class="w-4 h-4 text-emerald-600" />
                            <span>Verifikasi Berkas Sidang</span>
                        </Button>
                    </Link>
                </div>

                <!-- Shortcuts for Admin (Sekretariat/TU) -->
                <div v-else-if="activeRoleName === 'admin'" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <Link href="/penerbitan-surat">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <FileSignature class="w-4 h-4 text-amber-600" />
                            <span>Penerbitan Nomor Surat</span>
                        </Button>
                    </Link>
                    <Link href="/verifikasi-berkas">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <FileCheck class="w-4 h-4 text-emerald-600" />
                            <span>Verifikasi Berkas Ujian</span>
                        </Button>
                    </Link>
                    <Link href="/admin/rekap-jadwal">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Calendar class="w-4 h-4 text-blue-600" />
                            <span>Rekap Jadwal Sidang</span>
                        </Button>
                    </Link>
                </div>

                <!-- Shortcuts for Koordinator -->
                <div v-else-if="activeRoleName === 'koordinator'" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <Link v-if="capabilities.is_koordinator_kp" href="/koordinator/verifikasi-pengajuan?tab=kp">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Briefcase class="w-4 h-4 text-blue-600" />
                            <span>Verifikasi Pengajuan KP</span>
                        </Button>
                    </Link>
                    <Link v-if="capabilities.is_koordinator_mbkm" href="/koordinator/verifikasi-pengajuan?tab=mbkm">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <GraduationCap class="w-4 h-4 text-emerald-600" />
                            <span>Verifikasi MBKM</span>
                        </Button>
                    </Link>
                    <Link v-if="capabilities.can_access_matakuliah" href="/matakuliah">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <BookOpen class="w-4 h-4 text-indigo-600" />
                            <span>Master Matakuliah</span>
                        </Button>
                    </Link>
                    <Link href="/koordinator/ujian">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Calendar class="w-4 h-4 text-purple-600" />
                            <span>Penjadwalan Ujian</span>
                        </Button>
                    </Link>
                    <Link href="/kelas">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <School class="w-4 h-4 text-amber-600" />
                            <span>Data Kelas & Mahasiswa</span>
                        </Button>
                    </Link>
                </div>

                <!-- Shortcuts for Dosen -->
                <div v-else-if="activeRoleName === 'dosen'" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <Link href="/dosen/logbook-review">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <BookOpen class="w-4 h-4 text-amber-600" />
                            <span>Review Logbook</span>
                        </Button>
                    </Link>
                    <Link href="/dosen/verifikasi-perwalian">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <UserCheck class="w-4 h-4 text-emerald-600" />
                            <span>Persetujuan Perwalian</span>
                        </Button>
                    </Link>
                    <Link href="/dosen/kelompok">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Users class="w-4 h-4 text-blue-600" />
                            <span>Kelompok Bimbingan</span>
                        </Button>
                    </Link>
                    <Link href="/dosen/ujian">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Calendar class="w-4 h-4 text-purple-600" />
                            <span>Penilaian Sidang</span>
                        </Button>
                    </Link>
                </div>

                <!-- Shortcuts for Mahasiswa -->
                <div v-else-if="activeRoleName === 'mahasiswa'" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <Link href="/mahasiswa/kp-pengajuan">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Briefcase class="w-4 h-4 text-blue-600" />
                            <span>Pengajuan KP</span>
                        </Button>
                    </Link>
                    <Link v-if="capabilities.can_access_mbkm !== false" href="/mahasiswa/mbkm-pengajuan">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <GraduationCap class="w-4 h-4 text-emerald-600" />
                            <span>Pengajuan MBKM</span>
                        </Button>
                    </Link>
                    <Link v-else href="/mahasiswa/jadwal-ujian">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <Calendar class="w-4 h-4 text-emerald-600" />
                            <span>Jadwal Ujian</span>
                        </Button>
                    </Link>
                    <Link href="/mahasiswa/logbook">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <BookOpen class="w-4 h-4 text-amber-600" />
                            <span>Logbook Bimbingan</span>
                        </Button>
                    </Link>
                    <Link href="/mahasiswa/dokumen-final">
                        <Button variant="outline" size="sm" class="w-full justify-start text-xs h-9 gap-2">
                            <FileCheck class="w-4 h-4 text-purple-600" />
                            <span>Upload Dokumen Final</span>
                        </Button>
                    </Link>
                </div>
            </div>

            <!-- Mahasiswa Status Card -->
            <div
                v-if="activeRoleName === 'mahasiswa' && kp_summary"
                class="rounded-xl border border-border/70 bg-card overflow-hidden shadow-xs"
            >
                <div class="px-5 py-3.5 border-b border-border/60 flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-bold text-foreground">
                            Status Kerja Praktik Anda
                        </h2>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            {{ kp_summary.status_description }}
                        </p>
                    </div>

                    <Link
                        :href="kp_summary.action_url || '/mahasiswa/kp-pengajuan'"
                        class="text-xs font-semibold text-primary hover:underline flex items-center gap-1 shrink-0"
                    >
                        <span>{{ kp_summary.action_label || 'Buka Pengajuan KP' }}</span>
                        <ArrowRight class="w-3 h-3" />
                    </Link>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 p-5 text-xs">
                    <div class="space-y-1">
                        <div class="text-[11px] font-medium text-muted-foreground uppercase">Tahap & Status</div>
                        <div>
                            <Badge variant="outline" class="font-semibold text-[11px] bg-primary/10 text-primary border-primary/20">
                                {{ kp_summary.status_badge }}
                            </Badge>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="text-[11px] font-medium text-muted-foreground uppercase">Instansi / Perusahaan</div>
                        <div class="font-semibold text-foreground">
                            {{ kp_summary.detail?.nama_perusahaan || 'Belum dipilih' }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="text-[11px] font-medium text-muted-foreground uppercase">Dosen Pembimbing / Wali</div>
                        <div class="font-semibold text-foreground">
                            {{ kp_summary.detail?.pembimbing || kp_summary.detail?.dosen_wali || '-' }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="text-[11px] font-medium text-muted-foreground uppercase">Nomor Surat / Jadwal Ujian</div>
                        <div class="font-semibold text-foreground font-mono">
                            {{ kp_summary.detail?.tanggal_ujian ? `Sidang: ${kp_summary.detail.tanggal_ujian}` : (kp_summary.detail?.nomor_surat || '-') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actionable Queue Mini-Table (Tindakan Terkini) -->
            <div
                v-if="(role_stats?.recent_submissions?.length || 0) > 0 || (role_stats?.recent_queue?.length || 0) > 0"
                class="rounded-xl border border-border/70 bg-card overflow-hidden shadow-xs"
            >
                <div class="px-5 py-3.5 border-b border-border/60 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-foreground">
                            {{ activeRoleName === 'koordinator' ? 'Antrean Menunggu Persetujuan Anda' : 'Pengajuan Terbaru Masuk' }}
                        </h2>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Daftar berkas mahasiswa yang memerlukan penanganan terdekat.
                        </p>
                    </div>

                    <Link
                        :href="activeRoleName === 'koordinator' ? '/koordinator/verifikasi-pengajuan?tab=kp' : '/penerbitan-surat'"
                        class="text-xs font-semibold text-primary hover:underline flex items-center gap-1"
                    >
                        <span>Lihat Semua</span>
                        <ArrowRight class="w-3 h-3" />
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-muted/40 text-muted-foreground font-semibold uppercase text-[10px] border-b border-border/50">
                            <tr>
                                <th scope="col" class="px-5 py-3">Mahasiswa</th>
                                <th scope="col" class="px-5 py-3">Program Studi</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3">Waktu Masuk</th>
                                <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/50">
                            <tr
                                v-for="item in (role_stats?.recent_queue || role_stats?.recent_submissions || [])"
                                :key="item.id"
                                class="hover:bg-muted/20 transition-colors"
                            >
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <div class="font-semibold text-foreground text-xs">{{ item.student_name }}</div>
                                    <div class="text-[10px] text-muted-foreground font-mono">NIM: {{ item.student_nim }}</div>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <Badge variant="outline" class="text-[10px] font-medium bg-background">
                                        {{ item.prodi_kode }} - {{ item.prodi }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-500/10 text-amber-700 dark:text-amber-400">
                                        {{ item.status.replace(/_/g, ' ') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                    {{ item.created_at }}
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <Link
                                        :href="activeRoleName === 'koordinator' ? '/koordinator/verifikasi-pengajuan?tab=kp' : '/penerbitan-surat'"
                                    >
                                        <Button variant="ghost" size="sm" class="h-7 text-xs px-2 text-primary hover:underline">
                                            Periksa
                                        </Button>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
    </div>
</template>
