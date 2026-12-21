<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    GraduationCap,
    Clock,
    MapPin,
    Calendar,
    CheckCircle2,
    Lock,
    Unlock,
    Users,
    ChevronRight,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';

interface TimPengujiItem {
    dosen_id: number;
    name: string;
    peran: string;
    has_submitted: boolean;
}

interface ScheduleItem {
    id: number;
    kelompok_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    judul_proyek: string;
    anggota_str: string;
    is_ketua: boolean;
    ketua_penguji_name: string;
    tim_penguji: TimPengujiItem[];
    tanggal_ujian: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    status_final: string;
    catatan_final?: string | null;
    decided_at?: string | null;
    is_effective_locked: boolean;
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
                    { title: 'Penilaian Ujian', href: '/dosen/ujian' },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Penilaian Ujian Dosen" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                <GraduationCap class="w-5 h-5 text-primary" />
                Penilaian Ujian Final / KP / MBKM
            </h1>
            <p class="text-xs text-muted-foreground mt-0.5">
                Daftar sesi ujian yang menugaskan Anda sebagai Ketua Penguji atau Anggota Penguji.
            </p>
        </div>

        <div v-if="props.schedules.length === 0" class="rounded-xl border border-dashed bg-card p-12 text-center text-muted-foreground">
            <GraduationCap class="w-12 h-12 text-muted-foreground/30 mx-auto mb-3" />
            <p class="font-semibold text-foreground text-sm">Belum ada tugas penguji ujian</p>
            <p class="text-xs text-muted-foreground mt-1">Sesi ujian akan muncul setelah dijadwalkan oleh Koordinator.</p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
                v-for="s in props.schedules"
                :key="s.id"
                class="rounded-xl border border-border/70 bg-card p-4 shadow-xs flex flex-col justify-between transition-all hover:border-primary/50 hover:shadow-sm"
            >
                <div class="space-y-3">
                    <div class="flex justify-between items-start gap-2 border-b pb-2.5">
                        <div>
                            <span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded bg-primary/10 text-primary border border-primary/20 mb-1">
                                {{ s.matakuliah_nama }}
                            </span>
                            <h2 class="font-bold text-foreground text-sm leading-tight">{{ s.nama_kelompok }}</h2>
                        </div>

                        <span
                            class="text-[10px] font-bold px-2.5 py-0.5 rounded-full border whitespace-nowrap"
                            :class="s.is_ketua ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20' : 'bg-muted text-muted-foreground border-border'"
                        >
                            {{ s.is_ketua ? 'Ketua Penguji' : 'Anggota Penguji' }}
                        </span>
                    </div>

                    <div class="text-xs">
                        <span class="text-muted-foreground font-medium">Judul Proyek:</span>
                        <p class="font-semibold text-foreground line-clamp-2 mt-0.5">{{ s.judul_proyek }}</p>
                    </div>

                    <div class="text-xs">
                        <span class="text-muted-foreground font-medium">Anggota Mahasiswa:</span>
                        <p class="font-medium text-foreground mt-0.5 leading-relaxed">{{ s.anggota_str }}</p>
                    </div>

                    <div class="pt-2 border-t text-xs space-y-2">
                        <div class="p-2.5 rounded-lg bg-muted/40 border border-border/60 space-y-1">
                            <div class="font-semibold text-foreground flex items-center justify-between text-xs">
                                <span>{{ s.tanggal_ujian }}</span>
                                <span class="text-muted-foreground font-mono">Ruang {{ s.ruang }}</span>
                            </div>
                            <div class="text-muted-foreground text-[11px]">
                                {{ s.jam_mulai }} - {{ s.jam_selesai }} WIB
                            </div>
                        </div>

                        <div>
                            <span class="text-muted-foreground font-medium text-[11px] block mb-1">Status Pengisian Penguji:</span>
                            <div class="flex flex-wrap gap-1">
                                <span
                                    v-for="tp in s.tim_penguji"
                                    :key="tp.dosen_id"
                                    class="inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-md border"
                                    :class="tp.has_submitted ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20 font-medium' : 'bg-muted text-muted-foreground border-border'"
                                >
                                    <CheckCircle2 v-if="tp.has_submitted" class="w-3 h-3 text-emerald-600 dark:text-emerald-400" />
                                    <Clock v-else class="w-3 h-3 text-muted-foreground" />
                                    <span>{{ tp.name }} ({{ tp.has_submitted ? 'Sudah Input' : 'Belum Input' }})</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t">
                    <Link
                        :href="`/dosen/ujian/${s.id}`"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg bg-primary hover:bg-primary/90 text-primary-foreground transition-colors cursor-pointer shadow-xs"
                    >
                        <span>Input Penilaian Ujian</span>
                        <ChevronRight class="w-3.5 h-3.5" />
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
