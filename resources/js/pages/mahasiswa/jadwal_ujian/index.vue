<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Calendar, Clock, MapPin, Users, BookOpen, Upload, FileText } from '@lucide/vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

interface TimPengujiItem {
    dosen_id: number;
    name: string;
    npp_nim: string;
    peran: string;
}

interface ScheduleItem {
    id: number;
    kelompok_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    judul_proyek: string;
    tanggal_ujian: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    ketua_penguji_name: string;
    tim_penguji: TimPengujiItem[];
    catatan_final?: string | null;
}

const props = defineProps<{
    schedules: ScheduleItem[];
}>();

function formatTanggalIndo(dateStr: string | null | undefined): string {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) return dateStr;
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(date);
}

function getRoleLabel(roleStr: string): string {
    const role = (roleStr || '').toLowerCase().trim();
    if (role === 'ketua') return 'Ketua Penguji';
    if (role === 'penguji 1') return 'Penguji 1';
    if (role === 'penguji 2') return 'Penguji 2';
    if (role === 'pembimbing') return 'Pembimbing';
    return roleStr;
}
</script>

<template>
    <Head title="Jadwal Ujian" />

    <div class="space-y-4 p-4 md:p-6 mx-auto w-full max-w-6xl">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b pb-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <Calendar class="h-5 w-5 text-primary" />
                    Jadwal Ujian Mahasiswa
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Informasi pelaksanaan ujian, ruangan, dan tim dosen penguji.
                </p>
            </div>
            <div>
                <Button as-child variant="default" size="sm" class="h-8 text-xs gap-1.5">
                    <Link href="/mahasiswa/dokumen-final">
                        <Upload class="h-3.5 w-3.5" />
                        Upload Dokumen Final
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Schedules Grid / List -->
        <div v-if="props.schedules && props.schedules.length > 0" class="grid grid-cols-1 gap-4">
            <Card v-for="item in props.schedules" :key="item.id" class="border border-border/70 shadow-xs hover:border-primary/40 transition-colors">
                <CardHeader class="border-b bg-muted/30 pb-3">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
                        <div>
                            <Badge variant="outline" class="mb-1.5 bg-primary/10 text-primary border-primary/20 text-[10px]">
                                {{ item.matakuliah_nama }}
                            </Badge>
                            <CardTitle class="text-base font-bold text-foreground">
                                {{ item.nama_kelompok }}
                            </CardTitle>
                            <CardDescription class="text-xs text-muted-foreground mt-0.5 flex items-center gap-1">
                                <BookOpen class="h-3.5 w-3.5 shrink-0" />
                                "{{ item.judul_proyek }}"
                            </CardDescription>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="pt-4 space-y-4 text-sm">
                    <!-- Date, Time, Room Row -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-muted/20 p-3 rounded-lg border border-border/50 text-xs">
                        <div class="flex items-center gap-2">
                            <Calendar class="h-4 w-4 text-primary shrink-0" />
                            <div>
                                <span class="text-muted-foreground block text-[10px]">Hari / Tanggal</span>
                                <span class="font-semibold">{{ formatTanggalIndo(item.tanggal_ujian) }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Clock class="h-4 w-4 text-primary shrink-0" />
                            <div>
                                <span class="text-muted-foreground block text-[10px]">Waktu Ujian</span>
                                <span class="font-semibold font-mono">{{ item.jam_mulai?.substring(0, 5) }} - {{ item.jam_selesai?.substring(0, 5) }} WIB</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <MapPin class="h-4 w-4 text-primary shrink-0" />
                            <div>
                                <span class="text-muted-foreground block text-[10px]">Ruangan Ujian</span>
                                <span class="font-semibold">{{ item.ruang }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tim Penguji -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                            <Users class="h-3.5 w-3.5 text-primary" />
                            Tim Dosen Penguji
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                            <div
                                v-for="(tp, idx) in item.tim_penguji"
                                :key="idx"
                                class="p-2.5 rounded-md border border-border/60 bg-background flex flex-col justify-between"
                            >
                                <div>
                                    <Badge variant="secondary" class="text-[10px] uppercase mb-1">
                                        {{ getRoleLabel(tp.peran) }}
                                    </Badge>
                                    <div class="font-semibold text-xs text-foreground">{{ tp.name }}</div>
                                    <div class="text-[10px] text-muted-foreground font-mono">{{ tp.npp_nim }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Final / Tambahan -->
                    <div v-if="item.catatan_final" class="p-3 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 rounded-md text-xs text-amber-900 dark:text-amber-200">
                        <span class="font-bold block mb-0.5">Catatan Ujian:</span>
                        <p class="italic">{{ item.catatan_final }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Empty State -->
        <div v-else class="flex flex-col items-center justify-center p-12 bg-card rounded-xl border text-center">
            <FileText class="h-12 w-12 text-muted-foreground mb-3 opacity-40" />
            <h3 class="text-base font-semibold text-foreground">Belum Ada Jadwal Ujian</h3>
            <p class="text-xs text-muted-foreground max-w-sm mt-1">
                Jadwal ujian Anda belum diterbitkan oleh koordinator. Harap cek kembali secara berkala.
            </p>
        </div>
    </div>
</template>
