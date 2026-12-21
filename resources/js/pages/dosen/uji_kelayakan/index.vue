<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ShieldCheck,
    CheckCircle2,
    XCircle,
    Users,
    Clock,
    UserCheck,
    MapPin,
    Calendar,
    ExternalLink,
    Lock,
    Unlock,
    ArrowRight,
    FileCheck,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/AppLayout.vue';

interface ScheduleItem {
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
    decided_at?: string | null;
    is_effective_locked: boolean;
    can_edit_self: boolean;
    submitted_examiners_count: number;
    total_examiners_count: number;
}

const props = defineProps<{
    schedules: ScheduleItem[];
}>();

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
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Daftar Penugasan Uji Kelayakan" />

    <div class="flex flex-col gap-5 p-4 md:p-6 mx-auto w-full">
        <!-- Header -->
        <div class="border-b pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <ShieldCheck class="h-6 w-6 text-primary shrink-0" />
                    <span>Daftar Penugasan Uji Kelayakan</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Pilih kelompok mahasiswa di bawah ini untuk memulai evaluasi komponen dan menginput nilai Uji Kelayakan.
                </p>
            </div>
            <div class="text-xs font-semibold text-muted-foreground bg-muted/50 px-3 py-1.5 rounded-lg border border-border shrink-0 self-start sm:self-auto">
                Total Penugasan: <span class="text-foreground font-bold">{{ props.schedules.length }} Kelompok</span>
            </div>
        </div>

        <!-- Empty State -->
        <div
            v-if="props.schedules.length === 0"
            class="rounded-xl border-2 border-dashed bg-card p-12 text-center text-muted-foreground shadow-2xs"
        >
            <ShieldCheck class="w-12 h-12 text-muted-foreground/30 mx-auto mb-3" />
            <p class="text-base font-semibold text-foreground">Belum Ada Penugasan Uji Kelayakan</p>
            <p class="text-xs text-muted-foreground mt-1 max-w-md mx-auto">
                Daftar kelompok mahasiswa akan tampil di sini setelah Anda dijadwalkan sebagai Penguji oleh Koordinator.
            </p>
        </div>

        <!-- Schedules Grid List -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <div
                v-for="s in props.schedules"
                :key="s.id"
                class="rounded-xl border bg-card p-5 shadow-xs flex flex-col justify-between transition-all hover:border-primary/50 hover:shadow-md space-y-4"
            >
                <div class="space-y-3">
                    <!-- Top Info Header -->
                    <div class="flex justify-between items-start gap-2 border-b pb-3">
                        <div>
                            <span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded bg-primary/10 text-primary border border-primary/20 mb-1">
                                {{ s.matakuliah_nama }}
                            </span>
                            <h2 class="font-bold text-foreground text-base leading-tight">{{ s.nama_kelompok }}</h2>
                        </div>

                        <Badge
                            v-if="s.is_ketua"
                            variant="outline"
                            class="text-xs px-2.5 py-0.5 rounded-full bg-amber-500/10 text-amber-700 dark:text-amber-400 font-bold border-amber-500/30 shrink-0"
                        >
                            <UserCheck class="w-3.5 h-3.5 mr-1" />
                            Ketua Penguji
                        </Badge>
                        <Badge
                            v-else
                            variant="outline"
                            class="text-xs px-2.5 py-0.5 rounded-full bg-slate-500/10 text-slate-700 dark:text-slate-300 font-medium shrink-0"
                        >
                            Anggota
                        </Badge>
                    </div>

                    <!-- Judul Proyek -->
                    <div class="text-xs">
                        <span class="text-muted-foreground font-medium">Judul Proyek:</span>
                        <p class="font-semibold text-foreground line-clamp-2 mt-0.5">{{ s.judul_proyek }}</p>
                    </div>

                    <!-- Anggota Mahasiswa -->
                    <div class="text-xs space-y-1">
                        <span class="text-muted-foreground font-medium">Anggota Mahasiswa:</span>
                        <p class="text-foreground/90 bg-muted/30 p-2 rounded-md border text-[11px] leading-relaxed">
                            {{ s.anggota_str }}
                        </p>
                    </div>

                    <!-- Details Pill Box -->
                    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-900/60 border text-xs space-y-2">
                        <div class="flex items-center justify-between font-medium">
                            <span class="flex items-center gap-1.5 text-foreground">
                                <Calendar class="w-3.5 h-3.5 text-primary" /> {{ s.tanggal_uji }}
                            </span>
                            <span class="flex items-center gap-1.5 text-foreground">
                                <MapPin class="w-3.5 h-3.5 text-primary" /> {{ s.ruang }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-muted-foreground pt-1 border-t">
                            <span class="flex items-center gap-1">
                                <Clock class="w-3.5 h-3.5 text-primary" /> {{ s.jam_mulai }} - {{ s.jam_selesai }} WIB
                            </span>

                            <!-- Lock Badge -->
                            <span v-if="s.is_effective_locked" class="font-bold text-rose-600 dark:text-rose-400 flex items-center gap-1">
                                <Lock class="w-3 h-3" /> Terkunci
                            </span>
                            <span v-else class="font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                                <Unlock class="w-3 h-3" /> Pengisian Terbuka
                            </span>
                        </div>
                    </div>

                    <!-- Progress & Drive Link -->
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
                        <div class="text-muted-foreground text-[11px]">
                            Progres Nilai:
                            <span class="font-bold text-foreground">
                                {{ s.submitted_examiners_count }}/{{ s.total_examiners_count }} Dosen
                            </span>
                        </div>

                        <a
                            v-if="s.link_berkas"
                            :href="s.link_berkas"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline"
                        >
                            <ExternalLink class="w-3.5 h-3.5" />
                            <span>Drive Berkas</span>
                        </a>
                    </div>
                </div>

                <!-- Footer Action Button -->
                <div class="pt-3 border-t flex items-center justify-between gap-2">
                    <div>
                        <Badge v-if="s.status_final === 'layak'" class="bg-emerald-600 text-white font-bold text-[10px]">
                            LAYAK
                        </Badge>
                        <Badge v-else-if="s.status_final === 'revisi'" class="bg-amber-600 text-white font-bold text-[10px]">
                            PERLU REVISI
                        </Badge>
                        <Badge v-else-if="s.status_final === 'tidak_layak'" class="bg-rose-600 text-white font-bold text-[10px]">
                            TIDAK LAYAK
                        </Badge>
                        <Badge v-else variant="outline" class="text-[10px] text-blue-600 border-blue-300">
                            BELUM ADA KEPUTUSAN
                        </Badge>
                    </div>

                    <Link :href="`/dosen/uji-kelayakan/${s.id}`">
                        <Button size="sm" class="gap-1.5 text-xs font-bold cursor-pointer">
                            <span>Buka Form Evaluasi</span>
                            <ArrowRight class="w-3.5 h-3.5" />
                        </Button>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
