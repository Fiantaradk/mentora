<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    BookOpen,
    Building2,
    Calendar,
    Check,
    Download,
    ExternalLink,
    Printer,
    Send,
    Upload,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import SearchableSelect from '@/components/SearchableSelect.vue';
import type { OptionItem as SearchableOptionItem } from '@/components/SearchableSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';

interface PeriodeOption {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active: boolean;
    label: string;
}

interface StudentInfo {
    nim: string;
    nama: string;
    prodi: string;
}

interface OptionItem {
    id: number;
    name?: string;
    npp_nim?: string;
    label?: string;
    nama_perusahaan?: string;
    alamat?: string;
}

interface MbkmHistoryItem {
    id: number;
    nim: string;
    nama: string;
    prodi: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    dosen_wali_name: string;
    pembimbing_name: string;
    link_berkas_gdrive: string | null;
    nomor_surat: string | null;
    tanggal_penerbitan_surat: string | null;
    tanggal_penerbitan_surat_raw: string | null;
    notified_at: string | null;
    status: string;
    status_label: string;
    status_diterima_perusahaan: string | null;
    tanggal_lapor: string | null;
    tanggal_mulai_aktual: string | null;
    tanggal_mulai_aktual_raw: string | null;
    tanggal_selesai_aktual: string | null;
    tanggal_selesai_aktual_raw: string | null;
    bukti_balasan_perusahaan: string | null;
    catatan_dosen_wali: string | null;
    catatan_koordinator: string | null;
    periode_label: string;
    kelompok_id: number | null;
    created_at: string;
}

interface TemplateFileItem {
    code?: string;
    name: string;
    description?: string;
    filename: string;
    url: string;
}

const props = defineProps<{
    student_info: StudentInfo;
    active_periode: { id: number; label: string } | null;
    periode_options?: PeriodeOption[];
    dosen_options: OptionItem[];
    lokasi_kp_options: OptionItem[];
    mbkm_history: MbkmHistoryItem[];
    has_active_submission: boolean;
    template_files?: TemplateFileItem[];
}>();

const periodeOptions = computed<PeriodeOption[]>(() => props.periode_options || []);

const lokasiKpSelectOptions = computed<SearchableOptionItem[]>(() =>
    (props.lokasi_kp_options || []).map((l) => ({
        value: l.id,
        label: `${l.nama_perusahaan || ''} (${l.alamat || ''})`,
    })),
);

const dosenSelectOptions = computed<SearchableOptionItem[]>(() =>
    (props.dosen_options || []).map((d) => ({
        value: d.id,
        label: d.label || d.name || String(d.id),
    })),
);

const approvedItem = computed(() => {
    return props.mbkm_history.find((item) =>
        [
            'DISETUJUI_DOSEN_WALI',
            'MENUNGGU_KOORDINATOR',
            'MENUNGGU_SEKERTARIAT',
            'ONPROCESS',
            'SURAT_DITERBITKAN',
            'MENUNGGU_BALASAN_PERUSAHAAN',
            'AKTIF',
            'DISETUJUI',
        ].includes(item.status),
    );
});

const isDosenWaliApproved = computed(() => Boolean(approvedItem.value));

const hasDriveLink = computed(() => Boolean(approvedItem.value?.link_berkas_gdrive));

const isKoordinatorApproved = computed(() =>
    Boolean(
        approvedItem.value &&
            [
                'MENUNGGU_SEKERTARIAT',
                'ONPROCESS',
                'SURAT_DITERBITKAN',
                'MENUNGGU_BALASAN_PERUSAHAAN',
                'AKTIF',
                'SELESAI',
                'DISETUJUI',
            ].includes(approvedItem.value.status),
    ),
);

const isLetterIssued = computed(() =>
    Boolean(
        approvedItem.value &&
            ['SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN', 'AKTIF', 'SELESAI'].includes(
                approvedItem.value.status,
            ),
    ),
);

const isMbkmActive = computed(() =>
    Boolean(approvedItem.value && ['AKTIF', 'SELESAI'].includes(approvedItem.value.status)),
);

const hasBalasanProof = computed(() => Boolean(approvedItem.value?.bukti_balasan_perusahaan));

const showDriveUploadButton = computed(() => Boolean(approvedItem.value && !hasDriveLink.value));

const showBalasanButton = computed(() =>
    Boolean(
        approvedItem.value &&
            (['SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN'].includes(approvedItem.value.status) ||
                (isMbkmActive.value && !hasBalasanProof.value)),
    ),
);

const defaultActiveStep = computed<number>(() => {
    const status = approvedItem.value?.status || '';

    if (status === 'DISETUJUI_DOSEN_WALI' && !hasDriveLink.value) {
        return 2;
    }

    if (status === 'MENUNGGU_KOORDINATOR') {
        return 3;
    }

    if (['MENUNGGU_SEKERTARIAT', 'ONPROCESS', 'SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN'].includes(status)) {
        return 4;
    }

    if (isMbkmActive.value) {
        return 5;
    }

    return 2;
});

const selectedStep = ref<number>(defaultActiveStep.value);

watch(defaultActiveStep, (next) => {
    selectedStep.value = next;
});

type StepState = 'done' | 'current' | 'waiting' | 'locked';

const stepStatuses = computed<{
    step1: StepState;
    step2: StepState;
    step3: StepState;
    step4: StepState;
    step5: StepState;
}>(() => {
    const status = approvedItem.value?.status || '';

    const step1: StepState = hasDriveLink.value ? 'done' : 'current';
    const step2: StepState = hasDriveLink.value ? 'done' : 'current';

    let step3: StepState = 'locked';

    if (isKoordinatorApproved.value) {
        step3 = 'done';
    } else if (status === 'MENUNGGU_KOORDINATOR') {
        step3 = 'waiting';
    }

    let step4: StepState = 'locked';

    if (isMbkmActive.value) {
        step4 = 'done';
    } else if (isLetterIssued.value) {
        step4 = 'current';
    } else if (['MENUNGGU_SEKERTARIAT', 'ONPROCESS'].includes(status)) {
        step4 = 'waiting';
    }

    let step5: StepState = 'locked';

    if (isMbkmActive.value) {
        step5 = 'done';
    } else if (isLetterIssued.value) {
        step5 = 'current';
    }

    return { step1, step2, step3, step4, step5 };
});

function getStepIndicatorClass(state: StepState): string {
    switch (state) {
        case 'done':
            return 'border-emerald-600 bg-emerald-600 text-white';
        case 'current':
            return 'border-foreground bg-foreground text-background';
        case 'waiting':
            return 'border-amber-500 bg-amber-500/15 text-amber-700 dark:text-amber-300';
        default:
            return 'border-border bg-background text-muted-foreground';
    }
}

const stepperPoints = computed(() => [
    { number: 1, title: 'Siapkan Berkas', state: stepStatuses.value.step1 },
    { number: 2, title: 'Unggah Drive', state: stepStatuses.value.step2 },
    { number: 3, title: 'Verifikasi Koor', state: stepStatuses.value.step3 },
    { number: 4, title: 'Surat Pengantar', state: stepStatuses.value.step4 },
    { number: 5, title: 'Balasan & Logbook', state: stepStatuses.value.step5 },
]);

const form = useForm({
    lokasi_kp_option: 'existing',
    lokasi_kp_id: '',
    new_nama_perusahaan: '',
    new_alamat_perusahaan: '',
    dosen_wali_id: '',
    periode_id: props.active_periode?.id || (periodeOptions.value[0]?.id ?? ''),
});

const showTemplateModal = ref(false);
const mbkmTemplates = computed(() => props.template_files || []);
const form01Template = computed(
    () =>
        mbkmTemplates.value.find(
            (t) =>
                t.filename === 'Formulir_Rekognisi_Magang_Berdampak.pdf' ||
                t.code === 'Form MBKM 01',
        ) ?? null,
);
const form11Template = computed(
    () =>
        mbkmTemplates.value.find(
            (t) =>
                t.filename === 'Formulir_Magang_Berdampak_UDINUS.pdf' ||
                t.code === 'Form MBKM 11',
        ) ?? null,
);

const selectedItemForDrive = ref<MbkmHistoryItem | null>(null);
const driveForm = useForm({
    link_berkas_gdrive: '',
});

const isBalasanModalOpen = ref(false);
const selectedItemForBalasan = ref<MbkmHistoryItem | null>(null);
const balasanForm = useForm({
    status_diterima_perusahaan: 'DITERIMA',
    tanggal_mulai_aktual: '',
    tanggal_selesai_aktual: '',
    bukti_balasan: null as File | null,
});

function submitPengajuan() {
    form.post('/mahasiswa/mbkm-pengajuan', {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Pengajuan MBKM berhasil dikirimkan ke Dosen Wali.');
            form.reset('new_nama_perusahaan', 'new_alamat_perusahaan');
            form.periode_id = props.active_periode?.id || (periodeOptions.value[0]?.id ?? '');
        },
        onError: () => {
            toast.error('Gagal mengirimkan pengajuan. Periksa kembali isian form.');
        },
    });
}

function openDriveModal(item: MbkmHistoryItem) {
    selectedItemForDrive.value = item;
    driveForm.link_berkas_gdrive = item.link_berkas_gdrive || '';
}

function submitDriveLink(itemId: number) {
    driveForm.post(`/mahasiswa/mbkm-pengajuan/${itemId}/upload-link`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Tautan Google Drive berhasil disimpan dan dikirim ke Koordinator.');
            selectedItemForDrive.value = null;
        },
        onError: () => {
            toast.error('Gagal menyimpan tautan. Pastikan format URL valid.');
        },
    });
}

function openBalasanModal(item: MbkmHistoryItem) {
    selectedItemForBalasan.value = item;
    balasanForm.status_diterima_perusahaan = item.status_diterima_perusahaan || 'DITERIMA';
    balasanForm.tanggal_mulai_aktual = item.tanggal_mulai_aktual_raw || '';
    balasanForm.tanggal_selesai_aktual = item.tanggal_selesai_aktual_raw || '';
    balasanForm.bukti_balasan = null;
    isBalasanModalOpen.value = true;
}

function closeBalasanModal() {
    isBalasanModalOpen.value = false;
    selectedItemForBalasan.value = null;
    balasanForm.reset();
}

function submitBalasan() {
    if (!selectedItemForBalasan.value) {
        return;
    }

    balasanForm.post(`/mahasiswa/mbkm-pengajuan/${selectedItemForBalasan.value.id}/verifikasi-balasan`, {
        preserveScroll: true,
        onSuccess: () => {
            closeBalasanModal();
            toast.success('Status balasan perusahaan berhasil disimpan.');
        },
        onError: () => {
            toast.error('Gagal menyimpan status balasan. Periksa kembali isian form.');
        },
    });
}

function getStatusBadgeClass(status: string) {
    switch (status) {
        case 'MENUNGGU_DOSEN_WALI':
        case 'MENUNGGU_SEKERTARIAT':
            return 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60';
        case 'DISETUJUI_DOSEN_WALI':
        case 'ONPROCESS':
        case 'MENUNGGU_KOORDINATOR':
            return 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700';
        case 'SURAT_DITERBITKAN':
        case 'MENUNGGU_BALASAN_PERUSAHAAN':
        case 'AKTIF':
        case 'DISETUJUI':
            return 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60';
        case 'DITOLAK':
            return 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60';
        default:
            return 'bg-muted text-muted-foreground border-border';
    }
}

function getStatusLabel(status: string) {
    switch (status) {
        case 'MENUNGGU_DOSEN_WALI':
            return 'Menunggu Dosen Wali';
        case 'DISETUJUI_DOSEN_WALI':
            return 'Disetujui Dosen Wali';
        case 'MENUNGGU_KOORDINATOR':
            return 'Menunggu Koordinator';
        case 'MENUNGGU_SEKERTARIAT':
            return 'Menunggu No. Surat';
        case 'ONPROCESS':
            return 'Penerbitan Surat';
        case 'SURAT_DITERBITKAN':
        case 'MENUNGGU_BALASAN_PERUSAHAAN':
            return 'Surat Terbit';
        case 'AKTIF':
            return 'Aktif Magang';
        case 'DISETUJUI':
            return 'Disetujui';
        case 'DITOLAK':
            return 'Ditolak';
        default:
            return status.replace(/_/g, ' ');
    }
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Pengajuan MBKM', href: '/mahasiswa/mbkm-pengajuan' },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Pengajuan MBKM" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
        <!-- Header Halaman -->
        <div class="flex flex-col justify-between gap-3 border-b border-border pb-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-foreground">
                    Pengajuan Magang MBKM
                </h1>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Pengajuan permohonan, kelengkapan berkas Drive, pencetakan surat pengantar, dan konfirmasi balasan.
                </p>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="showTemplateModal = true"
                    class="h-8 gap-1.5 text-xs cursor-pointer"
                >
                    <Download class="h-3.5 w-3.5" />
                    <span>Template Berkas</span>
                </Button>
                <Button as-child size="sm" variant="outline" class="h-8 gap-1.5 text-xs">
                    <Link href="/mahasiswa/logbook">
                        <BookOpen class="h-3.5 w-3.5" />
                        <span>Logbook</span>
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Status ketika masih menunggu persetujuan Dosen Wali -->
        <div
            v-if="!isDosenWaliApproved && has_active_submission"
            class="rounded-lg border border-border bg-muted/40 px-4 py-3 text-xs text-foreground"
        >
            <p class="font-medium">Menunggu persetujuan Dosen Wali</p>
            <p class="mt-0.5 text-muted-foreground">
                Pengajuan MBKM Anda sudah terkirim ke Dosen Wali. Setelah disetujui, tahapan unggah berkas Google Drive akan muncul di halaman ini.
            </p>
        </div>

        <!-- Branch A: Form Pengajuan Baru (sebelum ACC Dosen Wali) -->
        <Card v-if="!isDosenWaliApproved" class="border-border shadow-none">
            <CardHeader class="border-b border-border pb-4">
                <CardTitle class="text-base font-semibold">Form Pengajuan MBKM</CardTitle>
                <CardDescription class="text-xs">
                    Pilih lokasi magang, periode akademik, dan Dosen Wali Anda.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-5">
                <form @submit.prevent="submitPengajuan" class="space-y-5">
                    <dl class="grid grid-cols-1 gap-3 rounded-lg border border-border bg-muted/30 p-3.5 text-xs sm:grid-cols-3">
                        <div>
                            <dt class="text-[11px] text-muted-foreground">NIM</dt>
                            <dd class="mt-0.5 font-mono font-semibold text-foreground">{{ student_info.nim || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] text-muted-foreground">Nama Mahasiswa</dt>
                            <dd class="mt-0.5 font-semibold text-foreground">{{ student_info.nama || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] text-muted-foreground">Program Studi</dt>
                            <dd class="mt-0.5 font-medium text-foreground">{{ student_info.prodi }}</dd>
                        </div>
                    </dl>

                    <div class="space-y-2.5">
                        <Label class="text-xs font-medium">
                            Lokasi Magang MBKM <span class="text-destructive">*</span>
                        </Label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <label
                                :class="[
                                    'flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2 text-xs font-medium transition-colors',
                                    form.lokasi_kp_option === 'existing'
                                        ? 'border-foreground bg-muted/60 text-foreground font-semibold'
                                        : 'border-input text-muted-foreground hover:bg-muted/30',
                                ]"
                            >
                                <input type="radio" v-model="form.lokasi_kp_option" value="existing" class="sr-only" />
                                <span>Pilih dari daftar</span>
                            </label>

                            <label
                                :class="[
                                    'flex cursor-pointer items-center justify-center rounded-lg border px-3 py-2 text-xs font-medium transition-colors',
                                    form.lokasi_kp_option === 'new'
                                        ? 'border-foreground bg-muted/60 text-foreground font-semibold'
                                        : 'border-input text-muted-foreground hover:bg-muted/30',
                                ]"
                            >
                                <input type="radio" v-model="form.lokasi_kp_option" value="new" class="sr-only" />
                                <span>Tambah perusahaan baru</span>
                            </label>
                        </div>

                        <div v-if="form.lokasi_kp_option === 'existing'" class="space-y-1">
                            <SearchableSelect
                                v-model="form.lokasi_kp_id"
                                :options="lokasiKpSelectOptions"
                                placeholder="-- Pilih Perusahaan / Instansi --"
                                :error="form.errors.lokasi_kp_id"
                                trigger-class="h-9 text-xs rounded-lg"
                            />
                            <p v-if="form.errors.lokasi_kp_id" class="text-xs text-destructive">
                                {{ form.errors.lokasi_kp_id }}
                            </p>
                        </div>

                        <div v-else class="space-y-3 rounded-lg border border-border bg-muted/20 p-3.5">
                            <div class="space-y-1">
                                <Label for="new_nama_perusahaan" class="text-xs font-medium">Nama Perusahaan / Instansi</Label>
                                <Input
                                    id="new_nama_perusahaan"
                                    v-model="form.new_nama_perusahaan"
                                    placeholder="Contoh: PT Telkom Indonesia Tbk"
                                    class="text-xs"
                                />
                                <p v-if="form.errors.new_nama_perusahaan" class="text-xs text-destructive">
                                    {{ form.errors.new_nama_perusahaan }}
                                </p>
                            </div>
                            <div class="space-y-1">
                                <Label for="new_alamat_perusahaan" class="text-xs font-medium">Alamat Lengkap</Label>
                                <textarea
                                    id="new_alamat_perusahaan"
                                    v-model="form.new_alamat_perusahaan"
                                    placeholder="Jl. Pahlawan No. 1, Semarang"
                                    class="flex min-h-[70px] w-full rounded-md border border-input bg-background px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-ring"
                                />
                                <p v-if="form.errors.new_alamat_perusahaan" class="text-xs text-destructive">
                                    {{ form.errors.new_alamat_perusahaan }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="periode_id" class="text-xs font-medium">
                                Periode Akademik <span class="text-destructive">*</span>
                            </Label>
                            <select
                                id="periode_id"
                                v-model="form.periode_id"
                                required
                                class="h-9 w-full rounded-lg border border-input bg-background px-3 text-xs focus:outline-none focus:ring-1 focus:ring-ring"
                            >
                                <option value="" disabled>-- Pilih Periode Akademik --</option>
                                <option v-for="period in periodeOptions" :key="period.id" :value="period.id">
                                    {{ period.label }}
                                </option>
                            </select>
                            <p v-if="form.errors.periode_id" class="text-xs text-destructive">
                                {{ form.errors.periode_id }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label class="text-xs font-medium">
                                Dosen Wali <span class="text-destructive">*</span>
                            </Label>
                            <SearchableSelect
                                v-model="form.dosen_wali_id"
                                :options="dosenSelectOptions"
                                placeholder="-- Pilih Dosen Wali --"
                                :error="form.errors.dosen_wali_id"
                                trigger-class="h-9 text-xs rounded-lg"
                            />
                            <p v-if="form.errors.dosen_wali_id" class="text-xs text-destructive">
                                {{ form.errors.dosen_wali_id }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-1">
                        <Button
                            type="submit"
                            :disabled="form.processing || has_active_submission"
                            class="h-9 w-full gap-2 text-xs font-semibold cursor-pointer"
                        >
                            <Send class="h-3.5 w-3.5" />
                            <span>Kirim Pengajuan MBKM</span>
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <!-- Branch B: Tahapan Lanjutan Setelah ACC Dosen Wali -->
        <Card v-else-if="approvedItem" class="border-border shadow-none">
            <CardHeader class="border-b border-border pb-4">
                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-start">
                    <div>
                        <CardTitle class="text-base font-semibold text-foreground">
                            {{ approvedItem.nama_perusahaan }}
                        </CardTitle>
                        <CardDescription class="mt-0.5 text-xs">
                            {{ approvedItem.periode_label }} · Dosen Wali: {{ approvedItem.dosen_wali_name }}
                            <template v-if="approvedItem.pembimbing_name !== '-'">
                                · Pembimbing: {{ approvedItem.pembimbing_name }}
                            </template>
                        </CardDescription>
                    </div>
                    <Badge variant="outline" :class="getStatusBadgeClass(approvedItem.status)" class="self-start text-[11px]">
                        {{ getStatusLabel(approvedItem.status) }}
                    </Badge>
                </div>
            </CardHeader>

            <CardContent class="p-0">
                <!-- Horizontal Connected Stepper -->
                <ol class="grid grid-cols-1 md:grid-cols-5 px-2 py-4">
                    <li
                        v-for="(step, idx) in stepperPoints"
                        :key="step.number"
                        class="relative flex items-start gap-3 px-3 py-2.5 md:flex-col md:items-center md:gap-2 md:py-2 md:text-center"
                    >
                        <!-- Garis Penghubung Horizontal (Desktop) -->
                        <span
                            v-if="idx > 0"
                            aria-hidden="true"
                            class="hidden md:block absolute top-[21px] left-0 h-[2px] w-[calc(50%-16px)]"
                            :class="stepperPoints[idx - 1].state === 'done' ? 'bg-emerald-600/60' : 'bg-border'"
                        />
                        <span
                            v-if="idx < stepperPoints.length - 1"
                            aria-hidden="true"
                            class="hidden md:block absolute top-[21px] right-0 h-[2px] w-[calc(50%-16px)]"
                            :class="step.state === 'done' ? 'bg-emerald-600/60' : 'bg-border'"
                        />
                        <!-- Garis Penghubung Vertikal (Mobile) -->
                        <span
                            v-if="idx < stepperPoints.length - 1"
                            aria-hidden="true"
                            class="md:hidden absolute left-[25px] top-[38px] bottom-[-10px] w-[2px]"
                            :class="step.state === 'done' ? 'bg-emerald-600/60' : 'bg-border'"
                        />

                        <!-- Titik Langkah -->
                        <button
                            type="button"
                            @click="selectedStep = step.number"
                            :aria-current="selectedStep === step.number ? 'step' : undefined"
                            class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-xs font-semibold transition-all cursor-pointer"
                            :class="[
                                getStepIndicatorClass(step.state),
                                selectedStep === step.number ? 'ring-2 ring-foreground/25 ring-offset-2 ring-offset-card' : '',
                            ]"
                        >
                            <Check v-if="step.state === 'done'" class="h-3.5 w-3.5" />
                            <span v-else>{{ step.number }}</span>
                        </button>

                        <!-- Label & Aksi/Link Tiap Titik -->
                        <div class="min-w-0 flex-1 space-y-1.5 md:flex md:flex-col md:items-center">
                            <button
                                type="button"
                                @click="selectedStep = step.number"
                                class="block text-left text-xs font-semibold text-foreground hover:underline md:text-center cursor-pointer"
                                :class="{ 'text-muted-foreground': step.state === 'locked' }"
                            >
                                {{ step.title }}
                            </button>

                            <!-- Aksi / Link Kontekstual per Step -->
                            <div class="flex flex-wrap items-center gap-1.5 md:justify-center">
                                <template v-if="step.number === 1">
                                    <a
                                        :href="`/mahasiswa/mbkm-pengajuan/${approvedItem.id}/cetak`"
                                        target="_blank"
                                        class="inline-flex h-6 items-center gap-1 rounded border border-input bg-background px-2 text-[11px] font-medium text-foreground hover:bg-muted"
                                    >
                                        <Printer class="h-3 w-3" />
                                        <span>Form 04</span>
                                    </a>
                                    <button
                                        v-if="!hasDriveLink"
                                        type="button"
                                        @click="showTemplateModal = true"
                                        class="inline-flex h-6 items-center gap-1 rounded border border-input bg-background px-2 text-[11px] font-medium text-foreground hover:bg-muted cursor-pointer"
                                    >
                                        <Download class="h-3 w-3" />
                                        <span>Template</span>
                                    </button>
                                </template>

                                <template v-else-if="step.number === 2">
                                    <Button
                                        v-if="showDriveUploadButton"
                                        type="button"
                                        @click="openDriveModal(approvedItem)"
                                        size="sm"
                                        :variant="approvedItem.status === 'DISETUJUI_DOSEN_WALI' ? 'default' : 'outline'"
                                        class="h-7 gap-1 px-2.5 text-[11px] cursor-pointer"
                                    >
                                        <Upload class="h-3 w-3" />
                                        <span>Unggah Drive</span>
                                    </Button>
                                    <a
                                        v-else-if="approvedItem.link_berkas_gdrive"
                                        :href="approvedItem.link_berkas_gdrive"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] font-medium text-foreground underline underline-offset-2"
                                    >
                                        <span>Link Drive</span>
                                        <ExternalLink class="h-3 w-3" />
                                    </a>
                                </template>

                                <template v-else-if="step.number === 3">
                                    <span v-if="isKoordinatorApproved" class="text-[11px] text-muted-foreground line-clamp-1">
                                        {{ approvedItem.pembimbing_name }}
                                    </span>
                                    <span v-else-if="approvedItem.status === 'MENUNGGU_KOORDINATOR'" class="text-[11px] text-muted-foreground">
                                        Sedang diperiksa
                                    </span>
                                    <span v-else class="text-[11px] text-muted-foreground">
                                        Menunggu Drive
                                    </span>
                                </template>

                                <template v-else-if="step.number === 4">
                                    <Button
                                        v-if="approvedItem.nomor_surat && !isMbkmActive"
                                        as-child
                                        size="sm"
                                        class="h-7 gap-1 px-2.5 text-[11px]"
                                    >
                                        <a :href="`/mahasiswa/mbkm-pengajuan/${approvedItem.id}/cetak-surat`" target="_blank">
                                            <Printer class="h-3 w-3" />
                                            <span>Cetak Surat</span>
                                        </a>
                                    </Button>
                                    <a
                                        v-else-if="approvedItem.nomor_surat"
                                        :href="`/mahasiswa/mbkm-pengajuan/${approvedItem.id}/cetak-surat`"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-[11px] font-medium text-foreground underline underline-offset-2"
                                    >
                                        <span>Lihat Surat</span>
                                        <ExternalLink class="h-3 w-3" />
                                    </a>
                                    <span v-else-if="['MENUNGGU_SEKERTARIAT', 'ONPROCESS'].includes(approvedItem.status)" class="text-[11px] text-muted-foreground">
                                        Proses Admin TU
                                    </span>
                                    <span v-else class="text-[11px] text-muted-foreground">
                                        Belum terbit
                                    </span>
                                </template>

                                <template v-else-if="step.number === 5">
                                    <Button
                                        v-if="showBalasanButton"
                                        type="button"
                                        @click="openBalasanModal(approvedItem)"
                                        size="sm"
                                        :variant="isMbkmActive ? 'outline' : 'default'"
                                        class="h-7 gap-1 px-2.5 text-[11px] cursor-pointer"
                                    >
                                        <Building2 class="h-3 w-3" />
                                        <span>{{ isMbkmActive ? 'Unggah Bukti' : 'Lapor Balasan' }}</span>
                                    </Button>
                                    <a
                                        v-if="isMbkmActive && approvedItem.bukti_balasan_perusahaan"
                                        :href="approvedItem.bukti_balasan_perusahaan"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] font-medium text-foreground underline underline-offset-2"
                                    >
                                        <span>Bukti</span>
                                        <ExternalLink class="h-3 w-3" />
                                    </a>
                                    <Link
                                        v-if="isMbkmActive"
                                        href="/mahasiswa/logbook"
                                        class="inline-flex items-center gap-1 text-[11px] font-medium text-foreground underline underline-offset-2"
                                    >
                                        <span>Logbook</span>
                                    </Link>
                                    <span v-else-if="!showBalasanButton" class="text-[11px] text-muted-foreground">
                                        Menunggu surat
                                    </span>
                                </template>
                            </div>
                        </div>
                    </li>
                </ol>

                <!-- Keterangan Ringkas Langkah Terpilih -->
                <div class="border-t border-border bg-muted/30 px-5 py-3 text-xs leading-relaxed text-muted-foreground">
                    <template v-if="selectedStep === 1">
                        <span class="font-medium text-foreground">Langkah 1:</span>
                        Gabungkan CV, Transkrip Nilai terakhir, Form MBKM 01, Form MBKM 04, dan Form MBKM 11 dalam satu folder Google Drive dengan akses
                        <span class="font-medium text-foreground">Siapa saja yang memiliki link (Pelihat)</span>.
                        <span class="ml-2 inline-flex flex-wrap gap-2">
                            <a
                                v-if="form01Template"
                                :href="form01Template.url"
                                target="_blank"
                                :download="form01Template.filename"
                                class="font-medium text-foreground underline underline-offset-2"
                            >
                                Unduh Form 01
                            </a>
                            <a
                                v-if="form11Template"
                                :href="form11Template.url"
                                target="_blank"
                                :download="form11Template.filename"
                                class="font-medium text-foreground underline underline-offset-2"
                            >
                                Unduh Form 11
                            </a>
                        </span>
                    </template>

                    <template v-else-if="selectedStep === 2">
                        <span class="font-medium text-foreground">Langkah 2:</span>
                        <template v-if="hasDriveLink">
                            Tautan Google Drive sudah tersimpan dan diteruskan ke Koordinator MBKM.
                        </template>
                        <template v-else>
                            Pengajuan baru muncul di halaman Koordinator MBKM setelah tautan folder Google Drive disimpan.
                        </template>
                    </template>

                    <template v-else-if="selectedStep === 3">
                        <span class="font-medium text-foreground">Langkah 3:</span>
                        <template v-if="isKoordinatorApproved">
                            Berkas telah disetujui Koordinator MBKM dengan Dosen Pembimbing
                            <span class="font-medium text-foreground">{{ approvedItem.pembimbing_name }}</span>.
                        </template>
                        <template v-else-if="approvedItem.status === 'MENUNGGU_KOORDINATOR'">
                            Berkas sedang diperiksa oleh Koordinator MBKM untuk penentuan Dosen Pembimbing. Anda belum perlu menghubungi Admin TU.
                        </template>
                        <template v-else>
                            Tahap ini diproses setelah tautan folder Google Drive diunggah pada Langkah 2.
                        </template>
                    </template>

                    <template v-else-if="selectedStep === 4">
                        <span class="font-medium text-foreground">Langkah 4:</span>
                        <template v-if="approvedItem.nomor_surat">
                            Nomor surat <span class="font-mono font-medium text-foreground">{{ approvedItem.nomor_surat }}</span> sudah terbit. Cetak pada kertas A4, minta paraf Koordinator MBKM, lalu tanda tangan Dekan di TU sebelum diserahkan ke perusahaan.
                        </template>
                        <template v-else-if="['MENUNGGU_SEKERTARIAT', 'ONPROCESS'].includes(approvedItem.status)">
                            Pengajuan berada di antrean Admin TU untuk penerbitan nomor surat pengantar resmi.
                        </template>
                        <template v-else>
                            Surat pengantar tersedia setelah disetujui Koordinator dan diterbitkan nomornya oleh Admin TU.
                        </template>
                    </template>

                    <template v-else-if="selectedStep === 5">
                        <span class="font-medium text-foreground">Langkah 5:</span>
                        <template v-if="isMbkmActive">
                            Balasan perusahaan telah dikonfirmasi diterima dan kelas bimbingan aktif. Lanjutkan pengisian logbook secara berkala.
                        </template>
                        <template v-else>
                            Laporkan jawaban instansi (diterima atau ditolak) beserta bukti surat balasan agar kelas bimbingan dan logbook aktif.
                        </template>
                    </template>
                </div>
            </CardContent>
        </Card>

        <!-- Riwayat Pengajuan -->
        <Card class="border-border shadow-none">
            <CardHeader class="border-b border-border pb-3.5">
                <CardTitle class="text-sm font-semibold text-foreground">
                    Riwayat Pengajuan <span class="font-normal text-muted-foreground">({{ mbkm_history.length }})</span>
                </CardTitle>
                <CardDescription class="text-xs">
                    Daftar permohonan MBKM, status verifikasi, nomor surat, dan dokumen terkait.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-muted/40 text-[11px] font-medium text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2.5">Tanggal &amp; Periode</th>
                                <th class="px-4 py-2.5">Lokasi Magang</th>
                                <th class="px-4 py-2.5">Wali &amp; Pembimbing</th>
                                <th class="px-4 py-2.5">Nomor Surat</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5 text-right">Dokumen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-if="mbkm_history.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">
                                    Belum ada riwayat pengajuan MBKM.
                                </td>
                            </tr>
                            <tr v-for="item in mbkm_history" :key="item.id" class="hover:bg-muted/20">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="font-mono text-[11px] text-foreground">{{ item.created_at }}</div>
                                    <div class="mt-0.5 text-[11px] text-muted-foreground">{{ item.periode_label }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-foreground">{{ item.nama_perusahaan }}</div>
                                    <div class="line-clamp-1 text-[11px] text-muted-foreground">{{ item.alamat_perusahaan }}</div>
                                </td>
                                <td class="px-4 py-3 text-[11px]">
                                    <div><span class="text-muted-foreground">Wali:</span> {{ item.dosen_wali_name }}</div>
                                    <div>
                                        <span class="text-muted-foreground">Pembimbing:</span>
                                        <span v-if="item.pembimbing_name !== '-'" class="ml-1 font-medium text-foreground">
                                            {{ item.pembimbing_name }}
                                        </span>
                                        <span v-else class="ml-1 text-muted-foreground">-</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px]">
                                    <div v-if="item.nomor_surat" class="font-medium text-foreground">
                                        {{ item.nomor_surat }}
                                        <div v-if="item.tanggal_penerbitan_surat" class="font-sans text-[10px] text-muted-foreground">
                                            {{ item.tanggal_penerbitan_surat }}
                                        </div>
                                    </div>
                                    <span v-else class="text-muted-foreground">-</span>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="outline" :class="getStatusBadgeClass(item.status)">
                                        {{ getStatusLabel(item.status) }}
                                    </Badge>
                                    <p v-if="item.catatan_dosen_wali" class="mt-1 text-[11px] text-muted-foreground">
                                        Wali: {{ item.catatan_dosen_wali }}
                                    </p>
                                    <p v-if="item.catatan_koordinator" class="mt-1 text-[11px] text-muted-foreground">
                                        Koor: {{ item.catatan_koordinator }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <Button
                                            v-if="!item.link_berkas_gdrive && ['DISETUJUI_DOSEN_WALI', 'MENUNGGU_KOORDINATOR', 'MENUNGGU_SEKERTARIAT', 'ONPROCESS', 'SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN', 'AKTIF', 'DISETUJUI'].includes(item.status)"
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            @click="openDriveModal(item)"
                                            class="h-7 px-2.5 text-[11px] cursor-pointer"
                                        >
                                            Unggah Drive
                                        </Button>
                                        <Button
                                            v-if="['SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN'].includes(item.status) || (item.status === 'AKTIF' && !item.bukti_balasan_perusahaan)"
                                            type="button"
                                            size="sm"
                                            :variant="item.status === 'AKTIF' ? 'outline' : 'default'"
                                            @click="openBalasanModal(item)"
                                            class="h-7 px-2.5 text-[11px] cursor-pointer"
                                        >
                                            {{ item.status === 'AKTIF' ? 'Unggah Bukti' : 'Lapor Balasan' }}
                                        </Button>
                                        <a
                                            v-if="item.bukti_balasan_perusahaan"
                                            :href="item.bukti_balasan_perusahaan"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex h-7 items-center gap-1 rounded-md border border-input bg-background px-2 text-[11px] font-medium text-foreground transition-colors hover:bg-muted"
                                        >
                                            <ExternalLink class="h-3 w-3" />
                                            <span>Bukti</span>
                                        </a>
                                        <a
                                            v-if="['DISETUJUI_DOSEN_WALI', 'MENUNGGU_KOORDINATOR', 'MENUNGGU_SEKERTARIAT', 'ONPROCESS', 'SURAT_DITERBITKAN', 'AKTIF'].includes(item.status)"
                                            :href="`/mahasiswa/mbkm-pengajuan/${item.id}/cetak`"
                                            target="_blank"
                                            class="inline-flex h-7 items-center gap-1 rounded-md border border-input bg-background px-2 text-[11px] font-medium text-foreground transition-colors hover:bg-muted"
                                        >
                                            <Printer class="h-3 w-3" />
                                            <span>Form</span>
                                        </a>
                                        <a
                                            v-if="item.nomor_surat"
                                            :href="`/mahasiswa/mbkm-pengajuan/${item.id}/cetak-surat`"
                                            target="_blank"
                                            class="inline-flex h-7 items-center gap-1 rounded-md border border-input bg-background px-2 text-[11px] font-medium text-foreground transition-colors hover:bg-muted"
                                        >
                                            <Printer class="h-3 w-3" />
                                            <span>Surat</span>
                                        </a>
                                        <a
                                            v-if="item.link_berkas_gdrive"
                                            :href="item.link_berkas_gdrive"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex h-7 items-center gap-1 rounded-md border border-input bg-background px-2 text-[11px] font-medium text-foreground transition-colors hover:bg-muted"
                                        >
                                            <ExternalLink class="h-3 w-3" />
                                            <span>Drive</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Modal Unggah Link Google Drive -->
        <div
            v-if="selectedItemForDrive"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        >
            <Card class="w-full max-w-lg border-border shadow-lg">
                <CardHeader class="flex flex-row items-start justify-between border-b border-border pb-3">
                    <div>
                        <CardTitle class="text-base font-semibold">Unggah Tautan Google Drive</CardTitle>
                        <CardDescription class="mt-0.5 text-xs">
                            Masukkan tautan folder Google Drive yang berisi 5 berkas persyaratan MBKM.
                        </CardDescription>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Tutup"
                        @click="selectedItemForDrive = null"
                        class="h-8 w-8 cursor-pointer"
                    >
                        <X class="h-4 w-4" />
                    </Button>
                </CardHeader>
                <CardContent class="space-y-4 p-5 text-xs">
                    <div class="space-y-2 rounded-lg border border-border bg-muted/40 p-3.5">
                        <p class="font-medium text-foreground">Daftar berkas di dalam folder:</p>
                        <ul class="list-inside list-disc space-y-1 text-muted-foreground">
                            <li>Curriculum Vitae (CV)</li>
                            <li>Transkrip Nilai Terakhir</li>
                            <li>
                                Form MBKM 01
                                <a
                                    v-if="form01Template"
                                    :href="form01Template.url"
                                    target="_blank"
                                    :download="form01Template.filename"
                                    class="ml-1.5 font-medium text-foreground underline underline-offset-2"
                                >
                                    Unduh
                                </a>
                            </li>
                            <li>
                                Form MBKM 04
                                <a
                                    :href="`/mahasiswa/mbkm-pengajuan/${selectedItemForDrive.id}/cetak`"
                                    target="_blank"
                                    class="ml-1.5 font-medium text-foreground underline underline-offset-2"
                                >
                                    Cetak Form
                                </a>
                            </li>
                            <li>
                                Form MBKM 11
                                <a
                                    v-if="form11Template"
                                    :href="form11Template.url"
                                    target="_blank"
                                    :download="form11Template.filename"
                                    class="ml-1.5 font-medium text-foreground underline underline-offset-2"
                                >
                                    Unduh
                                </a>
                            </li>
                        </ul>
                        <p class="border-t border-border pt-2 text-[11px] text-muted-foreground">
                            Pastikan akses folder diatur ke <span class="font-medium text-foreground">Siapa saja yang memiliki link (Pelihat/Viewer)</span>.
                        </p>
                    </div>

                    <form @submit.prevent="submitDriveLink(selectedItemForDrive.id)" class="space-y-4">
                        <div class="space-y-1.5">
                            <Label for="drive-link-input" class="text-xs font-medium">Tautan Folder Google Drive</Label>
                            <Input
                                id="drive-link-input"
                                v-model="driveForm.link_berkas_gdrive"
                                placeholder="https://drive.google.com/drive/folders/..."
                                class="font-mono text-xs"
                            />
                            <p v-if="driveForm.errors.link_berkas_gdrive" class="text-xs text-destructive">
                                {{ driveForm.errors.link_berkas_gdrive }}
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                @click="selectedItemForDrive = null"
                                class="h-8 text-xs cursor-pointer"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                :disabled="driveForm.processing"
                                class="h-8 gap-1.5 text-xs font-semibold cursor-pointer"
                            >
                                <Send class="h-3.5 w-3.5" />
                                <span>Simpan Tautan</span>
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>

        <!-- Modal Lapor Balasan Perusahaan -->
        <div
            v-if="isBalasanModalOpen && selectedItemForBalasan"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        >
            <Card class="w-full max-w-lg border-border shadow-lg">
                <CardHeader class="flex flex-row items-start justify-between border-b border-border pb-3">
                    <div>
                        <CardTitle class="text-base font-semibold">Lapor Balasan Perusahaan</CardTitle>
                        <CardDescription class="mt-0.5 text-xs">
                            {{ selectedItemForBalasan.nama_perusahaan }}
                        </CardDescription>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Tutup"
                        @click="closeBalasanModal"
                        class="h-8 w-8 cursor-pointer"
                    >
                        <X class="h-4 w-4" />
                    </Button>
                </CardHeader>
                <CardContent class="p-5 text-xs">
                    <form @submit.prevent="submitBalasan" class="space-y-4">
                        <div class="space-y-1.5">
                            <Label class="text-xs font-medium">
                                Status Balasan <span class="text-destructive">*</span>
                            </Label>
                            <div class="grid grid-cols-2 gap-2.5">
                                <label
                                    :class="[
                                        'flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-medium transition-colors',
                                        balasanForm.status_diterima_perusahaan === 'DITERIMA'
                                            ? 'border-foreground bg-muted/60 text-foreground font-semibold'
                                            : 'border-input text-muted-foreground hover:bg-muted/30',
                                    ]"
                                >
                                    <input type="radio" v-model="balasanForm.status_diterima_perusahaan" value="DITERIMA" class="sr-only" />
                                    <Check class="h-3.5 w-3.5" />
                                    <span>Diterima</span>
                                </label>

                                <label
                                    :class="[
                                        'flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-medium transition-colors',
                                        balasanForm.status_diterima_perusahaan === 'DITOLAK'
                                            ? 'border-foreground bg-muted/60 text-foreground font-semibold'
                                            : 'border-input text-muted-foreground hover:bg-muted/30',
                                    ]"
                                >
                                    <input type="radio" v-model="balasanForm.status_diterima_perusahaan" value="DITOLAK" class="sr-only" />
                                    <X class="h-3.5 w-3.5" />
                                    <span>Ditolak</span>
                                </label>
                            </div>
                        </div>

                        <div
                            v-if="
                                balasanForm.status_diterima_perusahaan === 'DITERIMA' &&
                                (selectedItemForBalasan.tanggal_mulai_aktual || selectedItemForBalasan.tanggal_selesai_aktual)
                            "
                            class="space-y-1 rounded-lg border border-border bg-muted/40 p-3"
                        >
                            <span class="block text-[11px] text-muted-foreground">Periode Pelaksanaan (ditetapkan Admin TU):</span>
                            <div class="flex items-center gap-1.5 font-medium text-foreground">
                                <Calendar class="h-3.5 w-3.5 text-muted-foreground" />
                                <span>
                                    {{ selectedItemForBalasan.tanggal_mulai_aktual || '-' }} s.d.
                                    {{ selectedItemForBalasan.tanggal_selesai_aktual || '-' }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="bukti_balasan" class="text-xs font-medium">
                                Surat Bukti Balasan (PDF / JPG / PNG, maks. 5 MB)
                            </Label>
                            <input
                                id="bukti_balasan"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                @change="balasanForm.bukti_balasan = ($event.target as HTMLInputElement).files?.[0] || null"
                                class="w-full cursor-pointer rounded-lg border border-input p-1.5 text-xs text-muted-foreground file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1 file:text-xs file:font-medium file:text-foreground hover:file:bg-muted/80"
                            />
                            <p v-if="balasanForm.errors.bukti_balasan" class="text-[11px] text-destructive">
                                {{ balasanForm.errors.bukti_balasan }}
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-border pt-3">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="closeBalasanModal"
                                class="h-8 text-xs cursor-pointer"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="balasanForm.processing"
                                class="h-8 gap-1.5 text-xs font-semibold cursor-pointer"
                            >
                                <Send class="h-3.5 w-3.5" />
                                <span>{{ balasanForm.processing ? 'Menyimpan...' : 'Simpan Status' }}</span>
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>

        <!-- Modal Template Berkas MBKM -->
        <div
            v-if="showTemplateModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        >
            <Card class="max-h-[90vh] w-full max-w-lg overflow-y-auto border-border shadow-lg">
                <CardHeader class="flex flex-row items-start justify-between border-b border-border pb-3">
                    <div>
                        <CardTitle class="text-base font-semibold">Template Berkas MBKM</CardTitle>
                        <CardDescription class="mt-0.5 text-xs">
                            Unduh formulir resmi untuk dilengkapi ke folder Google Drive.
                        </CardDescription>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Tutup"
                        @click="showTemplateModal = false"
                        class="h-8 w-8 cursor-pointer"
                    >
                        <X class="h-4 w-4" />
                    </Button>
                </CardHeader>
                <CardContent class="space-y-3 p-5 text-xs">
                    <div
                        v-for="tpl in mbkmTemplates"
                        :key="tpl.filename"
                        class="flex flex-col justify-between gap-3 rounded-lg border border-border p-3.5 sm:flex-row sm:items-center"
                    >
                        <div class="space-y-0.5">
                            <div class="font-medium text-foreground">
                                <span v-if="tpl.code" class="mr-1.5 font-mono text-[11px] text-muted-foreground">{{ tpl.code }}</span>
                                <span>{{ tpl.name }}</span>
                            </div>
                            <p v-if="tpl.description" class="text-[11px] text-muted-foreground">
                                {{ tpl.description }}
                            </p>
                        </div>
                        <a
                            :href="tpl.url"
                            target="_blank"
                            :download="tpl.filename"
                            class="inline-flex h-8 shrink-0 items-center justify-center gap-1.5 rounded-md border border-input bg-background px-3 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            <Download class="h-3.5 w-3.5" />
                            <span>Unduh PDF</span>
                        </a>
                    </div>

                    <div
                        v-if="approvedItem"
                        class="flex flex-col justify-between gap-3 rounded-lg border border-border p-3.5 sm:flex-row sm:items-center"
                    >
                        <div class="space-y-0.5">
                            <div class="font-medium text-foreground">
                                <span class="mr-1.5 font-mono text-[11px] text-muted-foreground">Form MBKM 04</span>
                                <span>Formulir Rekomendasi Pembimbing Akademik</span>
                            </div>
                            <p class="text-[11px] text-muted-foreground">
                                Terisi otomatis berdasarkan data pengajuan yang disetujui Dosen Wali.
                            </p>
                        </div>
                        <a
                            :href="`/mahasiswa/mbkm-pengajuan/${approvedItem.id}/cetak`"
                            target="_blank"
                            class="inline-flex h-8 shrink-0 items-center justify-center gap-1.5 rounded-md border border-input bg-background px-3 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        >
                            <Printer class="h-3.5 w-3.5" />
                            <span>Cetak Form 04</span>
                        </a>
                    </div>

                    <div class="flex justify-end border-t border-border pt-3">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="showTemplateModal = false"
                            class="h-8 text-xs cursor-pointer"
                        >
                            Tutup
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
