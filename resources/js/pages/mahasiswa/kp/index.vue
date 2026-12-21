<script setup lang="ts">
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    Briefcase,
    BookOpen,
    Send,
    CheckCircle2,
    Clock,
    AlertTriangle,
    Info,
    UserCheck,
    FileText,
    Calendar as CalendarIcon,
    PlusCircle,
    Building2,
    PhoneCall,
    XCircle,
    ShieldCheck,
    AlertCircle,
    Printer,
    FileCheck,
    Trash2,
    Plus,
    X,
    Download,
    FileDown,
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

interface PeriodeOption {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active: boolean;
    label: string;
}

interface LokasiKpOption {
    id: number;
    nama_perusahaan: string;
    alamat: string;
}

interface MatakuliahInfo {
    id: number;
    kode: string;
    nama: string;
}

interface KpA2Item {
    id: number;
    nama_mk: string;
    kelompok: string;
    nama_dosen: string;
}

interface KpHistoryItem {
    id: number;
    matakuliah_kode: string;
    matakuliah_nama: string;
    periode_label: string;
    dosen_wali_name: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    rencana_topik: string;
    rencana_tgl_mulai: string;
    rencana_tgl_selesai: string;
    contact_person: string;
    nomor_surat: string | null;
    tanggal_penerbitan_surat: string | null;
    notified_at: string | null;
    status_diterima_perusahaan: string | null;
    tanggal_lapor: string | null;
    tanggal_mulai_aktual: string | null;
    tanggal_mulai_aktual_raw: string | null;
    tanggal_selesai_aktual: string | null;
    tanggal_selesai_aktual_raw: string | null;
    bukti_balasan_perusahaan: string | null;
    status: string;
    status_label: string;
    jenis_kp?: string | null;
    jenis_kp_label?: string | null;
    kp_a2_list?: KpA2Item[];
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
    active_periode?: PeriodeOption | null;
    periode_options?: PeriodeOption[];
    dosen_options?: DosenOption[];
    default_dosen_wali_id?: number | null;
    lokasi_kp_options?: LokasiKpOption[];
    matakuliah?: MatakuliahInfo | null;
    eligibility?: EligibilityInfo | null;
    kp_history?: KpHistoryItem[];
    has_active_form?: boolean;
}>();

const dosenOptions = computed<DosenOption[]>(() => props.dosen_options || []);
const dosenSelectOptions = computed<OptionItem[]>(() =>
    dosenOptions.value.map((dosen) => ({
        value: dosen.id,
        label: dosen.label || `${dosen.name} (${dosen.npp_nim})`,
    }))
);
const periodeOptions = computed<PeriodeOption[]>(() => props.periode_options || []);
const lokasiKpOptions = computed<LokasiKpOption[]>(() => props.lokasi_kp_options || []);
const lokasiKpSelectOptions = computed<OptionItem[]>(() =>
    lokasiKpOptions.value.map((loc) => ({
        value: loc.id,
        label: `${loc.nama_perusahaan} (${loc.alamat})`,
    }))
);
const kpHistory = computed<KpHistoryItem[]>(() => props.kp_history || []);
const isEligible = computed<boolean>(() => props.eligibility?.is_eligible ?? false);

const isAcceptedByCompany = computed<boolean>(() =>
    kpHistory.value.some((item) => item.status_diterima_perusahaan === 'DITERIMA' || item.status === 'AKTIF' || item.status === 'SELESAI')
);

const hasActiveSubmission = computed<boolean>(() => {
    if (props.has_active_form) return true;
    return kpHistory.value.some(
        (item) => item.status !== 'DITOLAK' && item.status_diterima_perusahaan !== 'DITOLAK'
    );
});

const activeIssuedKp = computed<KpHistoryItem | undefined>(() => {
    return kpHistory.value.find((item) =>
        ['SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN'].includes((item.status || '').toUpperCase())
    );
});

interface KpbDocumentItem {
    code: string;
    title: string;
    filename: string;
    url: string;
    description: string;
    badgeColor: string;
}

const showKpbModal = ref(false);
const showPanduan = ref(false);

const kpbDocuments: KpbDocumentItem[] = [
    {
        code: 'KP-B1',
        title: 'Kerangka Acuan',
        filename: 'KP-B1 - Kerangka Acuan.pdf',
        url: '/templates/' + encodeURIComponent('KP-B1 - Kerangka Acuan.pdf'),
        description: 'Formulir kerangka acuan dan rencana kerja yang disepakati bersama instansi/perusahaan.',
        badgeColor: 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border-rose-200 dark:border-rose-900',
    },
    {
        code: 'KP-B2',
        title: 'Log Harian',
        filename: 'KP-B2 - Log Harian.pdf',
        url: '/templates/' + encodeURIComponent('KP-B2 - Log Harian.pdf'),
        description: 'Formulir catatan log kegiatan harian yang ditandatangani pembimbing lapangan secara berkala.',
        badgeColor: 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border-rose-200 dark:border-rose-900',
    },
    {
        code: 'KP-B4',
        title: 'Penilaian Pembimbing Lapangan',
        filename: 'KP-B4 - Penilaian Pembimbing Lapangan.pdf',
        url: '/templates/' + encodeURIComponent('KP-B4 - Penilaian Pembimbing Lapangan.pdf'),
        description: 'Lembar evaluasi kedisiplinan dan nilai kinerja resmi dari pembimbing di instansi/perusahaan.',
        badgeColor: 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border-rose-200 dark:border-rose-900',
    },
    {
        code: 'Panduan',
        title: 'Panduan Penulisan Laporan KP',
        filename: 'Panduan Penulisan Laporan KP.pdf',
        url: '/templates/' + encodeURIComponent('Panduan Penulisan Laporan KP (Est. 2017).pdf'),
        description: 'Panduan penulisan laporan KP.',
        badgeColor: 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border-rose-200 dark:border-rose-900',
    },
];

const form = useForm({
    periode_id: props.active_periode?.id || (periodeOptions.value[0]?.id ?? ''),
    jenis_kp: 'KP' as 'PRA_KP' | 'KP',
    transkrip_nilai: null as File | null,
    dosen_wali_id: props.default_dosen_wali_id || '',
    rencana_topik: '',
    rencana_tgl_mulai: '',
    rencana_tgl_selesai: '',
    lokasi_kp_option: 'existing' as 'existing' | 'new',
    lokasi_kp_id: '' as string | number,
    new_nama_perusahaan: '',
    new_alamat_perusahaan: '',
    contact_person: '',
});

const transkripFileName = ref('');
function onTranskripChange(e: Event) {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        form.transkrip_nilai = target.files[0];
        transkripFileName.value = target.files[0].name;
    }
}

// Modal Balasan Perusahaan State
const showBalasanModal = ref(false);
const selectedKpFormForBalasan = ref<KpHistoryItem | null>(null);

const formBalasan = useForm({
    status_diterima_perusahaan: 'DITERIMA' as 'DITERIMA' | 'DITOLAK',
    tanggal_mulai_aktual: '',
    tanggal_selesai_aktual: '',
    bukti_balasan: null as File | null,
});

function openBalasanModal(item: KpHistoryItem) {
    selectedKpFormForBalasan.value = item;
    formBalasan.status_diterima_perusahaan = (item.status_diterima_perusahaan as any) || 'DITERIMA';
    formBalasan.tanggal_mulai_aktual = item.tanggal_mulai_aktual_raw || item.rencana_tgl_mulai || '';
    formBalasan.tanggal_selesai_aktual = item.tanggal_selesai_aktual_raw || item.rencana_tgl_selesai || '';
    formBalasan.bukti_balasan = null;
    showBalasanModal.value = true;
}

function closeBalasanModal() {
    showBalasanModal.value = false;
    selectedKpFormForBalasan.value = null;
    formBalasan.reset();
}

function submitBalasan() {
    if (!selectedKpFormForBalasan.value) return;

    formBalasan.post(`/mahasiswa/kp-pengajuan/${selectedKpFormForBalasan.value.id}/verifikasi-balasan`, {
        onSuccess: () => {
            closeBalasanModal();
            toast.success('Status balasan perusahaan berhasil disimpan.');
        },
        onError: () => {
            toast.error('Gagal menyimpan status balasan. Mohon periksa kembali inputan Anda.');
        },
    });
}

// KP-A2 Modal & Form state
const showKpA2Modal = ref(false);
const selectedKpFormForA2 = ref<KpHistoryItem | null>(null);

const formA2 = useForm({
    nama_mk: '',
    kelompok: '',
    nama_dosen: '',
});

function openKpA2Modal(item: KpHistoryItem) {
    selectedKpFormForA2.value = item;
    showKpA2Modal.value = true;
}

function closeKpA2Modal() {
    showKpA2Modal.value = false;
    selectedKpFormForA2.value = null;
    formA2.reset();
}

function submitKpA2() {
    if (!selectedKpFormForA2.value) return;
    formA2.post(`/mahasiswa/kp-pengajuan/${selectedKpFormForA2.value.id}/kp-a2`, {
        onSuccess: () => {
            formA2.reset();
            toast.success('Mata kuliah izin perkuliahan berhasil ditambahkan.');
            // Refresh selected object's list from props
            const updated = kpHistory.value.find((h) => h.id === selectedKpFormForA2.value?.id);
            if (updated) {
                selectedKpFormForA2.value = updated;
            }
        },
        onError: () => {
            toast.error('Gagal menambahkan mata kuliah. Mohon periksa kembali inputan Anda.');
        },
    });
}

function deleteKpA2(a2Id: number) {
    if (!confirm('Apakah Anda yakin ingin menghapus mata kuliah ini dari form KP-A2?')) return;
    router.delete(`/mahasiswa/kp-a2/${a2Id}`, {
        onSuccess: () => {
            toast.success('Mata kuliah berhasil dihapus.');
            const updated = kpHistory.value.find((h) => h.id === selectedKpFormForA2.value?.id);
            if (updated) {
                selectedKpFormForA2.value = updated;
            }
        },
        onError: () => {
            toast.error('Gagal menghapus mata kuliah.');
        },
    });
}

// Watch default props when loaded
watch(
    () => props.default_dosen_wali_id,
    (newVal) => {
        if (newVal && !form.dosen_wali_id) {
            form.dosen_wali_id = newVal;
        }
    }
);

function submitForm() {
    if (!form.transkrip_nilai) {
        toast.error('Harap unggah file Transkrip Nilai (PDF) terlebih dahulu.');
        return;
    }

    form.post('/mahasiswa/kp-pengajuan', {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            transkripFileName.value = '';
            form.lokasi_kp_option = 'existing';
            form.jenis_kp = 'KP';
            if (props.active_periode) form.periode_id = props.active_periode.id;
            if (props.default_dosen_wali_id) form.dosen_wali_id = props.default_dosen_wali_id;
            toast.success('Pengajuan Kerja Praktek (KP) berhasil disimpan.');
        },
        onError: () => {
            toast.error('Gagal mengajukan KP. Mohon periksa kembali form pengajuan Anda.');
        },
    });
}

function getStatusBadgeClass(status: string) {
    const st = (status || '').toUpperCase();
    switch (st) {
        case 'SURAT_DITERBITKAN':
        case 'SURAT_DITANDATANGANI':
        case 'SELESAI':
        case 'AKTIF':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300';
        case 'ONPROCESS':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300 border border-blue-200 dark:border-blue-800';
        case 'DITOLAK':
            return 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300';
        default:
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300';
    }
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Pengajuan KP', href: '/mahasiswa/kp-pengajuan' },
                ],
            },
            () => page,
        ),
});
</script>

<template>

    <Head title="Pengajuan Kerja Praktek (KP)" />

    <div class="flex flex-col gap-4 p-4 max-w-6xl md:p-6 mx-auto w-full">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b pb-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <Briefcase class="w-5 h-5 text-primary" />
                    Pengajuan Kerja Praktek (KP)
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Formulir pendaftaran KP, verifikasi dosen wali, cetak surat pengantar, dan pelaporan balasan
                    perusahaan.
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap self-start sm:self-auto">
                <Button type="button" variant="outline" size="sm" @click="showPanduan = !showPanduan"
                    class="h-8 text-xs gap-1.5 cursor-pointer">
                    <Info class="w-3.5 h-3.5 text-primary" />
                    <span>{{ showPanduan ? 'Tutup Panduan' : 'Panduan Surat' }}</span>
                </Button>
                <Button type="button" variant="outline" size="sm" @click="showKpbModal = true"
                    class="h-8 text-xs gap-1.5 cursor-pointer">
                    <FileDown class="w-3.5 h-3.5 text-rose-600 dark:text-rose-400" />
                    <span>Berkas KP</span>
                </Button>
                <Button as-child size="sm" variant="secondary" class="h-8 text-xs gap-1.5">
                    <Link href="/mahasiswa/logbook">
                        <BookOpen class="w-3.5 h-3.5 text-primary" />
                        <span>Logbook</span>
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Collapsible Concise Guide (on-demand) -->
        <div v-if="showPanduan" class="rounded-lg border border-border/70 bg-muted/30 p-3.5 text-xs space-y-2">
            <div class="font-semibold text-foreground flex items-center justify-between">
                <span class="flex items-center gap-1.5">
                    <FileCheck class="w-4 h-4 text-primary" /> Alur Penandatanganan Setelah Surat Terbit
                </span>
                <button type="button" @click="showPanduan = false"
                    class="text-muted-foreground hover:text-foreground cursor-pointer">
                    <X class="w-3.5 h-3.5" />
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-[11px] text-muted-foreground">
                <div class="p-2.5 rounded-md bg-card border border-border/60">
                    <strong class="text-foreground block mb-0.5">1. Cetak Mandiri</strong>
                    Cetak surat pengantar KP pada kertas HVS A4 putih polos.
                </div>
                <div class="p-2.5 rounded-md bg-card border border-border/60">
                    <strong class="text-foreground block mb-0.5">2. Paraf Koordinator</strong>
                    Temui Koordinator KP prodi dengan membawa cetak surat fisik untuk paraf.
                </div>
                <div class="p-2.5 rounded-md bg-card border border-border/60">
                    <strong class="text-foreground block mb-0.5">3. TTD Dekan (TU)</strong>
                    Bawa ke loket TU Fakultas untuk tanda tangan Dekan & stempel dinas.
                </div>
                <div class="p-2.5 rounded-md bg-card border border-border/60">
                    <strong class="text-foreground block mb-0.5">4. Serahkan & Lapor</strong>
                    Serahkan ke instansi lalu laporkan hasil jawaban via tombol Lapor Balasan.
                </div>
            </div>
        </div>

        <!-- Single Contextual Status Bar -->
        <div v-if="isAcceptedByCompany"
            class="p-3.5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 text-foreground flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-2.5 text-xs">
                <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                <div>
                    <span class="font-bold text-emerald-700 dark:text-emerald-300">KP Diterima Perusahaan — Aktif</span>
                    <p class="text-muted-foreground mt-0.5">
                        Anda dapat mencetak <strong>KP-A1</strong>, mengelola <strong>Form KP-A2</strong>, serta
                        mengunduh formulir <strong>KP-B</strong> pada tabel di bawah.
                    </p>
                </div>
            </div>
            <Button type="button" size="sm" variant="outline" @click="showKpbModal = true"
                class="h-8 text-xs gap-1.5 shrink-0 bg-background cursor-pointer">
                <FileDown class="w-3.5 h-3.5 text-rose-600 dark:text-rose-400" />
                <span>Unduh Form KP-B</span>
            </Button>
        </div>

        <div v-else-if="activeIssuedKp"
            class="p-3.5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 text-foreground flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-2.5 text-xs">
                <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                <div>
                    <span class="font-bold text-emerald-700 dark:text-emerald-300">
                        Surat Pengantar Terbit (No: {{ activeIssuedKp.nomor_surat || '-' }})
                    </span>
                    <p class="text-muted-foreground mt-0.5">
                        Cetak surat, minta paraf Koordinator &amp; TTD Dekan di TU, serahkan ke perusahaan, lalu
                        laporkan balasan.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <a v-if="activeIssuedKp.nomor_surat" :href="`/mahasiswa/kp-pengajuan/${activeIssuedKp.id}/cetak-surat`"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3 h-8 text-xs font-semibold rounded-md bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-colors">
                    <Printer class="w-3.5 h-3.5" />
                    <span>Cetak Surat</span>
                </a>
                <Button size="sm" @click="openBalasanModal(activeIssuedKp)" class="h-8 text-xs gap-1.5 cursor-pointer">
                    <Building2 class="w-3.5 h-3.5" />
                    <span>Lapor Balasan</span>
                </Button>
            </div>
        </div>

        <div v-else-if="hasActiveSubmission"
            class="p-3 rounded-lg border border-blue-500/30 bg-blue-500/10 text-foreground flex items-center gap-2.5 text-xs">
            <Clock class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" />
            <span>
                <strong class="text-blue-700 dark:text-blue-300">Pengajuan Diproses:</strong> Permohonan KP Anda sedang
                dalam tahap verifikasi atau penerbitan surat. Pantau detailnya di tabel riwayat.
            </span>
        </div>
        <!-- Grid Layout: Form (Left, hidden when active submission exists) & History Table (Right) -->

        <!-- Right Column: Riwayat Pengajuan KP (Full width if active submission exists) -->
        <div :class="[hasActiveSubmission ? 'md:col-span-6' : 'md:col-span-3', 'space-y-4']">
            <div class="rounded-xl border border-border/70 bg-card text-card-foreground shadow-xs">
                <div class="flex items-center justify-between border-b px-4 py-3">
                    <div>
                        <h2 class="text-sm font-bold flex items-center gap-2 text-foreground">
                            <Briefcase class="w-4 h-4 text-primary" />
                            Riwayat Pengajuan KP ({{ kpHistory.length }})
                        </h2>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            Status permohonan KP dan dokumen cetak resmi.
                        </p>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="kpHistory.length === 0" class="p-8 text-center">
                    <Briefcase class="w-8 h-8 text-muted-foreground mx-auto mb-2 opacity-50" />
                    <p class="text-xs font-semibold text-foreground">Belum Ada Pengajuan KP</p>
                    <p class="text-[11px] text-muted-foreground mt-0.5">
                        Silakan isi formulir di samping untuk mengajukan permohonan KP baru.
                    </p>
                </div>

                <!-- KP History Table -->
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b bg-muted/40">
                                <th
                                    class="px-4 py-2.5 text-left font-semibold text-muted-foreground uppercase tracking-wider text-[10px]">
                                    #</th>
                                <th
                                    class="px-4 py-2.5 text-left font-semibold text-muted-foreground uppercase tracking-wider text-[10px]">
                                    Periode</th>
                                <th
                                    class="px-4 py-2.5 text-left font-semibold text-muted-foreground uppercase tracking-wider text-[10px]">
                                    Perusahaan</th>
                                <th
                                    class="px-4 py-2.5 text-left font-semibold text-muted-foreground uppercase tracking-wider text-[10px]">
                                    Topik</th>
                                <th
                                    class="px-4 py-2.5 text-left font-semibold text-muted-foreground uppercase tracking-wider text-[10px]">
                                    Tgl Rencana</th>
                                <th
                                    class="px-4 py-2.5 text-left font-semibold text-muted-foreground uppercase tracking-wider text-[10px]">
                                    Status</th>
                                <th
                                    class="px-4 py-2.5 text-left font-semibold text-muted-foreground uppercase tracking-wider text-[10px]">
                                    Cetak & Dokumen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="(item, index) in kpHistory" :key="item.id"
                                class="hover:bg-muted/30 transition-colors">
                                <td class="px-4 py-3 text-muted-foreground font-mono text-[10px]">{{ index + 1 }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-mono font-bold text-[10px] text-primary">{{ item.periode_label
                                    }}</div>
                                    <span :class="[
                                        'inline-block px-1.5 py-0.5 mt-0.5 rounded text-[9px] font-bold uppercase',
                                        item.jenis_kp === 'PRA_KP'
                                            ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                            : 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300'
                                    ]">
                                        {{ item.jenis_kp === 'PRA_KP' ? 'Pra KP (Smt 5)' : 'KP (Smt ≥ 6)' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-foreground leading-tight">{{ item.nama_perusahaan
                                    }}</div>
                                    <div class="text-[10px] text-muted-foreground mt-0.5">{{ item.alamat_perusahaan
                                    }}</div>
                                </td>
                                <td class="px-4 py-3 max-w-[160px]">
                                    <p class="truncate text-foreground font-medium" :title="item.rencana_topik">{{
                                        item.rencana_topik }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted-foreground text-[10px]">
                                    {{ item.rencana_tgl_mulai }}<br />s/d {{ item.rencana_tgl_selesai }}
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="[
                                        'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide',
                                        getStatusBadgeClass(item.status)
                                    ]">
                                        <Clock class="w-2.5 h-2.5" />
                                        {{ item.status_label }}
                                    </span>
                                </td>
                                <!-- Aksi / Cetak Dokumen / Lapor Balasan -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <!-- 1. Jika sudah DITERIMA / AKTIF / SELESAI -> Cetak KP-A1 & Form KP-A2 + Edit Balasan -->
                                        <template
                                            v-if="item.status_diterima_perusahaan === 'DITERIMA' || item.status === 'AKTIF' || item.status === 'SELESAI'">
                                            <a v-if="item.nomor_surat"
                                                :href="`/mahasiswa/kp-pengajuan/${item.id}/cetak-surat`" target="_blank"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold bg-primary hover:bg-primary/90 text-primary-foreground rounded-md transition-colors cursor-pointer shadow-2xs"
                                                title="Cetak Surat Permohonan KP Resmi">
                                                <Printer class="w-3 h-3" />
                                                <span>Surat KP</span>
                                            </a>
                                            <a :href="`/mahasiswa/kp-pengajuan/${item.id}/cetak-kpa1`" target="_blank"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-md transition-colors cursor-pointer shadow-2xs"
                                                title="Cetak Form KP-A1">
                                                <Printer class="w-3 h-3" />
                                                <span>Cetak KP-A1</span>
                                            </a>
                                            <button @click="openKpA2Modal(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold bg-blue-600 hover:bg-blue-700 text-white rounded-md transition-colors cursor-pointer shadow-2xs"
                                                title="Form KP-A2 (Surat Izin Perkuliahan)">
                                                <FileCheck class="w-3 h-3" />
                                                <span>Form KP-A2</span>
                                            </button>
                                            <button type="button" @click="showKpbModal = true"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-md transition-colors cursor-pointer shadow-2xs"
                                                title="Unduh Form Bimbingan & Evaluasi KP (Form KP-B)">
                                                <FileDown class="w-3 h-3" />
                                                <span>Berkas KP</span>
                                            </button>
                                            <button @click="openBalasanModal(item)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold bg-secondary text-secondary-foreground hover:bg-secondary/80 border rounded-md transition-colors cursor-pointer shadow-2xs"
                                                title="Perbarui Status Balasan Perusahaan">
                                                <Building2 class="w-3 h-3" />
                                                <span>Edit Balasan</span>
                                            </button>
                                        </template>

                                        <!-- 2. Jika Surat Diterbitkan (atau data historis Menunggu Balasan) -> Tombol Cetak Surat & Lapor Balasan -->
                                        <template
                                            v-else-if="['SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN'].includes((item.status || '').toUpperCase())">
                                            <a v-if="item.nomor_surat"
                                                :href="`/mahasiswa/kp-pengajuan/${item.id}/cetak-surat`" target="_blank"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold bg-primary hover:bg-primary/90 text-primary-foreground rounded-md transition-colors cursor-pointer shadow-xs"
                                                title="Cetak Surat Permohonan KP Resmi">
                                                <Printer class="w-3.5 h-3.5" />
                                                <span>Cetak Surat KP</span>
                                            </a>
                                            <button @click="openBalasanModal(item)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-md transition-colors cursor-pointer shadow-xs"
                                                title="Lapor Status Balasan Dari Perusahaan">
                                                <Building2 class="w-3.5 h-3.5" />
                                                <span>Lapor Balasan</span>
                                            </button>
                                        </template>

                                        <!-- 3. Jika On Process (Nomor surat sudah diinput, menunggu proses notify / penandatanganan) -->
                                        <span v-else-if="(item.status || '').toUpperCase() === 'ONPROCESS'"
                                            class="text-[11px] text-blue-700 dark:text-blue-300 font-semibold flex items-center gap-1.5 bg-blue-50 dark:bg-blue-950/40 px-2.5 py-1 rounded-md border border-blue-200 dark:border-blue-900/60">
                                            <Clock class="w-3 h-3 text-blue-600" />
                                            <span>On Process (Penandatanganan Surat)</span>
                                        </span>

                                        <!-- 4. Jika belum terbit surat -> Pesan Menunggu Surat -->
                                        <span v-else
                                            class="text-[11px] text-muted-foreground italic flex items-center gap-1">
                                            <Clock class="w-3 h-3 text-amber-500" />
                                            <span>Menunggu Surat Diterbitkan</span>
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- Left Column: Form Pengajuan KP (Hidden if active submission exists) -->
        <div v-if="!hasActiveSubmission" class="md:col-span-3 mt-4 space-y-4">
            <!-- Warning if no active period -->
            <div v-if="!active_periode"
                class="p-3 rounded-lg border border-amber-500/30 bg-amber-500/10 text-amber-800 dark:text-amber-200 text-xs flex items-center gap-2">
                <AlertTriangle class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <span>Tidak ada <strong>Periode Akademik Aktif</strong>. Pendaftaran KP sementara dikunci.</span>
            </div>

            <!-- Form Pengajuan KP -->
            <div class="rounded-xl border border-border/70 bg-card text-card-foreground shadow-xs p-4 space-y-4">
                <div class="border-b pb-2.5">
                    <h2 class="text-sm font-bold flex items-center gap-2 text-foreground">
                        <FileText class="w-4 h-4 text-primary" />
                        Formulir Pengajuan KP
                    </h2>
                    <p class="text-[11px] text-muted-foreground mt-0.5">
                        Unggah transkrip nilai resmi (PDF) &amp; lengkapi rencana instansi untuk diverifikasi Dosen
                        Wali.
                    </p>
                </div>

                <!-- Lock Notice if already submitted active form -->
                <div v-if="has_active_form"
                    class="p-4 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs text-emerald-900 dark:text-emerald-200 space-y-2">
                    <div class="font-bold flex items-center gap-1.5 text-emerald-800 dark:text-emerald-300">
                        <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                        <span>Pengajuan KP Telah Dikirim!</span>
                    </div>
                    <p class="text-[11px] leading-relaxed">
                        Anda sudah mengirimkan pengajuan KP pada periode ini. Pengajuan Anda saat ini sedang
                        diproses oleh Dosen Wali / Koordinator. Status lengkap dapat dilihat pada daftar di
                        sebelah kanan.
                    </p>
                </div>

                <!-- Form Input -->
                <form v-else @submit.prevent="submitForm" class="space-y-4">
                    <!-- Opsi Jenis Pendaftaran: Pra KP vs KP -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold flex items-center gap-1">
                            <Briefcase class="w-3.5 h-3.5 text-primary" />
                            Jenis Pendaftaran <span class="text-destructive">*</span>
                        </Label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <label :class="[
                                'flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-all text-xs',
                                form.jenis_kp === 'PRA_KP'
                                    ? 'border-primary bg-primary/5 text-primary font-semibold shadow-xs ring-1 ring-primary'
                                    : 'border-input hover:bg-accent text-muted-foreground'
                            ]">
                                <input type="radio" v-model="form.jenis_kp" value="PRA_KP" class="sr-only" />
                                <Clock class="w-4 h-4 mt-0.5 shrink-0 text-amber-500" />
                                <div>
                                    <div class="font-bold text-foreground">Pra KP (Semester 5)</div>
                                    <div class="text-[11px] text-muted-foreground">Persiapan usulan awal mahasiswa
                                        semester 5.
                                    </div>
                                </div>
                            </label>

                            <label :class="[
                                'flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-all text-xs',
                                form.jenis_kp === 'KP'
                                    ? 'border-primary bg-primary/5 text-primary font-semibold shadow-xs ring-1 ring-primary'
                                    : 'border-input hover:bg-accent text-muted-foreground'
                            ]">
                                <input type="radio" v-model="form.jenis_kp" value="KP" class="sr-only" />
                                <CheckCircle2 class="w-4 h-4 mt-0.5 shrink-0 text-emerald-500" />
                                <div>
                                    <div class="font-bold text-foreground">Kerja Praktik (Semester ≥ 6)</div>
                                    <div class="text-[11px] text-muted-foreground">Kerja Praktik reguler mahasiswa
                                        semester 6 ke
                                        atas.</div>
                                </div>
                            </label>
                        </div>
                        <span v-if="form.errors.jenis_kp" class="text-[11px] text-destructive block">
                            {{ form.errors.jenis_kp }}
                        </span>
                    </div>

                    <!-- Upload Transkrip Nilai (PDF) -->
                    <div class="space-y-1.5">
                        <Label for="transkrip_nilai" class="text-xs font-semibold flex items-center gap-1">
                            <FileText class="w-3.5 h-3.5 text-primary" />
                            Unggah Transkrip Nilai (PDF) <span class="text-destructive">*</span>
                        </Label>
                        <input id="transkrip_nilai" type="file" accept=".pdf,application/pdf"
                            @change="onTranskripChange" required
                            class="w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-primary-foreground hover:file:bg-primary/90 cursor-pointer border rounded-lg p-1.5 bg-background" />
                        <p class="text-[10px] text-muted-foreground">
                            Format wajib PDF resmi dari SIAKAD (maks. 5 MB). Sistem akan membaca nilai IPK, SKS, &
                            matakuliah
                            secara otomatis untuk diverifikasi Dosen Wali.
                        </p>
                        <span v-if="form.errors.transkrip_nilai" class="text-[11px] text-destructive block">
                            {{ form.errors.transkrip_nilai }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-2">
                        <div class="space-y-1.5">
                            <Label for="periode_id" class="text-xs font-semibold flex items-center gap-1">
                                <CalendarIcon class="w-3.5 h-3.5 text-primary" />
                                Periode Akademik <span class="text-destructive">*</span>
                            </Label>
                            <select id="periode_id" v-model="form.periode_id" required
                                class="w-full h-9 px-3 text-xs rounded-lg border border-input bg-background focus:outline-none focus:ring-1 focus:ring-primary">
                                <option value="" disabled>-- Pilih Periode Akademik --</option>
                                <option v-for="period in periodeOptions" :key="period.id" :value="period.id">
                                    {{ period.label }}
                                </option>
                            </select>
                            <span v-if="form.errors.periode_id" class="text-[11px] text-destructive block">
                                {{ form.errors.periode_id }}
                            </span>
                        </div>

                        <!-- Select Dosen Wali -->
                        <div class="space-y-1.5">
                            <Label for="dosen_wali_id" class="text-xs font-semibold flex items-center gap-1">
                                <UserCheck class="w-3.5 h-3.5 text-primary" />
                                Dosen Wali <span class="text-destructive">*</span>
                            </Label>
                            <SearchableSelect v-model="form.dosen_wali_id" :options="dosenSelectOptions"
                                placeholder="-- Pilih Dosen Wali --" :error="form.errors.dosen_wali_id"
                                trigger-class="h-9 text-xs rounded-lg" />
                            <span v-if="form.errors.dosen_wali_id" class="text-[11px] text-destructive block">
                                {{ form.errors.dosen_wali_id }}
                            </span>
                        </div>
                    </div>
                    <!-- Select Periode Akademik -->


                    <!-- Rencana Topik KP -->
                    <div class="space-y-1.5">
                        <Label for="rencana_topik" class="text-xs font-semibold">
                            Rencana Topik / Judul KP <span class="text-destructive">*</span>
                        </Label>
                        <textarea id="rencana_topik" v-model="form.rencana_topik" rows="3"
                            placeholder="Contoh: Pengembangan Sistem Informasi Management Stok Gudang Berbasis Web..."
                            required
                            class="w-full p-2.5 text-xs rounded-lg border border-input bg-background focus:outline-none focus:ring-1 focus:ring-primary"></textarea>
                        <span v-if="form.errors.rencana_topik" class="text-[11px] text-destructive block">
                            {{ form.errors.rencana_topik }}
                        </span>
                    </div>

                    <!-- Rencana Tanggal Mulai & Tanggal Selesai -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label for="rencana_tgl_mulai" class="text-xs font-semibold">
                                Rencana Tanggal Mulai <span class="text-destructive">*</span>
                            </Label>
                            <Input id="rencana_tgl_mulai" v-model="form.rencana_tgl_mulai" type="date" required
                                class="h-9 text-xs" />
                            <span v-if="form.errors.rencana_tgl_mulai" class="text-[11px] text-destructive block">
                                {{ form.errors.rencana_tgl_mulai }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="rencana_tgl_selesai" class="text-xs font-semibold">
                                Rencana Tanggal Selesai <span class="text-destructive">*</span>
                            </Label>
                            <Input id="rencana_tgl_selesai" v-model="form.rencana_tgl_selesai" type="date" required
                                class="h-9 text-xs" />
                            <span v-if="form.errors.rencana_tgl_selesai" class="text-[11px] text-destructive block">
                                {{ form.errors.rencana_tgl_selesai }}
                            </span>
                        </div>
                    </div>

                    <!-- Lokasi Perusahaan Selection Mode -->
                    <div class="space-y-2 pt-2 border-t border-border/60">
                        <Label class="text-xs font-semibold flex items-center gap-1">
                            <Building2 class="w-3.5 h-3.5 text-primary" />
                            Lokasi Perusahaan <span class="text-destructive">*</span>
                        </Label>

                        <div class="grid grid-cols-2 gap-2">
                            <label :class="[
                                'flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition-all text-xs font-medium',
                                form.lokasi_kp_option === 'existing'
                                    ? 'border-primary bg-primary/5 text-primary font-bold shadow-xs'
                                    : 'border-input hover:bg-accent'
                            ]">
                                <input type="radio" v-model="form.lokasi_kp_option" value="existing" class="sr-only" />
                                <Building2 class="w-4 h-4 text-primary shrink-0" />
                                <span>Pilih Dari Daftar</span>
                            </label>

                            <label :class="[
                                'flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition-all text-xs font-medium',
                                form.lokasi_kp_option === 'new'
                                    ? 'border-primary bg-primary/5 text-primary font-bold shadow-xs'
                                    : 'border-input hover:bg-accent'
                            ]">
                                <input type="radio" v-model="form.lokasi_kp_option" value="new" class="sr-only" />
                                <PlusCircle class="w-4 h-4 text-primary shrink-0" />
                                <span>Tambah Baru</span>
                            </label>
                        </div>

                        <!-- Mode Existing: Select Lokasi KP -->
                        <div v-if="form.lokasi_kp_option === 'existing'" class="space-y-1.5 pt-1">
                            <SearchableSelect v-model="form.lokasi_kp_id" :options="lokasiKpSelectOptions"
                                placeholder="-- Pilih Perusahaan --" :error="form.errors.lokasi_kp_id"
                                trigger-class="h-9 text-xs rounded-lg" />
                            <span v-if="form.errors.lokasi_kp_id" class="text-[11px] text-destructive block">
                                {{ form.errors.lokasi_kp_id }}
                            </span>
                        </div>

                        <!-- Mode New: Input Nama & Alamat Perusahaan Baru -->
                        <div v-else class="space-y-3 p-3 bg-muted/40 rounded-lg border border-primary/20 pt-2">
                            <div class="space-y-1">
                                <Label for="new_nama_perusahaan" class="text-[11px] font-semibold">
                                    Nama Perusahaan Baru <span class="text-destructive">*</span>
                                </Label>
                                <Input id="new_nama_perusahaan" v-model="form.new_nama_perusahaan"
                                    placeholder="Contoh: PT Telekomunikasi Indonesia Tbk"
                                    class="h-8 text-xs bg-background" />
                                <span v-if="form.errors.new_nama_perusahaan" class="text-[11px] text-destructive block">
                                    {{ form.errors.new_nama_perusahaan }}
                                </span>
                            </div>

                            <div class="space-y-1">
                                <Label for="new_alamat_perusahaan" class="text-[11px] font-semibold">
                                    Alamat Lengkap Perusahaan <span class="text-destructive">*</span>
                                </Label>
                                <textarea id="new_alamat_perusahaan" v-model="form.new_alamat_perusahaan" rows="2"
                                    placeholder="Contoh: Jl. Pahlawan No. 12, Kota Semarang"
                                    class="w-full p-2 text-xs rounded-lg border border-input bg-background focus:outline-none focus:ring-1 focus:ring-primary"></textarea>
                                <span v-if="form.errors.new_alamat_perusahaan"
                                    class="text-[11px] text-destructive block">
                                    {{ form.errors.new_alamat_perusahaan }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Person -->
                    <div class="space-y-1.5">
                        <Label for="contact_person" class="text-xs font-semibold flex items-center gap-1">
                            <PhoneCall class="w-3.5 h-3.5 text-primary" />
                            Contact Person <span class="text-destructive">*</span>
                        </Label>
                        <Input id="contact_person" v-model="form.contact_person"
                            placeholder="Contoh: Budi Santoso - 081234567890" required class="h-9 text-xs" />
                        <span v-if="form.errors.contact_person" class="text-[11px] text-destructive block">
                            {{ form.errors.contact_person }}
                        </span>
                    </div>

                    <!-- Submit Button -->
                    <Button type="submit" :disabled="form.processing || !active_periode"
                        class="w-full h-9 text-xs font-semibold cursor-pointer flex items-center justify-center gap-1.5 mt-2">
                        <Send class="w-3.5 h-3.5" />
                        <span>{{ form.processing ? 'Memproses Pengajuan...' : 'Kirim Pengajuan KP' }}</span>
                    </Button>
                </form>
            </div>
        </div>



        <!-- Modal Form KP-A2 (Izin Perkuliahan) -->
        <div v-if="showKpA2Modal && selectedKpFormForA2"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div
                class="bg-card text-card-foreground border rounded-xl shadow-2xl max-w-2xl w-full p-5 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                            <FileText class="w-4 h-4 text-primary" />
                            Form KP-A2: Surat Keterangan Izin Perkuliahan
                        </h3>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            Kelola daftar mata kuliah yang Anda ajukan izin tidak mengikuti perkuliahan selama
                            melaksanakan KP.
                        </p>
                    </div>
                    <button @click="closeKpA2Modal"
                        class="p-1 rounded-lg text-muted-foreground hover:bg-accent text-xs cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Form Tambah Mata Kuliah -->
                <form @submit.prevent="submitKpA2" class="p-3 bg-muted/40 rounded-lg border space-y-3">
                    <h4 class="text-xs font-bold text-gray-800 dark:text-gray-200">Tambah Mata Kuliah Izin</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div class="space-y-1">
                            <Label for="a2_nama_mk" class="text-[11px] font-semibold">Nama Mata Kuliah <span
                                    class="text-destructive">*</span></Label>
                            <Input id="a2_nama_mk" v-model="formA2.nama_mk" placeholder="Contoh: Pemrograman Web"
                                required class="h-8 text-xs bg-background" />
                            <span v-if="formA2.errors.nama_mk" class="text-[10px] text-destructive block">{{
                                formA2.errors.nama_mk }}</span>
                        </div>
                        <div class="space-y-1">
                            <Label for="a2_kelompok" class="text-[11px] font-semibold">Kelompok <span
                                    class="text-destructive">*</span></Label>
                            <Input id="a2_kelompok" v-model="formA2.kelompok" placeholder="Contoh: A11.4401" required
                                class="h-8 text-xs bg-background" />
                            <span v-if="formA2.errors.kelompok" class="text-[10px] text-destructive block">{{
                                formA2.errors.kelompok }}</span>
                        </div>
                        <div class="space-y-1">
                            <Label for="a2_nama_dosen" class="text-[11px] font-semibold">Nama Dosen Pengampu <span
                                    class="text-destructive">*</span></Label>
                            <Input id="a2_nama_dosen" v-model="formA2.nama_dosen" placeholder="Contoh: Dr. Budi, M.Kom"
                                required class="h-8 text-xs bg-background" />
                            <span v-if="formA2.errors.nama_dosen" class="text-[10px] text-destructive block">{{
                                formA2.errors.nama_dosen }}</span>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <Button type="submit" :disabled="formA2.processing"
                            class="h-7 text-xs font-medium cursor-pointer flex items-center gap-1">
                            <Plus class="w-3.5 h-3.5" />
                            <span>{{ formA2.processing ? 'Menyimpan...' : 'Tambah Mata Kuliah' }}</span>
                        </Button>
                    </div>
                </form>

                <!-- Tabel Mata Kuliah Terdaftar -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold text-gray-800 dark:text-gray-200">
                            Daftar Mata Kuliah Izin ({{ selectedKpFormForA2.kp_a2_list?.length || 0 }})
                        </h4>
                        <a :href="`/mahasiswa/kp-pengajuan/${selectedKpFormForA2.id}/cetak-kpa2`" target="_blank"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors cursor-pointer shadow-xs">
                            <Printer class="w-3.5 h-3.5" />
                            <span>Cetak Form KP-A2</span>
                        </a>
                    </div>

                    <div v-if="!selectedKpFormForA2.kp_a2_list || selectedKpFormForA2.kp_a2_list.length === 0"
                        class="p-6 text-center border rounded-lg bg-muted/20 text-xs text-muted-foreground">
                        Belum ada mata kuliah yang ditambahkan untuk form KP-A2. Silakan isi form di atas.
                    </div>

                    <div v-else class="border rounded-lg overflow-hidden">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="bg-muted/50 border-b">
                                    <th class="p-2 text-left w-10">No</th>
                                    <th class="p-2 text-left">Nama Mata Kuliah</th>
                                    <th class="p-2 text-left w-24">Kelompok</th>
                                    <th class="p-2 text-left">Dosen Pengampu</th>
                                    <th class="p-2 text-center w-16">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="(mk, idx) in selectedKpFormForA2.kp_a2_list" :key="mk.id">
                                    <td class="p-2 text-muted-foreground font-mono text-[11px]">{{ idx + 1 }}</td>
                                    <td class="p-2 font-medium">{{ mk.nama_mk }}</td>
                                    <td class="p-2 font-mono text-[11px]">{{ mk.kelompok }}</td>
                                    <td class="p-2">{{ mk.nama_dosen }}</td>
                                    <td class="p-2 text-center">
                                        <button @click="deleteKpA2(mk.id)"
                                            class="text-destructive hover:text-red-700 p-1 rounded hover:bg-destructive/10 cursor-pointer"
                                            title="Hapus">
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex justify-end pt-2 border-t">
                    <Button variant="outline" @click="closeKpA2Modal" class="h-8 text-xs cursor-pointer">
                        Tutup
                    </Button>
                </div>
            </div>
        </div>

        <!-- Modal Form Lapor Balasan Perusahaan -->
        <div v-if="showBalasanModal && selectedKpFormForBalasan"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div
                class="bg-card text-card-foreground border rounded-xl shadow-2xl max-w-lg w-full p-5 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                            <Building2 class="w-4 h-4 text-primary" />
                            Lapor Status Balasan Perusahaan
                        </h3>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            Perusahaan: <strong class="text-foreground">{{ selectedKpFormForBalasan.nama_perusahaan
                            }}</strong>
                        </p>
                    </div>
                    <button @click="closeBalasanModal"
                        class="p-1 rounded-lg text-muted-foreground hover:bg-accent text-xs cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitBalasan" class="space-y-4">
                    <!-- Status Balasan (DITERIMA / DITOLAK) -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold">
                            Status Jawaban Perusahaan <span class="text-destructive">*</span>
                        </Label>
                        <div class="grid grid-cols-2 gap-2">
                            <label :class="[
                                'flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition-all text-xs font-medium',
                                formBalasan.status_diterima_perusahaan === 'DITERIMA'
                                    ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 font-bold shadow-xs'
                                    : 'border-input hover:bg-accent'
                            ]">
                                <input type="radio" v-model="formBalasan.status_diterima_perusahaan" value="DITERIMA"
                                    class="sr-only" />
                                <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                                <span>DITERIMA</span>
                            </label>

                            <label :class="[
                                'flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition-all text-xs font-medium',
                                formBalasan.status_diterima_perusahaan === 'DITOLAK'
                                    ? 'border-rose-500 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 font-bold shadow-xs'
                                    : 'border-input hover:bg-accent'
                            ]">
                                <input type="radio" v-model="formBalasan.status_diterima_perusahaan" value="DITOLAK"
                                    class="sr-only" />
                                <XCircle class="w-4 h-4 text-rose-600 shrink-0" />
                                <span>DITOLAK</span>
                            </label>
                        </div>
                    </div>

                    <!-- Tanggal Mulai & Selesai Aktual -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label for="tgl_mulai_aktual" class="text-xs font-semibold">
                                Tanggal Mulai Aktual <span class="text-destructive">*</span>
                            </Label>
                            <Input id="tgl_mulai_aktual" v-model="formBalasan.tanggal_mulai_aktual" type="date" required
                                class="h-9 text-xs" />
                            <span v-if="formBalasan.errors.tanggal_mulai_aktual"
                                class="text-[10px] text-destructive block">
                                {{ formBalasan.errors.tanggal_mulai_aktual }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="tgl_selesai_aktual" class="text-xs font-semibold">
                                Tanggal Selesai Aktual <span class="text-destructive">*</span>
                            </Label>
                            <Input id="tgl_selesai_aktual" v-model="formBalasan.tanggal_selesai_aktual" type="date"
                                required class="h-9 text-xs" />
                            <span v-if="formBalasan.errors.tanggal_selesai_aktual"
                                class="text-[10px] text-destructive block">
                                {{ formBalasan.errors.tanggal_selesai_aktual }}
                            </span>
                        </div>
                    </div>

                    <!-- Upload File Bukti Surat Balasan -->
                    <div class="space-y-1.5">
                        <Label for="bukti_balasan" class="text-xs font-semibold">
                            Unggah Berkas Surat Balasan (PDF / Image)
                        </Label>
                        <input id="bukti_balasan" type="file" accept=".pdf,.jpg,.jpeg,.png"
                            @change="(e: any) => formBalasan.bukti_balasan = e.target.files[0] || null"
                            class="w-full text-xs text-muted-foreground file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 border rounded-lg cursor-pointer p-1" />
                        <p class="text-[10px] text-muted-foreground">Format: PDF, JPG, JPEG, PNG (Maks 5MB)</p>
                        <span v-if="formBalasan.errors.bukti_balasan" class="text-[10px] text-destructive block">
                            {{ formBalasan.errors.bukti_balasan }}
                        </span>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t">
                        <Button type="button" variant="outline" size="sm" @click="closeBalasanModal"
                            class="h-8 text-xs cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="formBalasan.processing"
                            class="h-8 text-xs font-semibold cursor-pointer gap-1.5">
                            <Send class="w-3.5 h-3.5" />
                            <span>{{ formBalasan.processing ? 'Menyimpan...' : 'Simpan Status Balasan' }}</span>
                        </Button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Download Dokumen Form KP-B -->
        <div v-if="showKpbModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs animate-in fade-in">
            <div
                class="bg-card text-card-foreground border rounded-xl shadow-lg w-full max-w-xl p-5 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b pb-3">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <FileDown class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">
                                Unduh Form Bimbingan &amp; Evaluasi KP (Form KP-B)
                            </h3>
                            <p class="text-[11px] text-muted-foreground mt-0.5">
                                Formulir resmi untuk kelengkapan bimbingan dan penilaian Kerja Praktek.
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="showKpbModal = false"
                        class="text-muted-foreground hover:text-foreground cursor-pointer p-1 rounded-md hover:bg-muted">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-3">
                    <div v-for="doc in kpbDocuments" :key="doc.code"
                        class="p-3.5 rounded-lg border border-rose-100 dark:border-rose-900/40 bg-muted/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-rose-300 dark:hover:border-rose-800 transition-colors">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span
                                    :class="['inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border', doc.badgeColor]">
                                    {{ doc.code }}
                                </span>
                                <h4 class="text-xs font-bold text-gray-900 dark:text-gray-100">
                                    {{ doc.title }}
                                </h4>
                            </div>
                            <p class="text-[11px] text-muted-foreground">
                                {{ doc.description }}
                            </p>
                        </div>
                        <a :href="doc.url" target="_blank" download
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white shrink-0 shadow-2xs transition-colors cursor-pointer">
                            <Download class="w-3.5 h-3.5" />
                            <span>Unduh {{ doc.code }}</span>
                        </a>
                    </div>
                </div>

                <div class="flex justify-end pt-2 border-t">
                    <Button type="button" variant="outline" size="sm" @click="showKpbModal = false"
                        class="text-xs cursor-pointer">
                        Tutup
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>