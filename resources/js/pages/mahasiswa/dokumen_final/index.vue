<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    Upload,
    FileCheck,
    CheckCircle2,
    Clock,
    Link as LinkIcon,
    FileText,
    Download,
    Globe,
    ExternalLink,
    X,
    Calendar,
    FolderOpen,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';

interface DokumenItem {
    id: number;
    judul: string;
    tipe_kelas: string;
    file_pdf?: string | null;
    lembar_pengesahan?: string | null;
    file_doc?: string | null;
    link?: string | null;
    dokumen_pendukung?: string | null;
    verify: boolean;
    verify_publish: boolean;
}

interface PassedScheduleItem {
    jadwal_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    tipe_kelas: string;
    periode_id: number;
    prodi: string;
    judul: string;
    tanggal_ujian: string;
    dokumen?: DokumenItem | null;
}

type FileField = 'file_pdf' | 'lembar_pengesahan' | 'file_doc' | 'dokumen_pendukung';

const props = defineProps<{
    passed_schedules: PassedScheduleItem[];
}>();

const selectedJadwalId = ref<number>(props.passed_schedules?.[0]?.jadwal_id || 0);

const selectedSchedule = computed<PassedScheduleItem | null>(() => {
    return (
        props.passed_schedules?.find((s) => s.jadwal_id === selectedJadwalId.value) ??
        props.passed_schedules?.[0] ??
        null
    );
});

const form = useForm({
    jadwal_id: selectedSchedule.value?.jadwal_id || 0,
    judul: selectedSchedule.value?.dokumen?.judul || selectedSchedule.value?.judul || '',
    file_pdf: null as File | null,
    lembar_pengesahan: null as File | null,
    file_doc: null as File | null,
    dokumen_pendukung: null as File | null,
    link: selectedSchedule.value?.dokumen?.link || '',
});

const fileFields: FileField[] = ['file_pdf', 'lembar_pengesahan', 'file_doc', 'dokumen_pendukung'];

const uploadSlots = computed(() => {
    const doc = selectedSchedule.value?.dokumen;
    return [
        {
            field: 'file_pdf' as FileField,
            label: 'Laporan Final (PDF)',
            hint: 'PDF • Maks 10 MB',
            accept: '.pdf,application/pdf',
            existingUrl: doc?.file_pdf ?? null,
            viewLabel: 'Lihat PDF',
        },
        {
            field: 'lembar_pengesahan' as FileField,
            label: 'Lembar Pengesahan',
            hint: 'PDF / JPG / PNG • Maks 5 MB',
            accept: '.pdf,.jpg,.jpeg,.png',
            existingUrl: doc?.lembar_pengesahan ?? null,
            viewLabel: 'Lihat Pengesahan',
        },
        {
            field: 'file_doc' as FileField,
            label: 'Naskah Word (.DOC / .DOCX)',
            hint: 'DOC / DOCX • Maks 10 MB',
            accept: '.doc,.docx',
            existingUrl: doc?.file_doc ?? null,
            viewLabel: 'Unduh DOC',
        },
        {
            field: 'dokumen_pendukung' as FileField,
            label: 'Dokumen Pendukung',
            hint: 'Semua Jenis File • Maks 25 MB',
            accept: undefined,
            existingUrl: doc?.dokumen_pendukung ?? null,
            viewLabel: 'Unduh Lampiran',
        },
    ];
});

const completionStatus = computed(() => {
    const doc = selectedSchedule.value?.dokumen;
    const filled = [
        Boolean(doc?.file_pdf || form.file_pdf),
        Boolean(doc?.lembar_pengesahan || form.lembar_pengesahan),
        Boolean(doc?.file_doc || form.file_doc),
        Boolean(doc?.dokumen_pendukung || form.dokumen_pendukung),
        Boolean((form.link || '').trim()),
    ].filter(Boolean).length;
    return { filled, total: 5 };
});

function selectSchedule(sch: PassedScheduleItem) {
    selectedJadwalId.value = sch.jadwal_id;
    form.jadwal_id = sch.jadwal_id;
    form.judul = sch.dokumen?.judul || sch.judul;
    form.link = sch.dokumen?.link || '';
    fileFields.forEach((f) => {
        form[f] = null;
        const el = document.getElementById(`input_${f}`) as HTMLInputElement | null;
        if (el) el.value = '';
    });
    form.clearErrors();
}

function handleFileChange(field: FileField, e: Event) {
    const target = e.target as HTMLInputElement;
    form[field] = target.files?.[0] ?? null;
}

function clearSelectedFile(field: FileField) {
    form[field] = null;
    const el = document.getElementById(`input_${field}`) as HTMLInputElement | null;
    if (el) el.value = '';
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function submitUpload() {
    if (!selectedSchedule.value) return;
    form.jadwal_id = selectedSchedule.value.jadwal_id;

    form.post('/mahasiswa/dokumen-final', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            fileFields.forEach((f) => {
                form[f] = null;
                const el = document.getElementById(`input_${f}`) as HTMLInputElement | null;
                if (el) el.value = '';
            });
            toast.success('Dokumen final berhasil disimpan.');
        },
        onError: () => {
            toast.error('Gagal menyimpan dokumen final. Periksa format atau ukuran berkas.');
        },
    });
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [{ title: 'Upload Dokumen Final', href: '/mahasiswa/dokumen-final' }],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Upload Dokumen Final" />

    <div class="flex flex-col gap-4 p-4 md:p-6 max-w-7xl mx-auto w-full">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <FileCheck class="h-5 w-5 text-primary" />
                    Upload Dokumen Final
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Unggah berkas revisi akhir, lembar pengesahan, naskah Word, dan tautan repository/demo setelah dinyatakan lulus ujian.
                </p>
            </div>
            <Badge
                v-if="selectedSchedule"
                variant="outline"
                class="self-start sm:self-auto text-[11px] font-semibold bg-muted/40 border-border/70 px-2.5 py-1"
            >
                Kelengkapan: {{ completionStatus.filled }} / {{ completionStatus.total }} Item
            </Badge>
        </div>

        <!-- Content Area -->
        <template v-if="props.passed_schedules && props.passed_schedules.length > 0 && selectedSchedule">
            <!-- Adaptive Multi-Schedule Switcher (only shown if > 1 passed schedules) -->
            <div
                v-if="props.passed_schedules.length > 1"
                class="flex items-center gap-1.5 overflow-x-auto bg-muted/40 p-1 rounded-lg border border-border/60"
            >
                <button
                    v-for="sch in props.passed_schedules"
                    :key="sch.jadwal_id"
                    type="button"
                    @click="selectSchedule(sch)"
                    class="px-3 py-1.5 rounded-md text-xs font-medium transition-colors flex items-center gap-2 shrink-0 cursor-pointer"
                    :class="
                        selectedSchedule.jadwal_id === sch.jadwal_id
                            ? 'bg-background text-foreground shadow-xs font-semibold border border-border/60'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                >
                    <span>{{ sch.matakuliah_nama }}</span>
                    <span class="text-[10px] font-mono text-muted-foreground">({{ sch.nama_kelompok }})</span>
                </button>
            </div>

            <!-- Main Workspace Card -->
            <div class="rounded-xl border border-border/70 bg-card shadow-xs overflow-hidden">
                <!-- Context & Verification Status Bar -->
                <div class="px-4 py-3.5 border-b bg-muted/25 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-primary/10 text-primary">
                                {{ selectedSchedule.matakuliah_nama }}
                            </span>
                            <span class="text-xs font-bold text-foreground">
                                {{ selectedSchedule.nama_kelompok }}
                            </span>
                            <span class="text-[11px] text-muted-foreground">• {{ selectedSchedule.prodi }}</span>
                        </div>
                        <div class="flex items-center gap-3 text-[11px] text-muted-foreground">
                            <span class="inline-flex items-center gap-1">
                                <Calendar class="h-3 w-3 text-primary" />
                                Ujian: {{ selectedSchedule.tanggal_ujian }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold">
                                <CheckCircle2 class="h-3 w-3" />
                                Status Ujian: Lulus
                            </span>
                        </div>
                    </div>

                    <!-- Koordinator Verification Badges -->
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span
                            v-if="selectedSchedule.dokumen?.verify"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            Terverifikasi Koordinator
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/20"
                        >
                            <Clock class="h-3.5 w-3.5" />
                            {{ selectedSchedule.dokumen ? 'Menunggu Verifikasi' : 'Belum Diunggah' }}
                        </span>

                        <span
                            v-if="selectedSchedule.dokumen?.verify_publish"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20"
                        >
                            <Globe class="h-3.5 w-3.5" />
                            Published
                        </span>
                    </div>
                </div>

                <!-- Form Content -->
                <form @submit.prevent="submitUpload" class="p-4 md:p-5 space-y-5">
                    <!-- Row 1: Judul & Link -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="judul" class="text-xs font-semibold text-foreground">
                                Judul Proyek / Laporan Final <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="judul"
                                :model-value="form.judul"
                                @update:model-value="form.judul = String($event ?? '')"
                                class="text-xs h-9 bg-background"
                                placeholder="Masukkan judul laporan final sesuai pengesahan"
                                required
                            />
                            <p v-if="form.errors.judul" class="text-[11px] text-destructive">{{ form.errors.judul }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="link" class="text-xs font-semibold text-foreground flex items-center gap-1.5">
                                <LinkIcon class="h-3.5 w-3.5 text-primary" />
                                Link Repository / Demo / Manuscript
                            </Label>
                            <div class="flex items-center gap-1.5">
                                <Input
                                    id="link"
                                    type="url"
                                    :model-value="form.link"
                                    @update:model-value="form.link = String($event ?? '')"
                                    class="text-xs h-9 bg-background flex-1"
                                    placeholder="https://github.com/... atau https://drive.google.com/..."
                                />
                                <a
                                    v-if="selectedSchedule.dokumen?.link"
                                    :href="selectedSchedule.dokumen.link"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center justify-center h-9 w-9 rounded-md border border-border bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground shrink-0 transition-colors"
                                    title="Buka link tersimpan"
                                >
                                    <ExternalLink class="h-3.5 w-3.5" />
                                </a>
                            </div>
                            <p v-if="form.errors.link" class="text-[11px] text-destructive">{{ form.errors.link }}</p>
                        </div>
                    </div>

                    <!-- Row 2: 2x2 File Upload Cards Grid -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-muted-foreground">
                                Berkas Dokumen Final
                            </h2>
                            <span class="text-[11px] text-muted-foreground">
                                Pilih berkas baru hanya jika ingin mengunggah atau mengganti file lama
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div
                                v-for="slot in uploadSlots"
                                :key="slot.field"
                                class="rounded-lg border p-3.5 flex flex-col justify-between gap-3 transition-colors"
                                :class="
                                    form[slot.field]
                                        ? 'border-primary/60 bg-primary/5'
                                        : slot.existingUrl
                                            ? 'border-border/70 bg-muted/15'
                                            : 'border-dashed border-border bg-background'
                                "
                            >
                                <!-- Top Row: Title + Existing Badge -->
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <Label :for="`input_${slot.field}`" class="text-xs font-semibold text-foreground block">
                                            {{ slot.label }}
                                        </Label>
                                        <span class="text-[10px] text-muted-foreground">{{ slot.hint }}</span>
                                    </div>

                                    <a
                                        v-if="slot.existingUrl"
                                        :href="slot.existingUrl"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/20 transition-colors shrink-0"
                                    >
                                        <Download class="h-3 w-3" />
                                        <span>{{ slot.viewLabel }}</span>
                                    </a>
                                    <span
                                        v-else
                                        class="px-2 py-0.5 rounded-md text-[10px] font-medium bg-muted text-muted-foreground shrink-0"
                                    >
                                        Belum Ada
                                    </span>
                                </div>

                                <!-- File Input Trigger / Selected File Preview -->
                                <div>
                                    <input
                                        :id="`input_${slot.field}`"
                                        type="file"
                                        :accept="slot.accept"
                                        @change="handleFileChange(slot.field, $event)"
                                        class="sr-only"
                                    />

                                    <div
                                        v-if="form[slot.field]"
                                        class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-md bg-background border border-primary/40 text-xs"
                                    >
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <FileText class="h-3.5 w-3.5 text-primary shrink-0" />
                                            <span class="truncate font-medium text-foreground">
                                                {{ form[slot.field]?.name }}
                                            </span>
                                            <span class="text-[10px] text-muted-foreground shrink-0">
                                                ({{ formatFileSize(form[slot.field]?.size || 0) }})
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            @click="clearSelectedFile(slot.field)"
                                            class="text-muted-foreground hover:text-destructive p-0.5 rounded cursor-pointer shrink-0"
                                            title="Batal pilih file"
                                        >
                                            <X class="h-3.5 w-3.5" />
                                        </button>
                                    </div>

                                    <label
                                        v-else
                                        :for="`input_${slot.field}`"
                                        class="flex items-center justify-center gap-1.5 w-full py-2 px-3 rounded-md border border-border/70 bg-background hover:bg-muted/50 text-xs font-medium text-muted-foreground hover:text-foreground cursor-pointer transition-colors"
                                    >
                                        <FolderOpen class="h-3.5 w-3.5" />
                                        <span>{{ slot.existingUrl ? 'Ganti Berkas' : 'Pilih Berkas' }}</span>
                                    </label>

                                    <p v-if="form.errors[slot.field]" class="text-[11px] text-destructive mt-1">
                                        {{ form.errors[slot.field] }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Actions -->
                    <div class="pt-3 border-t flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-[11px] text-muted-foreground">
                            Pastikan berkas final sudah disahkan oleh pembimbing dan penguji sebelum dikirim.
                        </p>
                        <Button type="submit" size="sm" class="h-9 px-4 text-xs font-semibold gap-1.5 cursor-pointer self-end sm:self-auto" :disabled="form.processing">
                            <Upload class="h-3.5 w-3.5" />
                            <span>{{ form.processing ? 'Mengunggah & Menyimpan...' : 'Simpan Dokumen Final' }}</span>
                        </Button>
                    </div>
                </form>
            </div>
        </template>

        <!-- Empty State for Not Passed / No Schedule -->
        <div v-else class="flex flex-col items-center justify-center p-10 bg-card rounded-xl border border-dashed text-center">
            <FileText class="h-10 w-10 text-muted-foreground/40 mb-2.5" />
            <h3 class="text-sm font-semibold text-foreground">Belum Ada Jadwal Ujian Lulus</h3>
            <p class="text-xs text-muted-foreground max-w-md mt-1">
                Menu unggah dokumen final tersedia setelah jadwal ujian Anda selesai dinilai dan berstatus <strong>LULUS</strong>.
            </p>
        </div>
    </div>
</template>
