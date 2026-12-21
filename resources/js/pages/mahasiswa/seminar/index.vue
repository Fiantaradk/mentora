<script setup lang="ts">
import { Head, useForm, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    GraduationCap,
    BookOpen,
    Send,
    ExternalLink,
    CheckCircle2,
    Clock,
    AlertTriangle,
    Info,
    UserCheck,
    FileText,
    Link2,
    XCircle,
    ShieldCheck,
    AlertCircle,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';
import SearchableSelect, { type OptionItem } from '@/components/SearchableSelect.vue';

interface DosenOption {
    id: number;
    name: string;
    npp_nim: string;
    label: string;
}

interface PeriodeInfo {
    id: number;
    tahun_ajaran: string;
    semester: string;
    label: string;
}

interface MatakuliahInfo {
    id: number;
    kode: string;
    nama: string;
}

interface SeminarItem {
    id: number;
    matakuliah_kode: string;
    matakuliah_nama: string;
    dosen_name: string;
    kelompok_nama: string;
    judul_seminar: string;
    link_seminar: string;
    status_publikasi: boolean;
    status_publikasi_label: string;
    created_at: string;
}

interface RequirementDetail {
    status: boolean;
    value: any;
    target: string;
    label: string;
    required?: boolean;
}

interface EligibilityInfo {
    is_eligible: boolean;
    academic_info: {
        semester: number;
        sks: number;
        ipk: number;
        lulus_statistika: boolean;
        ambil_metopel: boolean;
    } | null;
    requirements: {
        ipk: RequirementDetail;
        lulus_statistika: RequirementDetail;
        semester: RequirementDetail;
        ambil_metopel: RequirementDetail;
    };
    messages: string[];
}

const props = defineProps<{
    active_periode?: PeriodeInfo | null;
    matakuliah?: MatakuliahInfo | null;
    dosen_options?: DosenOption[];
    seminar_list?: SeminarItem[];
    has_registered?: boolean;
    eligibility?: EligibilityInfo | null;
}>();

const dosenOptions = computed<DosenOption[]>(() => props.dosen_options || []);
const dosenSelectOptions = computed<OptionItem[]>(() =>
    dosenOptions.value.map((dosen) => ({
        value: dosen.id,
        label: dosen.label || `${dosen.name} (${dosen.npp_nim})`,
    }))
);
const seminarList = computed<SeminarItem[]>(() => props.seminar_list || []);
const isEligible = computed<boolean>(() => props.eligibility?.is_eligible ?? false);

const form = useForm({
    dosen_id: '' as string | number,
    judul_seminar: '',
    link_seminar: '',
    status_publikasi: 0 as number | boolean,
});

function submitForm() {
    if (!isEligible.value) {
        toast.error('Anda tidak memenuhi persyaratan akademik untuk mendaftar seminar.');
        return;
    }

    form.post('/mahasiswa/seminar', {
        onSuccess: () => {
            form.reset();
            toast.success('Pendaftaran seminar publikasi berhasil diajukan! Data kelas dan logbook otomatis dibuat.');
        },
        onError: () => {
            toast.error('Gagal mengajukan seminar. Periksa inputan Anda.');
        },
    });
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Pengajuan Seminar', href: '/mahasiswa/seminar' },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Pengajuan Seminar Publikasi Ilmiah" />

    <div class="flex flex-col gap-4 mx-auto w-full max-w-6xl p-4 md:p-6">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b pb-3">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                        <GraduationCap class="w-5 h-5 text-primary" />
                        Pengajuan Seminar Publikasi Ilmiah
                    </h1>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                        Terbuka
                    </span>
                </div>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Pendaftaran seminar publikasi ilmiah. Kelas individu dan logbook bimbingan otomatis dibuat setelah mendaftar.
                </p>
            </div>

            <Button as-child size="sm" variant="secondary" class="h-8 text-xs gap-1.5 self-start sm:self-auto shrink-0">
                <Link href="/mahasiswa/logbook">
                    <BookOpen class="w-3.5 h-3.5 text-primary" />
                    <span>Buka Logbook</span>
                </Link>
            </Button>
        </div>

        <!-- Warning if no active period -->
        <div
            v-if="!active_periode"
            class="p-3 rounded-lg border border-amber-500/30 bg-amber-500/10 text-amber-800 dark:text-amber-200 text-xs flex items-center gap-2"
        >
            <AlertTriangle class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400" />
            <span>Tidak ada <strong>Periode Akademik Aktif</strong>. Pendaftaran seminar sementara dikunci.</span>
        </div>

        <!-- Main Form & Submitted History Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left Column: Registration Form -->
            <div class="lg:col-span-5 space-y-4">
                <div class="rounded-xl border border-border/70 bg-card text-card-foreground shadow-xs p-4 space-y-4">
                    <div class="border-b pb-2.5">
                        <h2 class="text-sm font-bold flex items-center gap-2 text-foreground">
                            <FileText class="w-4 h-4 text-primary" />
                            Form Pendaftaran Seminar
                        </h2>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            Isi detail publikasi ilmiah dan pilih dosen pembimbing.
                        </p>
                    </div>

                    <!-- Course & Period Badge Info -->
                    <div class="p-3 bg-muted/40 border border-border/60 rounded-lg text-xs space-y-1.5">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-muted-foreground">Mata Kuliah:</span>
                            <span class="font-bold text-primary font-mono">{{ matakuliah?.kode }}</span>
                        </div>
                        <div class="font-semibold text-foreground text-xs">
                            {{ matakuliah?.nama }}
                        </div>
                        <div class="flex items-center justify-between text-[11px] pt-1 border-t border-border/60">
                            <span class="text-muted-foreground">Periode Aktif:</span>
                            <span class="font-medium text-foreground">{{ active_periode?.label || '-' }}</span>
                        </div>
                    </div>

                    <!-- Notice if already registered (1-time limit) -->
                    <div
                        v-if="has_registered"
                        class="p-4 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs text-emerald-900 dark:text-emerald-200 space-y-2"
                    >
                        <div class="font-bold flex items-center gap-1.5 text-emerald-800 dark:text-emerald-300">
                            <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                            <span>Anda Sudah Terdaftar!</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            Pendaftaran Seminar Publikasi pada periode akademik ini hanya dapat dilakukan <strong>1 kali</strong>. Rincian pengajuan dan status bimbingan dapat Anda lihat pada kartu di sebelah kanan.
                        </p>
                        <Link
                            href="/mahasiswa/logbook"
                            class="inline-flex items-center gap-1 font-bold text-primary hover:underline text-[11px] pt-1"
                        >
                            <span>Buka Logbook Bimbingan →</span>
                        </Link>
                    </div>

                    <!-- Notice if NOT ELIGIBLE -->
                    <div
                        v-else-if="!isEligible"
                        class="p-4 rounded-lg bg-destructive/10 border border-destructive/20 text-xs text-destructive dark:text-red-300 space-y-1.5"
                    >
                        <div class="font-bold flex items-center gap-1.5">
                            <AlertCircle class="w-4 h-4 shrink-0 text-destructive" />
                            <span>Pendaftaran Dikunci</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            Anda belum memenuhi semua syarat akademik untuk mendaftar Seminar. Silakan lengkapi atau perbaiki syarat yang ditandai merah di atas.
                        </p>
                    </div>

                    <form v-else @submit.prevent="submitForm" class="space-y-4">
                        <!-- Select Dosen Pembimbing -->
                        <div class="space-y-1.5">
                            <Label for="dosen_id" class="text-xs font-semibold flex items-center gap-1">
                                <UserCheck class="w-3.5 h-3.5 text-primary" />
                                Dosen Pembimbing <span class="text-destructive">*</span>
                            </Label>
                            
                            <SearchableSelect
                                v-model="form.dosen_id"
                                :options="dosenSelectOptions"
                                placeholder="-- Pilih Dosen Pembimbing --"
                                :error="form.errors.dosen_id"
                                trigger-class="h-9 text-xs rounded-lg"
                            />
                            <span v-if="form.errors.dosen_id" class="text-[11px] text-destructive block">
                                {{ form.errors.dosen_id }}
                            </span>
                        </div>

                        <!-- Judul Seminar -->
                        <div class="space-y-1.5">
                            <Label for="judul_seminar" class="text-xs font-semibold">
                                Judul Seminar / Artikel Publikasi <span class="text-destructive">*</span>
                            </Label>
                            <textarea
                                id="judul_seminar"
                                v-model="form.judul_seminar"
                                rows="3"
                                placeholder="Contoh: Analisis Kinerja Algoritma Klasifikasi Pada Data..."
                                required
                                class="w-full p-2.5 text-xs rounded-lg border border-input bg-background focus:outline-none focus:ring-1 focus:ring-primary"
                            ></textarea>
                            <span v-if="form.errors.judul_seminar" class="text-[11px] text-destructive block">
                                {{ form.errors.judul_seminar }}
                            </span>
                        </div>

                        <!-- Link Seminar / Drive -->
                        <div class="space-y-1.5">
                            <Label for="link_seminar" class="text-xs font-semibold">
                                Link Dokumen / Publikasi <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="link_seminar"
                                v-model="form.link_seminar"
                                type="url"
                                placeholder="https://journal.uns.ac.id/... atau https://drive.google.com/..."
                                required
                                class="h-9 text-xs"
                            />
                            <span v-if="form.errors.link_seminar" class="text-[11px] text-destructive block">
                                {{ form.errors.link_seminar }}
                            </span>
                        </div>

                        <!-- Status Publikasi Radio -->
                        <div class="space-y-2">
                            <Label class="text-xs font-semibold">
                                Status Publikasi <span class="text-destructive">*</span>
                            </Label>
                            <div class="grid grid-cols-2 gap-3">
                                <label
                                    :class="[
                                        'flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition-all text-xs font-medium',
                                        Number(form.status_publikasi) === 1
                                            ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30 text-emerald-900 dark:text-emerald-200 font-bold shadow-xs'
                                            : 'border-input hover:bg-accent'
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        v-model="form.status_publikasi"
                                        :value="1"
                                        class="sr-only"
                                    />
                                    <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                                    <span>Sudah Dipublikasikan</span>
                                </label>

                                <label
                                    :class="[
                                        'flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition-all text-xs font-medium',
                                        Number(form.status_publikasi) === 0
                                            ? 'border-amber-500 bg-amber-50/50 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200 font-bold shadow-xs'
                                            : 'border-input hover:bg-accent'
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        v-model="form.status_publikasi"
                                        :value="0"
                                        class="sr-only"
                                    />
                                    <Clock class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" />
                                    <span>Belum Dipublikasikan</span>
                                </label>
                            </div>
                            <span v-if="form.errors.status_publikasi" class="text-[11px] text-destructive block">
                                {{ form.errors.status_publikasi }}
                            </span>
                        </div>

                        <Button
                            type="submit"
                            :disabled="form.processing || !active_periode"
                            class="w-full h-9 text-xs font-semibold cursor-pointer flex items-center justify-center gap-1.5"
                        >
                            <Send class="w-3.5 h-3.5" />
                            <span>{{ form.processing ? 'Memproses Pendaftaran...' : 'Daftar Seminar Publikasi' }}</span>
                        </Button>
                    </form>
                </div>
            </div>

            <!-- Right Column: Submitted Seminars History -->
            <div class="lg:col-span-7 space-y-4">
                <div class="rounded-xl border border-border/70 bg-card text-card-foreground shadow-xs p-4">
                    <div class="flex items-center justify-between border-b pb-2.5 mb-4">
                        <div>
                            <h2 class="text-sm font-bold flex items-center gap-2 text-foreground">
                                <GraduationCap class="w-4 h-4 text-primary" />
                                Riwayat Pendaftaran Seminar ({{ seminarList.length }})
                            </h2>
                            <p class="text-[11px] text-muted-foreground mt-0.5">
                                Daftar seminar publikasi ilmiah yang pernah didaftarkan.
                            </p>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div
                        v-if="seminarList.length === 0"
                        class="p-8 text-center border border-dashed rounded-lg bg-muted/20 my-2"
                    >
                        <GraduationCap class="w-8 h-8 text-muted-foreground mx-auto mb-2 opacity-50" />
                        <p class="text-xs font-semibold text-foreground">Belum Ada Pengajuan Seminar</p>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            Silakan isi form di samping untuk mengajukan Seminar dan Publikasi Ilmiah.
                        </p>
                    </div>

                    <!-- Seminar Items List -->
                    <div v-else class="space-y-3">
                        <div
                            v-for="item in seminarList"
                            :key="item.id"
                            class="p-4 border border-border/70 rounded-xl bg-card space-y-3 hover:border-primary/40 transition-colors"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 bg-primary/10 text-primary font-mono font-bold text-[11px] rounded">
                                        {{ item.matakuliah_kode }}
                                    </span>
                                    <span class="text-xs font-bold text-foreground">
                                        {{ item.matakuliah_nama }}
                                    </span>
                                </div>

                                <span
                                    v-if="item.status_publikasi"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 self-start sm:self-auto"
                                >
                                    <CheckCircle2 class="w-3 h-3" />
                                    <span>Sudah Dipublikasikan</span>
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 self-start sm:self-auto"
                                >
                                    <Clock class="w-3 h-3" />
                                    <span>Belum Dipublikasikan</span>
                                </span>
                            </div>

                            <div class="space-y-1.5 text-xs">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Judul Seminar:</span>
                                    <p class="font-bold text-foreground leading-snug">
                                        {{ item.judul_seminar }}
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1 text-[11px]">
                                    <div>
                                        <span class="text-muted-foreground">Dosen Pembimbing:</span>
                                        <span class="font-semibold block text-foreground">{{ item.dosen_name }}</span>
                                    </div>
                                    <div>
                                        <span class="text-muted-foreground">Kelompok Dibuat:</span>
                                        <span class="font-semibold block text-foreground">{{ item.kelompok_nama }}</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border/50">
                                    <a
                                        :href="item.link_seminar"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline bg-primary/5 px-2.5 py-1 rounded"
                                    >
                                        <Link2 class="w-3 h-3" />
                                        <span>Buka Link Dokumen Publikasi</span>
                                        <ExternalLink class="w-3 h-3" />
                                    </a>

                                    <span class="text-[10px] text-muted-foreground">
                                        Tgl Daftar: {{ item.created_at }}
                                    </span>
                                </div>

                                <!-- Info box linking to logbook -->
                                <div class="p-2.5 bg-blue-50/70 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-lg text-[11px] text-blue-900 dark:text-blue-200 flex items-center justify-between gap-2 mt-2">
                                    <div class="flex items-center gap-1.5">
                                        <Info class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0" />
                                        <span>Logbook bimbingan kelas ini otomatis aktif di menu logbook.</span>
                                    </div>
                                    <Link
                                        href="/mahasiswa/logbook"
                                        class="font-bold text-primary hover:underline shrink-0 text-[10px] uppercase"
                                    >
                                        Isi Logbook →
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
