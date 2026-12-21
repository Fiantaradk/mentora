<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    ShieldCheck,
    CheckCircle2,
    XCircle,
    MinusCircle,
    Clock,
    MapPin,
    Calendar,
    UserCheck,
    AlertTriangle,
    Star,
    FileText,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Badge } from '@/components/ui/badge';

interface DosenEval {
    dosen_name: string;
    hasil_penilaian: 'M' | 'BM' | 'TR' | null;
    is_layak: boolean;
    catatan?: string | null;
}

interface SubBreakdown {
    id: number;
    sub_komponen: string;
    is_kritis: boolean;
    urutan?: number;
    evaluasi_dosen: DosenEval[];
}

interface ComponentBreakdown {
    id: number;
    komponen: string;
    urutan: number;
    subs: SubBreakdown[];
}

interface TimPengujiItem {
    name: string;
    peran: string;
}

interface AnggotaItem {
    name: string;
    nim: string;
}

interface ScheduleItem {
    id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    matakuliah_kode: string;
    judul_proyek: string;
    anggota: AnggotaItem[];
    ketua_penguji_name: string;
    tim_penguji: TimPengujiItem[];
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
    komponen_breakdown: ComponentBreakdown[];
}

const props = defineProps<{
    has_komponen_kelayakan?: boolean;
    schedules: ScheduleItem[];
}>();

function formatStatus(status: string) {
    switch (status) {
        case 'go':
            return { label: 'GO - LAYAK KE CAPSTONE II', color: 'emerald' };
        case 'go_with_correction':
            return { label: 'GO WITH CORRECTION (REVISI MINOR)', color: 'teal' };
        case 'hold':
            return { label: 'HOLD (ITEM WAJIB BELUM TERPENUHI)', color: 'amber' };
        case 'redesign':
            return { label: 'REDESIGN (PERUBAHAN SUBSTANSIAL)', color: 'rose' };
        case 'redefine_project':
            return { label: 'REDEFINE PROJECT (RUMUSKAN ULANG)', color: 'red' };
        case 'layak':
            return { label: 'LAYAK (FINAL DESIGN APPROVED)', color: 'emerald' };
        case 'layak_revisi_minor':
            return { label: 'LAYAK DENGAN REVISI MINOR', color: 'teal' };
        case 'revisi':
            return { label: 'REVISI MAYOR', color: 'amber' };
        case 'tidak_layak':
            return { label: 'BELUM LAYAK', color: 'rose' };
        default:
            return { label: status.toUpperCase(), color: 'slate' };
    }
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    {
                        title: 'Uji Kelayakan',
                        href: '/mahasiswa/uji-kelayakan',
                    },
                ],
            },
            () => page,
        ),
});
</script>

<template>

    <Head title="Uji Kelayakan Mahasiswa" />

    <div class="flex flex-col gap-4 p-4 md:p-6 mx-auto w-full">
        <div class="border-b pb-3">
            <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                <ShieldCheck class="h-5 w-5 text-primary" />
                <span>Uji Kelayakan Proyek</span>
            </h1>
            <p class="text-xs text-muted-foreground mt-0.5">
                Informasi jadwal Uji Kelayakan dan hasil evaluasi checklist kelayakan per sub komponen oleh Tim Penguji.
            </p>
        </div>

        <div v-if="props.has_komponen_kelayakan === false"
            class="rounded-xl border border-border/70 bg-card p-10 text-center text-muted-foreground shadow-xs">
            <ShieldCheck class="w-10 h-10 text-primary/60 mx-auto mb-3" />
            <p class="font-bold text-foreground text-sm">Tidak Ada Tahap Uji Kelayakan</p>
            <p class="text-xs text-muted-foreground mt-1 max-w-md mx-auto">
                Mata kuliah yang Anda ambil tidak membutuhkan tahap Uji Kelayakan. Setelah berkas ujian Anda
                diverifikasi oleh Admin, Anda dapat langsung melanjutkan ke proses ujian berikutnya.
            </p>
        </div>

        <div v-else-if="props.schedules.length === 0"
            class="rounded-xl border border-dashed bg-card p-10 text-center text-muted-foreground">
            <ShieldCheck class="w-10 h-10 text-muted-foreground/40 mx-auto mb-3" />
            <p class="font-semibold text-foreground text-sm">Belum ada jadwal Uji Kelayakan</p>
            <p class="text-xs text-muted-foreground mt-1">Uji Kelayakan akan dijadwalkan oleh Koordinator setelah berkas
                verifikasi dinyatakan lengkap.</p>
        </div>

        <div v-else class="space-y-4">
            <div v-for="s in props.schedules" :key="s.id"
                class="rounded-xl border border-border/70 bg-card p-4 sm:p-5 shadow-xs space-y-4">
                <!-- Header Status & Course -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b pb-4">
                    <div>
                        <div
                            class="inline-block text-xs font-bold px-2.5 py-0.5 rounded bg-primary/10 text-primary border border-primary/20 mb-1">
                            {{ s.matakuliah_kode }} - {{ s.matakuliah_nama }}
                        </div>
                        <h2 class="text-lg font-bold text-foreground">{{ s.nama_kelompok }}</h2>
                        <p class="text-xs text-muted-foreground mt-0.5">Judul Proyek: {{ s.judul_proyek }}</p>
                    </div>

                    <!-- Status Final Badge -->
                    <div>
                        <div v-if="s.status_final !== 'scheduled'"
                            class="flex items-center gap-2 px-3.5 py-2 rounded-xl border font-bold text-xs" :class="['go', 'layak', 'layak_revisi_minor', 'go_with_correction'].includes(s.status_final)
                                    ? 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950 dark:text-emerald-200'
                                    : ['hold', 'revisi'].includes(s.status_final)
                                        ? 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950 dark:text-amber-200'
                                        : 'bg-rose-100 text-rose-900 border-rose-300 dark:bg-rose-950 dark:text-rose-200'
                                ">
                            <CheckCircle2
                                v-if="['go', 'layak', 'layak_revisi_minor', 'go_with_correction'].includes(s.status_final)"
                                class="w-4 h-4 text-emerald-600" />
                            <AlertTriangle v-else-if="['hold', 'revisi'].includes(s.status_final)"
                                class="w-4 h-4 text-amber-600" />
                            <XCircle v-else class="w-4 h-4 text-rose-600" />
                            <span>{{ formatStatus(s.status_final).label }}</span>
                        </div>
                        <div v-else
                            class="flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 text-slate-800 border border-slate-300 font-semibold text-xs">
                            <Clock class="w-4 h-4 text-slate-500" />
                            <span>TERJADWAL (BELUM DIUJI)</span>
                        </div>
                    </div>
                </div>

                <!-- Schedule Details & Tim Penguji -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-muted/30 p-4 rounded-xl border">
                    <div class="space-y-1.5 text-xs">
                        <div class="font-bold uppercase text-muted-foreground text-[10px]">Detail Pelaksanaan</div>
                        <div class="flex items-center gap-2 text-foreground font-medium">
                            <Calendar class="w-4 h-4 text-primary" /> {{ s.tanggal_uji }}
                        </div>
                        <div class="flex items-center gap-2 text-foreground font-medium">
                            <Clock class="w-4 h-4 text-primary" /> {{ s.jam_mulai }} - {{ s.jam_selesai }} WIB
                        </div>
                        <div class="flex items-center gap-2 text-foreground font-medium">
                            <MapPin class="w-4 h-4 text-primary" /> Ruang: {{ s.ruang }}
                        </div>
                    </div>

                    <div class="space-y-1.5 text-xs">
                        <div class="font-bold uppercase text-muted-foreground text-[10px]">Tim Penguji</div>
                        <div class="flex flex-wrap gap-1.5">
                            <span v-for="tp in s.tim_penguji" :key="tp.name"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs border bg-background"
                                :class="tp.peran === 'ketua' ? 'border-primary/40 font-bold text-foreground' : 'text-muted-foreground'">
                                <span v-if="tp.peran === 'ketua'" class="text-primary">Ketua:</span>
                                <span v-else>Penguji:</span>
                                {{ tp.name }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Notes, Revisi Wajib & Deadlines from Ketua Penguji -->
                <div v-if="s.catatan_final || s.revisi_wajib" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div v-if="s.catatan_final"
                        class="p-3.5 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 rounded-xl space-y-1">
                        <div
                            class="font-bold text-amber-900 dark:text-amber-300 uppercase flex items-center gap-1.5 text-[11px]">
                            <UserCheck class="w-3.5 h-3.5" /> Catatan Umum Ketua Penguji:
                        </div>
                        <p class="text-foreground whitespace-pre-line leading-relaxed">{{ s.catatan_final }}</p>
                    </div>

                    <div v-if="s.revisi_wajib"
                        class="p-3.5 bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/50 rounded-xl space-y-1">
                        <div
                            class="font-bold text-rose-900 dark:text-rose-300 uppercase flex items-center gap-1.5 text-[11px]">
                            <FileText class="w-3.5 h-3.5" /> Revisi Wajib:
                        </div>
                        <p class="text-foreground whitespace-pre-line leading-relaxed">{{ s.revisi_wajib }}</p>
                        <div v-if="s.batas_penyelesaian" class="pt-1 text-[11px] text-muted-foreground font-semibold">
                            Batas Penyelesaian: {{ s.batas_penyelesaian }}
                        </div>
                    </div>
                </div>

                <!-- Component & Sub Component Breakdown Section -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-foreground">
                            Checklist Evaluasi per Grup & Sub Komponen
                        </h3>
                    </div>

                    <div class="space-y-4">
                        <div v-for="(grp, gIdx) in s.komponen_breakdown" :key="grp.id"
                            class="border border-border/70 rounded-xl bg-background overflow-hidden shadow-xs">
                            <div class="p-3 bg-muted/40 border-b font-bold text-xs flex items-center gap-2">
                                <span
                                    class="w-5 h-5 rounded bg-primary text-primary-foreground flex items-center justify-center font-bold text-[11px]">
                                    {{ gIdx + 1 }}
                                </span>
                                <span>{{ grp.komponen }}</span>
                            </div>

                            <div class="divide-y text-xs">
                                <div v-for="(sub, sIdx) in grp.subs" :key="sub.id"
                                    class="p-3 hover:bg-muted/10 transition-colors space-y-1.5">
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                        <div class="flex items-start gap-1.5 flex-1">
                                            <span class="text-muted-foreground font-mono text-[11px]">{{ sIdx + 1
                                                }}.</span>
                                            <div>
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span v-if="sub.is_kritis"
                                                        class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border border-amber-300">
                                                        <Star class="w-2.5 h-2.5 fill-amber-500 text-amber-500" />
                                                        ★ Kritis
                                                    </span>
                                                    <span class="font-medium text-foreground">
                                                        {{ sub.sub_komponen }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Evaluation per Dosen -->
                                        <div class="flex flex-wrap items-center gap-2 self-start">
                                            <div v-if="sub.evaluasi_dosen.length === 0"
                                                class="text-muted-foreground italic text-[11px]">
                                                Belum dinilai
                                            </div>
                                            <div v-for="ev in sub.evaluasi_dosen" :key="ev.dosen_name"
                                                class="flex items-center gap-1.5">
                                                <span class="text-[11px] text-muted-foreground">{{ ev.dosen_name
                                                    }}:</span>
                                                <span v-if="ev.hasil_penilaian === 'M'"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300">
                                                    <CheckCircle2 class="w-3 h-3" /> M (Memenuhi)
                                                </span>
                                                <span v-else-if="ev.hasil_penilaian === 'BM'"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 border border-rose-300">
                                                    <XCircle class="w-3 h-3" /> BM (Belum Memenuhi)
                                                </span>
                                                <span v-else-if="ev.hasil_penilaian === 'TR'"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-300">
                                                    <MinusCircle class="w-3 h-3" /> TR (Tidak Relevan)
                                                </span>
                                                <span v-else class="text-muted-foreground text-[10px] italic">
                                                    -
                                                </span>

                                                <span v-if="ev.catatan"
                                                    class="text-[11px] text-muted-foreground italic">
                                                    "{{ ev.catatan }}"
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-if="s.komponen_breakdown.length === 0"
                            class="text-center p-6 text-muted-foreground text-xs italic">
                            Belum ada rincian komponen kelayakan.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
