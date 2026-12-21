<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    BookOpen,
    Users,
    Send,
    Printer,
    ExternalLink,
    Clock,
    CheckCircle2,
    AlertTriangle,
    FileText,
    Info,
    MessageSquare,
    User,
    Link2,
    Layers,
    Edit,
    UploadCloud,
    XCircle,
    FileCheck,
    ShieldCheck,
    Calendar,
    MapPin,
    ChevronDown,
    ChevronUp,
    Star,
    MinusCircle,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

// ==============================================================================
// TYPE DEFINITIONS
// ==============================================================================

interface UserKelompokItem {
    id: number;
    nama_kelompok: string;
    matakuliah_kode: string;
    matakuliah_nama: string;
    label: string;
}

interface GroupMember {
    id: number;
    name: string;
    npp_nim: string;
    email: string;
}

interface KelompokInfo {
    id: number;
    nama_kelompok: string;
    judul_proyek?: string | null;
    matakuliah_kode: string;
    matakuliah_nama: string;
    dosen_name: string;
    anggota: GroupMember[];
}

interface KomponenOption {
    id: number;
    komponen: string;
    urutan: number;
    status: 'unsubmitted' | 'pending' | 'diterima' | 'revisi';
    status_label: string;
    is_disabled: boolean;
    catatan_revisi?: string | null;
}

interface LogbookHistoryItem {
    id: number;
    bimbingan_komponen: string;
    bimbingan_urutan: number;
    mahasiswa_name: string;
    mahasiswa_nim: string;
    deskripsi: string;
    link_drive: string;
    created_at: string;
    status: 'pending' | 'diterima' | 'revisi';
    catatan?: string | null;
    dosen_name?: string | null;
    reviewed_at?: string | null;
}

interface BerkasUjianInfo {
    id: number;
    link_berkas: string;
    status: 'pending' | 'verified' | 'not_verified';
    catatan?: string | null;
    updated_at?: string | null;
}

interface EvaluasiDosenMahasiswa {
    dosen_name: string;
    hasil_penilaian?: 'M' | 'BM' | 'TR' | null;
    is_layak: boolean;
    catatan?: string | null;
}

interface SubKomponenBreakdownMahasiswa {
    id: number;
    sub_komponen: string;
    is_kritis: boolean;
    evaluasi_dosen?: EvaluasiDosenMahasiswa[];
}

interface KomponenBreakdownMahasiswa {
    id: number;
    komponen: string;
    subs?: SubKomponenBreakdownMahasiswa[];
    evaluasi_dosen?: EvaluasiDosenMahasiswa[];
}

interface TimPengujiMahasiswa {
    name: string;
    peran: string;
}

interface UjiKelayakanInfo {
    id: number;
    tanggal_uji: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    ketua_penguji_name: string;
    tim_penguji: TimPengujiMahasiswa[];
    status_final: string;
    catatan_final?: string | null;
    revisi_wajib?: string | null;
    batas_penyelesaian?: string | null;
    decided_at?: string | null;
    komponen_breakdown: KomponenBreakdownMahasiswa[];
}

// ==============================================================================
// PROPS & COMPUTED
// ==============================================================================

const props = defineProps<{
    has_kelompok: boolean;
    user_kelompoks?: UserKelompokItem[];
    selected_kelompok_id?: number | null;
    kelompok?: KelompokInfo | null;
    komponen_options?: KomponenOption[];
    logbook_history?: LogbookHistoryItem[];
    can_print?: boolean;
    berkas_ujian?: BerkasUjianInfo | null;
    uji_kelayakan_info?: UjiKelayakanInfo | null;
}>();

const userKelompoks = computed<UserKelompokItem[]>(() => props.user_kelompoks || []);
const komponenOptions = computed<KomponenOption[]>(() => props.komponen_options || []);
const logbookHistory = computed<LogbookHistoryItem[]>(() => props.logbook_history || []);

const activeKelompokId = ref<number | string>(props.selected_kelompok_id || '');

watch(
    () => props.selected_kelompok_id,
    (newVal) => {
        if (newVal) {
            activeKelompokId.value = newVal;
        }
    }
);

function switchKelompok(e: Event) {
    const target = e.target as HTMLSelectElement;
    const selectedId = target.value;
    if (selectedId) {
        router.get(
            '/mahasiswa/logbook',
            { kelompok_id: selectedId },
            { preserveState: true, preserveScroll: true }
        );
    }
}

function handleCetakLogbook() {
    const kId = props.selected_kelompok_id || props.kelompok?.id;
    if (kId) {
        router.get('/mahasiswa/logbook/cetak', { kelompok_id: kId });
    }
}

// ==============================================================================
// TAB NAVIGATION STATE
// Berkas Ujian / Uji Kelayakan / Riwayat Logbook dipisah jadi tab supaya
// halaman tidak menumpuk semua section sekaligus (mengurangi kepadatan visual).
// ==============================================================================

type TabId = 'kelayakan' | 'berkas' | 'logbook';

const tabs = computed(() => {
    const list: { id: TabId; label: string; icon: any; badge?: string }[] = [];

    if (props.uji_kelayakan_info) {
        list.push({ id: 'kelayakan', label: 'Uji Kelayakan', icon: ShieldCheck });
    }
    if (props.can_print || props.berkas_ujian) {
        list.push({ id: 'berkas', label: 'Berkas Ujian', icon: UploadCloud });
    }
    list.push({
        id: 'logbook',
        label: 'Riwayat Bimbingan',
        icon: FileText,
        badge: String(logbookHistory.value.length),
    });

    return list;
});

function isBerkasAdminReviewed(status?: BerkasUjianInfo['status'] | null): boolean {
    return status === 'verified' || status === 'not_verified';
}

function getDefaultTab(): TabId {
    if (isBerkasAdminReviewed(props.berkas_ujian?.status)) {
        return 'berkas';
    }
    return 'logbook';
}

const activeTab = ref<TabId>(getDefaultTab());

// Evaluasi ulang tab default saat mahasiswa berpindah kelompok (preserveState: true)
watch(
    () => props.selected_kelompok_id,
    () => {
        activeTab.value = getDefaultTab();
    }
);

// Otomatis switch ke tab Berkas Ujian jika admin sudah memberikan verifikasi (ACC / perlu revisi)
watch(
    () => props.berkas_ujian?.status,
    (newStatus) => {
        if (isBerkasAdminReviewed(newStatus)) {
            activeTab.value = 'berkas';
        }
    }
);

// Pastikan tab aktif selalu valid di daftar tab yang tersedia
watch(
    tabs,
    (newTabs) => {
        if (!newTabs.find((t) => t.id === activeTab.value) && newTabs.length > 0) {
            const preferred = getDefaultTab();
            activeTab.value = newTabs.find((t) => t.id === preferred) ? preferred : newTabs[0].id;
        }
    },
    { immediate: true }
);

// Rincian evaluasi komponen uji kelayakan disembunyikan secara default (banyak teks)
const isBreakdownOpen = ref(false);

const KELAYAKAN_PASSED_STATUSES = ['go', 'go_with_correction', 'layak', 'layak_revisi_minor'];
const KELAYAKAN_WARNING_STATUSES = ['hold', 'revisi'];
const KELAYAKAN_FAILED_STATUSES = ['redesign', 'redefine_project', 'tidak_layak'];

function isKelayakanPassed(status?: string | null): boolean {
    return !!status && KELAYAKAN_PASSED_STATUSES.includes(status);
}

function isKelayakanNeedsAction(status?: string | null): boolean {
    return !!status && (KELAYAKAN_WARNING_STATUSES.includes(status) || KELAYAKAN_FAILED_STATUSES.includes(status));
}

function formatKelayakanStatus(status?: string | null): { label: string; tone: 'passed' | 'warning' | 'failed' | 'scheduled' } {
    switch (status) {
        case 'go':
            return { label: 'GO - Layak ke Capstone II', tone: 'passed' };
        case 'go_with_correction':
            return { label: 'GO With Correction (Revisi Minor)', tone: 'passed' };
        case 'layak':
            return { label: 'Layak (Diterima)', tone: 'passed' };
        case 'layak_revisi_minor':
            return { label: 'Layak dengan Revisi Minor', tone: 'passed' };
        case 'hold':
            return { label: 'HOLD (Item Wajib Belum Terpenuhi)', tone: 'warning' };
        case 'revisi':
            return { label: 'Perlu Revisi', tone: 'warning' };
        case 'redesign':
            return { label: 'Redesign (Perubahan Substansial)', tone: 'failed' };
        case 'redefine_project':
            return { label: 'Redefine Project (Rumuskan Ulang)', tone: 'failed' };
        case 'tidak_layak':
            return { label: 'Tidak Layak (Ditolak)', tone: 'failed' };
        default:
            return { label: 'Terjadwal', tone: 'scheduled' };
    }
}

// ==============================================================================
// 1. LOGBOOK FORM MODAL STATE
// ==============================================================================

const isFormModalOpen = ref(false);

const form = useForm({
    kelompok_id: '' as string | number,
    bimbingan_id: '' as string | number,
    deskripsi: '',
    link_drive: '',
});

const selectedKomponenInfo = computed(() => {
    if (!form.bimbingan_id) return null;
    return komponenOptions.value.find((k) => k.id === Number(form.bimbingan_id)) || null;
});

function openFormModal() {
    form.reset();
    form.clearErrors();
    form.kelompok_id = props.selected_kelompok_id || (props.kelompok?.id ?? '');
    const firstAvailable = komponenOptions.value.find((k) => !k.is_disabled);
    if (firstAvailable) {
        form.bimbingan_id = firstAvailable.id;
    } else {
        form.bimbingan_id = '';
    }
    isFormModalOpen.value = true;
}

function submitForm() {
    form.post('/mahasiswa/logbook', {
        onSuccess: () => {
            isFormModalOpen.value = false;
            form.reset();
            toast.success('Bimbingan logbook berhasil diajukan.');
        },
    });
}

// ==============================================================================
// 2. JUDUL PROYEK FORM MODAL STATE
// ==============================================================================

const isJudulModalOpen = ref(false);

const judulForm = useForm({
    kelompok_id: '' as string | number,
    judul_proyek: '',
});

function openJudulModal() {
    judulForm.clearErrors();
    judulForm.kelompok_id = props.selected_kelompok_id || (props.kelompok?.id ?? '');
    judulForm.judul_proyek = props.kelompok?.judul_proyek || '';
    isJudulModalOpen.value = true;
}

function submitJudul() {
    judulForm.post('/mahasiswa/logbook/judul-proyek', {
        onSuccess: () => {
            isJudulModalOpen.value = false;
            toast.success('Judul proyek berhasil disimpan.');
        },
    });
}

// ==============================================================================
// 3. UPLOAD BERKAS UJIAN MODAL STATE
// ==============================================================================

const isBerkasModalOpen = ref(false);

const isBerkasEditDisabled = computed(() => {
    const statusFinal = props.uji_kelayakan_info?.status_final;
    // 1. Re-enable if Uji Kelayakan requires revision or failed
    if (isKelayakanNeedsAction(statusFinal)) {
        return false;
    }
    // 2. Disable if Uji Kelayakan passed
    if (isKelayakanPassed(statusFinal)) {
        return true;
    }
    // 3. Disable if already verified/ACC by Admin
    if (props.berkas_ujian?.status === 'verified') {
        return true;
    }
    return false;
});

const berkasEditLockReason = computed(() => {
    const statusFinal = props.uji_kelayakan_info?.status_final;
    if (isKelayakanNeedsAction(statusFinal)) {
        return 'Status Uji Kelayakan memerlukan perbaikan: Silakan perbarui berkas ujian / link Google Drive Anda.';
    }
    if (isKelayakanPassed(statusFinal)) {
        return 'Status Uji Kelayakan LAYAK: Berkas ujian telah terkunci.';
    }
    if (props.berkas_ujian?.status === 'verified') {
        return 'Berkas ujian telah disetujui Admin. Edit berkas dinonaktifkan.';
    }
    return '';
});

const berkasForm = useForm({
    kelompok_id: '' as string | number,
    link_berkas: '',
});

function openBerkasModal() {
    berkasForm.clearErrors();
    berkasForm.kelompok_id = props.selected_kelompok_id || (props.kelompok?.id ?? '');
    berkasForm.link_berkas = props.berkas_ujian?.link_berkas || '';
    isBerkasModalOpen.value = true;
}

function submitBerkas() {
    berkasForm.post('/mahasiswa/logbook/berkas-ujian', {
        onSuccess: () => {
            isBerkasModalOpen.value = false;
            toast.success('Berkas ujian berhasil diunggah dan menunggu verifikasi.');
        },
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            toast.error(firstErr || 'Gagal mengunggah link berkas ujian.');
        },
    });
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Logbook Bimbingan', href: '/mahasiswa/logbook' },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Logbook Bimbingan Mahasiswa" />

    <div class="flex flex-col gap-4 p-4 md:p-6 max-w-6xl mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b pb-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <BookOpen class="w-5 h-5 text-primary" />
                    Logbook Bimbingan Mahasiswa
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Isi dan pantau riwayat logbook bimbingan per kelompok dengan dosen pembimbing.
                </p>
            </div>

            <div v-if="has_kelompok" class="flex items-center gap-2 self-start md:self-auto">
                <Button
                    size="sm"
                    variant="outline"
                    @click="handleCetakLogbook"
                    :disabled="!can_print"
                    :title="can_print ? 'Cetak Logbook Bimbingan' : 'Cetak logbook aktif setelah semua komponen bimbingan disetujui Dosen'"
                    class="flex items-center gap-1.5 h-8 text-xs cursor-pointer"
                >
                    <Printer class="w-3.5 h-3.5" />
                    <span>Cetak Logbook</span>
                </Button>

                <!-- Dynamic Action Button: Changes to Upload Berkas Ujian when can_print is true -->
                <Button
                    v-if="can_print"
                    size="sm"
                    @click="openBerkasModal"
                    :disabled="isBerkasEditDisabled"
                    :title="isBerkasEditDisabled ? berkasEditLockReason : 'Upload / Ubah Berkas Ujian'"
                    class="flex items-center gap-1.5 h-8 text-xs cursor-pointer bg-emerald-600 hover:bg-emerald-700 text-white disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <UploadCloud class="w-3.5 h-3.5" />
                    <span>Daftar Ujian</span>
                </Button>
                <Button
                    v-else
                    size="sm"
                    @click="openFormModal"
                    class="flex items-center gap-1.5 h-8 text-xs cursor-pointer"
                >
                    <Send class="w-3.5 h-3.5" />
                    <span>Tambah Bimbingan Baru</span>
                </Button>
            </div>
        </div>

        <!-- State 1: Student has no group -->
        <div
            v-if="!has_kelompok"
            class="bg-card border-2 border-dashed rounded-lg p-6 text-center max-w-xl mx-auto my-4"
        >
            <div class="w-12 h-12 bg-amber-500/10 text-amber-600 dark:text-amber-400 rounded-full flex items-center justify-center mx-auto mb-3">
                <AlertTriangle class="w-6 h-6" />
            </div>
            <h2 class="text-base font-bold text-foreground">Anda Belum Terdaftar Dalam Kelompok</h2>
            <p class="text-xs text-muted-foreground mt-1 leading-relaxed">
                Pengisian logbook bimbingan dilakukan berbasis kelompok kelas. Anda belum dimasukkan ke dalam kelompok manapun oleh Dosen Pembimbing.
            </p>
        </div>

        <!-- State 2: Student has group -->
        <div v-else class="flex flex-col gap-4">
            <!-- Multi-Group Switcher Header if student has > 1 groups -->
            <div v-if="userKelompoks.length > 1" class="bg-card border border-border/70 rounded-lg p-3 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <Layers class="w-4 h-4 text-primary shrink-0" />
                    <div>
                        <span class="text-[11px] font-bold text-foreground uppercase tracking-wider block">Pilih Kelompok / Mata Kuliah:</span>
                    </div>
                </div>
                <select
                    v-model="activeKelompokId"
                    @change="switchKelompok"
                    class="h-8 text-xs font-medium rounded border border-input bg-background px-2.5 py-1 focus:outline-none focus:ring-1 focus:ring-primary min-w-[250px]"
                >
                    <option v-for="item in userKelompoks" :key="item.id" :value="item.id">
                        {{ item.label }}
                    </option>
                </select>
            </div>

            <!-- Kelompok Info Card & Judul Proyek Section (selalu terlihat, ini konteks utama) -->
            <div class="bg-card p-4 rounded-xl border border-border/70 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5 flex-1">
                        <div class="flex items-center gap-1.5 mb-1">
                            <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded bg-primary/10 text-primary font-mono">
                                {{ kelompok?.matakuliah_kode }}
                            </span>
                            <span class="px-2.5 py-0.5 text-[11px] font-medium rounded bg-secondary text-secondary-foreground">
                                {{ kelompok?.nama_kelompok }}
                            </span>
                        </div>
                        <h2 class="text-base font-bold text-foreground">
                            {{ kelompok?.matakuliah_nama }}
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            Dosen Pembimbing: <strong class="text-foreground">{{ kelompok?.dosen_name }}</strong>
                        </p>

                        <!-- Judul Proyek Box -->
                        <div class="pt-2">
                            <div class="inline-flex items-center gap-2 p-2.5 bg-muted/30 border border-border/60 rounded-lg max-w-2xl w-full">
                                <div class="flex-1 text-xs">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">
                                        Judul Proyek Kelompok:
                                    </span>
                                    <span v-if="kelompok?.judul_proyek" class="font-semibold text-foreground text-xs">
                                        {{ kelompok.judul_proyek }}
                                    </span>
                                    <span v-else class="text-amber-600 dark:text-amber-400 italic text-xs flex items-center gap-1">
                                        <AlertTriangle class="w-3.5 h-3.5" />
                                        Judul proyek belum diisi (diperlukan untuk cetak logbook)
                                    </span>
                                </div>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    @click="openJudulModal"
                                    class="h-7 px-2 text-[11px] flex items-center gap-1 cursor-pointer shrink-0"
                                >
                                    <Edit class="w-3 h-3" />
                                    <span>{{ kelompok?.judul_proyek ? 'Ubah Judul' : 'Input Judul' }}</span>
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- Team Members List -->
                    <div class="bg-background border rounded-lg p-3 shadow-xs min-w-[260px] self-start lg:self-auto">
                        <div class="flex items-center gap-1.5 mb-1.5 text-[11px] font-semibold text-muted-foreground">
                            <Users class="w-3.5 h-3.5 text-primary" />
                            <span>Anggota Kelompok ({{ kelompok?.anggota.length }})</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <div
                                v-for="member in kelompok?.anggota"
                                :key="member.id"
                                class="inline-flex items-center gap-1 px-2 py-0.5 bg-muted rounded text-[11px] font-medium"
                                :title="member.email"
                            >
                                <User class="w-3 h-3 text-muted-foreground" />
                                <span>{{ member.name }}</span>
                                <span class="text-[9px] text-muted-foreground font-mono">({{ member.npp_nim }})</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==================================================================== -->
            <!-- TAB NAVIGATION: Uji Kelayakan / Berkas Ujian / Riwayat Logbook        -->
            <!-- Dipisah jadi tab agar tidak semua ditampilkan sekaligus (mengurangi   -->
            <!-- kepadatan halaman saat status uji kelayakan sudah muncul).            -->
            <!-- ==================================================================== -->
            <div class="bg-card border rounded-lg shadow-xs overflow-hidden">
                <div class="flex items-center gap-1 border-b bg-muted/30 px-2 pt-2 overflow-x-auto">
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        @click="activeTab = tab.id"
                        class="relative flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-t-md transition-colors cursor-pointer whitespace-nowrap"
                        :class="activeTab === tab.id
                            ? 'bg-card text-primary border border-b-0'
                            : 'text-muted-foreground hover:text-foreground hover:bg-muted/60'"
                    >
                        <component :is="tab.icon" class="w-3.5 h-3.5" />
                        <span>{{ tab.label }}</span>
                        <span
                            v-if="tab.badge"
                            class="ml-0.5 px-1.5 py-0 text-[10px] font-bold rounded-full bg-muted text-muted-foreground"
                            :class="activeTab === tab.id && 'bg-primary/10 text-primary'"
                        >
                            {{ tab.badge }}
                        </span>
                        <!-- Small attention dot for uji kelayakan needing action -->
                        <span
                            v-if="tab.id === 'kelayakan' && isKelayakanNeedsAction(uji_kelayakan_info?.status_final)"
                            class="w-1.5 h-1.5 rounded-full bg-amber-500"
                        />
                        <!-- Small status dot for berkas ujian after admin verification -->
                        <span
                            v-if="tab.id === 'berkas' && berkas_ujian?.status === 'not_verified'"
                            class="w-1.5 h-1.5 rounded-full bg-rose-500"
                        />
                        <span
                            v-else-if="tab.id === 'berkas' && berkas_ujian?.status === 'verified'"
                            class="w-1.5 h-1.5 rounded-full bg-emerald-500"
                        />
                    </button>
                </div>

                <div class="p-4">
                    <!-- ================================================================ -->
                    <!-- TAB: UJI KELAYAKAN -->
                    <!-- ================================================================ -->
                    <div v-if="activeTab === 'kelayakan' && uji_kelayakan_info" class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs text-muted-foreground">
                                Informasi jadwal dan hasil evaluasi tim penguji untuk kelompok Anda.
                            </p>
                            <span v-if="formatKelayakanStatus(uji_kelayakan_info.status_final).tone === 'passed'"
                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 shrink-0">
                                <CheckCircle2 class="w-3.5 h-3.5" />
                                <span>{{ formatKelayakanStatus(uji_kelayakan_info.status_final).label }}</span>
                            </span>
                            <span v-else-if="formatKelayakanStatus(uji_kelayakan_info.status_final).tone === 'warning'"
                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 shrink-0">
                                <AlertTriangle class="w-3.5 h-3.5" />
                                <span>{{ formatKelayakanStatus(uji_kelayakan_info.status_final).label }}</span>
                            </span>
                            <span v-else-if="formatKelayakanStatus(uji_kelayakan_info.status_final).tone === 'failed'"
                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 shrink-0">
                                <XCircle class="w-3.5 h-3.5" />
                                <span>{{ formatKelayakanStatus(uji_kelayakan_info.status_final).label }}</span>
                            </span>
                            <span v-else
                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300 shrink-0">
                                <Clock class="w-3.5 h-3.5" />
                                <span>Terjadwal</span>
                            </span>
                        </div>

                        <!-- Schedule Details Grid (lebih ringkas dari flex-wrap sebelumnya) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-xs bg-muted/40 p-3 rounded-md border">
                            <div class="flex items-center gap-1.5">
                                <Calendar class="w-3.5 h-3.5 text-primary shrink-0" />
                                <div>
                                    <div class="text-[10px] text-muted-foreground uppercase tracking-wide">Tanggal</div>
                                    <div class="font-semibold text-foreground">{{ uji_kelayakan_info.tanggal_uji }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <Clock class="w-3.5 h-3.5 text-primary shrink-0" />
                                <div>
                                    <div class="text-[10px] text-muted-foreground uppercase tracking-wide">Waktu</div>
                                    <div class="font-semibold text-foreground">{{ uji_kelayakan_info.jam_mulai }} - {{ uji_kelayakan_info.jam_selesai }} WIB</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <MapPin class="w-3.5 h-3.5 text-primary shrink-0" />
                                <div>
                                    <div class="text-[10px] text-muted-foreground uppercase tracking-wide">Ruangan</div>
                                    <div class="font-semibold text-foreground">{{ uji_kelayakan_info.ruang }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <User class="w-3.5 h-3.5 text-primary shrink-0" />
                                <div>
                                    <div class="text-[10px] text-muted-foreground uppercase tracking-wide">Ketua Penguji</div>
                                    <div class="font-semibold text-foreground">{{ uji_kelayakan_info.ketua_penguji_name }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Alert Notice if Revisi or Tidak Layak -->
                        <div v-if="isKelayakanNeedsAction(uji_kelayakan_info.status_final)"
                            class="p-3 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-md text-xs text-amber-900 dark:text-amber-200 space-y-1.5">
                            <div class="font-bold flex items-center gap-1.5">
                                <AlertTriangle class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" />
                                <span>Petunjuk Perbaikan Uji Kelayakan:</span>
                            </div>
                            <p class="text-[11px] leading-relaxed">
                                Silakan perbaiki dokumen/berkas Anda di folder Google Drive yang telah didaftarkan. Apabila Anda memperbarui link Drive atau file di dalamnya, Koordinator dapat langsung melakukan penjadwalan ulang tanpa perlu verifikasi ulang dari Admin.
                            </p>
                        </div>

                        <!-- Catatan Final Ketua Penguji & Revisi Wajib -->
                        <div v-if="uji_kelayakan_info.catatan_final || uji_kelayakan_info.revisi_wajib" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                            <div v-if="uji_kelayakan_info.catatan_final" class="p-3 bg-muted/30 border rounded-md space-y-1">
                                <div class="font-semibold text-foreground flex items-center gap-1.5">
                                    <MessageSquare class="w-3.5 h-3.5 text-primary" />
                                    <span>Catatan Keputusan Ketua Penguji:</span>
                                </div>
                                <p class="text-muted-foreground whitespace-pre-line pl-5 italic">
                                    "{{ uji_kelayakan_info.catatan_final }}"
                                </p>
                            </div>
                            <div v-if="uji_kelayakan_info.revisi_wajib" class="p-3 bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/50 rounded-md space-y-1">
                                <div class="font-semibold text-rose-900 dark:text-rose-300 flex items-center gap-1.5">
                                    <FileText class="w-3.5 h-3.5" />
                                    <span>Revisi Wajib:</span>
                                </div>
                                <p class="text-foreground whitespace-pre-line pl-5 leading-relaxed">
                                    {{ uji_kelayakan_info.revisi_wajib }}
                                </p>
                                <div v-if="uji_kelayakan_info.batas_penyelesaian" class="pl-5 pt-0.5 text-[11px] text-muted-foreground font-semibold">
                                    Batas Penyelesaian: {{ uji_kelayakan_info.batas_penyelesaian }}
                                </div>
                            </div>
                        </div>

                        <!-- Component Breakdown Table (collapsible, disembunyikan default) -->
                        <div v-if="uji_kelayakan_info.komponen_breakdown && uji_kelayakan_info.komponen_breakdown.length > 0" class="border rounded-lg overflow-hidden">
                            <button
                                type="button"
                                @click="isBreakdownOpen = !isBreakdownOpen"
                                class="w-full flex items-center justify-between px-3 py-2.5 bg-muted/40 hover:bg-muted/60 transition-colors cursor-pointer"
                            >
                                <span class="text-xs font-bold text-foreground uppercase tracking-wider">
                                    Rincian Evaluasi Komponen ({{ uji_kelayakan_info.komponen_breakdown.length }})
                                </span>
                                <ChevronDown v-if="!isBreakdownOpen" class="w-4 h-4 text-muted-foreground" />
                                <ChevronUp v-else class="w-4 h-4 text-muted-foreground" />
                            </button>

                            <div v-if="isBreakdownOpen" class="p-3 space-y-3 border-t text-xs bg-background">
                                <div
                                    v-for="(grp, gIdx) in uji_kelayakan_info.komponen_breakdown"
                                    :key="grp.id"
                                    class="border border-border/70 rounded-lg bg-card overflow-hidden"
                                >
                                    <div class="px-3 py-2 bg-muted/40 border-b font-bold text-xs flex items-center gap-2">
                                        <span class="w-5 h-5 rounded bg-primary text-primary-foreground flex items-center justify-center font-bold text-[11px] shrink-0">
                                            {{ gIdx + 1 }}
                                        </span>
                                        <span class="text-foreground">{{ grp.komponen }}</span>
                                    </div>

                                    <!-- Sub-komponen breakdown (modern format) -->
                                    <div v-if="grp.subs && grp.subs.length > 0" class="divide-y">
                                        <div
                                            v-for="(sub, sIdx) in grp.subs"
                                            :key="sub.id"
                                            class="p-2.5 hover:bg-muted/10 transition-colors flex flex-col sm:flex-row sm:items-start justify-between gap-2"
                                        >
                                            <div class="flex items-start gap-1.5 flex-1">
                                                <span class="text-muted-foreground font-mono text-[11px] shrink-0">{{ sIdx + 1 }}.</span>
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span
                                                        v-if="sub.is_kritis"
                                                        class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border border-amber-300"
                                                    >
                                                        <Star class="w-2.5 h-2.5 fill-amber-500 text-amber-500" />
                                                        Kritis
                                                    </span>
                                                    <span class="font-medium text-foreground">{{ sub.sub_komponen }}</span>
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2 self-start">
                                                <div v-if="!sub.evaluasi_dosen || sub.evaluasi_dosen.length === 0" class="text-muted-foreground italic text-[11px]">
                                                    Belum dinilai
                                                </div>
                                                <div
                                                    v-for="(ev, evIdx) in (sub.evaluasi_dosen ?? [])"
                                                    :key="`${sub.id}-${evIdx}`"
                                                    class="flex flex-wrap items-center gap-1.5 text-[11px]"
                                                >
                                                    <span class="text-muted-foreground font-medium">{{ ev.dosen_name }}:</span>
                                                    <span
                                                        v-if="ev.hasil_penilaian === 'M'"
                                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300"
                                                    >
                                                        <CheckCircle2 class="w-3 h-3" /> M (Memenuhi)
                                                    </span>
                                                    <span
                                                        v-else-if="ev.hasil_penilaian === 'BM'"
                                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 border border-rose-300"
                                                    >
                                                        <XCircle class="w-3 h-3" /> BM (Belum Memenuhi)
                                                    </span>
                                                    <span
                                                        v-else-if="ev.hasil_penilaian === 'TR'"
                                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-300"
                                                    >
                                                        <MinusCircle class="w-3 h-3" /> TR (Tidak Relevan)
                                                    </span>
                                                    <span
                                                        v-else-if="ev.is_layak"
                                                        class="inline-flex items-center gap-0.5 font-bold text-emerald-600 dark:text-emerald-400"
                                                    >
                                                        <CheckCircle2 class="w-3 h-3" /> Layak
                                                    </span>
                                                    <span
                                                        v-else
                                                        class="inline-flex items-center gap-0.5 font-bold text-rose-600 dark:text-rose-400"
                                                    >
                                                        <XCircle class="w-3 h-3" /> Tidak Layak
                                                    </span>
                                                    <span v-if="ev.catatan" class="text-muted-foreground italic">"{{ ev.catatan }}"</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Fallback evaluasi langsung tingkat komponen (bila tidak ada sub-komponen) -->
                                    <div v-else class="p-2.5 space-y-1">
                                        <div v-if="!grp.evaluasi_dosen || grp.evaluasi_dosen.length === 0" class="text-muted-foreground italic text-[11px]">
                                            Belum ada masukan penguji
                                        </div>
                                        <div
                                            v-for="(ev, eIdx) in (grp.evaluasi_dosen ?? [])"
                                            :key="`${grp.id}-legacy-${eIdx}`"
                                            class="flex flex-wrap items-center gap-2 text-[11px]"
                                        >
                                            <span class="font-semibold text-foreground">{{ ev.dosen_name }}:</span>
                                            <span v-if="ev.is_layak" class="font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-0.5">
                                                <CheckCircle2 class="w-3 h-3" /> Layak
                                            </span>
                                            <span v-else class="font-bold text-rose-600 dark:text-rose-400 flex items-center gap-0.5">
                                                <XCircle class="w-3 h-3" /> Tidak Layak
                                            </span>
                                            <span v-if="ev.catatan" class="text-muted-foreground italic">({{ ev.catatan }})</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================================================================ -->
                    <!-- TAB: BERKAS UJIAN -->
                    <!-- ================================================================ -->
                    <div v-else-if="activeTab === 'berkas'" class="space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <FileCheck class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" />
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 flex items-center gap-2 flex-wrap">
                                        Status Berkas Ujian / Final Project
                                        <span
                                            v-if="berkas_ujian?.status === 'verified'"
                                            class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                                        >
                                            Terverifikasi (ACC)
                                        </span>
                                        <span
                                            v-else-if="berkas_ujian?.status === 'not_verified'"
                                            class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300"
                                        >
                                            Perlu Perbaikan
                                        </span>
                                        <span
                                            v-else-if="berkas_ujian?.status === 'pending'"
                                            class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300"
                                        >
                                            Menunggu Verifikasi Admin
                                        </span>
                                        <span
                                            v-else
                                            class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                        >
                                            Belum Diunggah
                                        </span>
                                    </h3>

                                    <p v-if="berkas_ujian" class="text-xs text-muted-foreground mt-1">
                                        Link Drive Terkirim:
                                        <a
                                            :href="berkas_ujian.link_berkas"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-primary hover:underline font-medium inline-flex items-center gap-1 ml-1 break-all"
                                        >
                                            <span>{{ berkas_ujian.link_berkas }}</span>
                                            <ExternalLink class="w-3 h-3 shrink-0" />
                                        </a>
                                    </p>
                                    <p v-else class="text-xs text-muted-foreground mt-1">
                                        Logbook bimbingan telah disetujui sepenuhnya oleh Dosen. Silakan unggah folder Google Drive berkas ujian Anda.
                                    </p>

                                    <!-- Catatan Admin if not_verified -->
                                    <div
                                        v-if="berkas_ujian?.status === 'not_verified' && berkas_ujian.catatan"
                                        class="mt-2 p-2.5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded text-xs text-rose-900 dark:text-rose-200 flex flex-col gap-0.5"
                                    >
                                        <span class="font-bold flex items-center gap-1">
                                            <XCircle class="w-3.5 h-3.5 text-rose-600 dark:text-rose-400" />
                                            Catatan Verifikasi Admin:
                                        </span>
                                        <span>"{{ berkas_ujian.catatan }}"</span>
                                    </div>
                                </div>
                            </div>

                            <Button
                                size="sm"
                                @click="openBerkasModal"
                                :disabled="isBerkasEditDisabled"
                                :title="isBerkasEditDisabled ? berkasEditLockReason : ''"
                                class="h-8 text-xs shrink-0 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <UploadCloud class="w-3.5 h-3.5 mr-1" />
                                <span>{{ berkas_ujian ? 'Ubah Link Berkas' : 'Upload Berkas Sekarang' }}</span>
                            </Button>
                        </div>

                        <!-- Lock Notice / Status Reason Banner -->
                        <div
                            v-if="berkasEditLockReason"
                            class="mt-3 p-3 rounded-lg text-xs font-semibold flex items-center gap-2 border shadow-2xs"
                            :class="{
                                'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-950/40 dark:text-rose-300': props.uji_kelayakan_info?.status_final === 'tidak_layak',
                                'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-950/40 dark:text-emerald-300': props.uji_kelayakan_info?.status_final === 'layak',
                                'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-300': isBerkasEditDisabled && props.uji_kelayakan_info?.status_final !== 'layak',
                            }"
                        >
                            <Info class="w-4 h-4 shrink-0" />
                            <span>{{ berkasEditLockReason }}</span>
                        </div>
                    </div>

                    <!-- ================================================================ -->
                    <!-- TAB: RIWAYAT BIMBINGAN LOGBOOK -->
                    <!-- ================================================================ -->
                    <div v-else-if="activeTab === 'logbook'">
                        <div class="flex items-center justify-between mb-3 pb-3 border-b">
                            <div class="flex items-center gap-2">
                                <FileText class="w-4 h-4 text-primary" />
                                <h2 class="text-sm font-semibold">Riwayat Bimbingan Logbook ({{ logbookHistory.length }})</h2>
                            </div>

                            <div class="text-[11px] text-muted-foreground italic hidden sm:flex items-center gap-1">
                                <Info class="w-3 h-3" />
                                <span>Data logbook yang diajukan tidak dapat diubah/dihapus.</span>
                            </div>
                        </div>

                        <!-- Empty Logbook History -->
                        <div
                            v-if="logbookHistory.length === 0"
                            class="p-8 text-center border-2 border-dashed rounded-lg bg-muted/20 my-2"
                        >
                            <BookOpen class="w-8 h-8 text-muted-foreground mx-auto mb-2 opacity-50" />
                            <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">Belum Ada Riwayat Bimbingan</p>
                            <p class="text-[11px] text-muted-foreground mt-0.5">
                                Klik tombol <strong>Tambah Bimbingan Baru</strong> untuk mengisi logbook bimbingan pertama Anda.
                            </p>
                        </div>

                        <!-- Logbook History List -->
                        <div v-else class="space-y-3 max-h-[32rem] overflow-y-auto pr-1">
                            <div
                                v-for="item in logbookHistory"
                                :key="item.id"
                                class="p-3.5 border rounded-lg bg-card transition-all hover:shadow-xs"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-2 mb-2.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 bg-primary/10 text-primary rounded font-mono font-bold text-[11px]">
                                            #{{ item.bimbingan_urutan }}
                                        </span>
                                        <span class="font-bold text-xs text-gray-900 dark:text-gray-100">
                                            {{ item.bimbingan_komponen }}
                                        </span>
                                    </div>

                                    <!-- Status Badge -->
                                    <div>
                                        <span
                                            v-if="item.status === 'diterima'"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                                        >
                                            <CheckCircle2 class="w-3 h-3" />
                                            <span>Disetujui Dosen</span>
                                        </span>
                                        <span
                                            v-else-if="item.status === 'revisi'"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-destructive/10 text-destructive"
                                        >
                                            <AlertTriangle class="w-3 h-3" />
                                            <span>Perlu Perbaikan (Revisi)</span>
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300"
                                        >
                                            <Clock class="w-3 h-3" />
                                            <span>Pending Review Dosen</span>
                                        </span>
                                    </div>
                                </div>

                                <!-- Content details -->
                                <div class="space-y-2 text-xs">
                                    <p class="text-gray-800 dark:text-gray-200 whitespace-pre-line leading-relaxed">
                                        {{ item.deskripsi }}
                                    </p>

                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                        <a
                                            :href="item.link_drive"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline bg-primary/5 px-2 py-0.5 rounded"
                                        >
                                            <Link2 class="w-3 h-3" />
                                            <span>Buka Link Drive / File Bimbingan</span>
                                            <ExternalLink class="w-3 h-3" />
                                        </a>

                                        <span class="text-[10px] text-muted-foreground">
                                            Diajukan: {{ item.created_at }}
                                        </span>
                                    </div>

                                    <!-- Lecturer Review Note -->
                                    <div
                                        v-if="item.catatan"
                                        class="mt-2.5 p-2.5 rounded border bg-muted/40 space-y-0.5 text-[11px]"
                                    >
                                        <div class="flex items-center gap-1 font-semibold text-foreground">
                                            <MessageSquare class="w-3.5 h-3.5 text-primary" />
                                            <span>Catatan Dosen ({{ item.dosen_name }}):</span>
                                        </div>
                                        <p class="text-muted-foreground pl-4 whitespace-pre-line">
                                            "{{ item.catatan }}"
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================================== -->
        <!-- MODAL 1: FORM BIMBINGAN LOGBOOK BARU -->
        <!-- ======================================================================== -->
        <Dialog :open="isFormModalOpen" @update:open="isFormModalOpen = $event">
            <DialogContent class="sm:max-w-md">
                <DialogHeader class="pb-1">
                    <DialogTitle class="flex items-center gap-1.5 text-base font-bold">
                        <Send class="w-4 h-4 text-primary" />
                        Form Bimbingan Logbook Baru
                    </DialogTitle>
                    <DialogDescription class="text-xs">
                        Isi form bimbingan untuk kelompok <strong>{{ kelompok?.nama_kelompok }}</strong>.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-3 py-1">
                    <div class="space-y-1">
                        <Label for="bimbingan_id" class="text-xs">
                            Komponen Bimbingan <span class="text-destructive">*</span>
                        </Label>
                        <select
                            id="bimbingan_id"
                            v-model="form.bimbingan_id"
                            required
                            class="w-full h-8 px-2.5 text-xs rounded border border-input bg-background focus:outline-none focus:ring-1 focus:ring-primary"
                        >
                            <option value="" disabled>-- Pilih Komponen Bimbingan --</option>
                            <option
                                v-for="opt in komponenOptions"
                                :key="opt.id"
                                :value="opt.id"
                                :disabled="opt.is_disabled"
                            >
                                [Urutan #{{ opt.urutan }}] {{ opt.komponen }} - {{ opt.status_label }}
                            </option>
                        </select>
                        <p v-if="form.errors.bimbingan_id" class="text-[11px] text-destructive">
                            {{ form.errors.bimbingan_id }}
                        </p>

                        <div
                            v-if="selectedKomponenInfo && selectedKomponenInfo.status === 'revisi'"
                            class="p-2.5 bg-destructive/10 border border-destructive/30 rounded text-[11px] text-destructive flex flex-col gap-0.5"
                        >
                            <span class="font-bold flex items-center gap-1">
                                <AlertTriangle class="w-3 h-3" />
                                Revisi Sebelumnya:
                            </span>
                            <span>"{{ selectedKomponenInfo.catatan_revisi }}"</span>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <Label for="deskripsi" class="text-xs">
                            Deskripsi Bimbingan <span class="text-destructive">*</span>
                        </Label>
                        <textarea
                            id="deskripsi"
                            v-model="form.deskripsi"
                            rows="3"
                            placeholder="Ringkasan materi/perkembangan pengerjaan..."
                            required
                            class="w-full p-2.5 text-xs rounded border border-input bg-background focus:outline-none focus:ring-1 focus:ring-primary"
                        ></textarea>
                        <p v-if="form.errors.deskripsi" class="text-[11px] text-destructive">
                            {{ form.errors.deskripsi }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <Label for="link_drive" class="text-xs">
                            Link Google Drive / Dokumen <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="link_drive"
                            v-model="form.link_drive"
                            type="url"
                            placeholder="https://drive.google.com/..."
                            required
                            class="h-8 text-xs"
                        />
                        <p v-if="form.errors.link_drive" class="text-[11px] text-destructive">
                            {{ form.errors.link_drive }}
                        </p>
                    </div>

                    <DialogFooter class="pt-3 border-t">
                        <Button type="button" variant="outline" size="sm" @click="isFormModalOpen = false" class="h-8 text-xs cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="h-8 text-xs cursor-pointer">
                            Kirim Logbook
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- ======================================================================== -->
        <!-- MODAL 2: FORM INPUT / EDIT JUDUL PROYEK -->
        <!-- ======================================================================== -->
        <Dialog :open="isJudulModalOpen" @update:open="isJudulModalOpen = $event">
            <DialogContent class="sm:max-w-md">
                <DialogHeader class="pb-1">
                    <DialogTitle class="flex items-center gap-1.5 text-base font-bold">
                        <Edit class="w-4 h-4 text-primary" />
                        Input / Ubah Judul Proyek Kelompok
                    </DialogTitle>
                    <DialogDescription class="text-xs">
                        Judul proyek ini akan dicetak pada lembar logbook resmi bimbingan.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitJudul" class="space-y-3 py-1">
                    <div class="space-y-1.5">
                        <Label for="judul_proyek" class="text-xs">
                            Judul Proyek <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="judul_proyek"
                            v-model="judulForm.judul_proyek"
                            type="text"
                            placeholder="Contoh: Perancangan Sistem Informasi Akademik..."
                            required
                            class="h-9 text-xs"
                        />
                        <p v-if="judulForm.errors.judul_proyek" class="text-[11px] text-destructive">
                            {{ judulForm.errors.judul_proyek }}
                        </p>
                    </div>

                    <DialogFooter class="pt-3 border-t">
                        <Button type="button" variant="outline" size="sm" @click="isJudulModalOpen = false" class="h-8 text-xs cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="judulForm.processing" class="h-8 text-xs cursor-pointer">
                            Simpan Judul Proyek
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- ======================================================================== -->
        <!-- MODAL 3: UPLOAD BERKAS UJIAN & GOOGLE DRIVE INSTRUCTIONS -->
        <!-- ======================================================================== -->
        <Dialog :open="isBerkasModalOpen" @update:open="isBerkasModalOpen = $event">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader class="pb-1">
                    <DialogTitle class="flex items-center gap-2 text-base font-bold">
                        <UploadCloud class="w-5 h-5 text-emerald-600 dark:text-emerald-400" />
                        Upload Berkas Ujian / Final Project
                    </DialogTitle>
                    <DialogDescription class="text-xs">
                        Silakan baca petunjuk Google Drive berikut sebelum memasukkan link folder.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitBerkas" class="space-y-4 py-1">
                    <!-- Google Drive Instructions Box -->
                    <div class="bg-blue-50/80 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-lg p-3.5 text-xs text-blue-950 dark:text-blue-200 space-y-2">
                        <h4 class="font-bold flex items-center gap-1.5 text-blue-900 dark:text-blue-300">
                            <Info class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" />
                            Petunjuk Pengaturan Folder Google Drive:
                        </h4>
                        <ol class="list-decimal list-inside space-y-1.5 text-[11px] leading-relaxed">
                            <li>Buat <strong>Folder Utama</strong> di Google Drive dengan format nama: <strong>[Nama Project / Kelompok]</strong>.</li>
                            <li>Di dalam folder utama tersebut, buat 2 subfolder: <strong>Pemberkasan</strong> dan <strong>Ujian</strong>.</li>
                            <li>Letakkan file berkas yang diperlukan ke dalam subfolder <strong>Pemberkasan</strong> dan Semua file tugas di folder <strong>Ujian</strong>.</li>
                            <li>Atur hak akses link folder utama ke <strong>"Siapa saja yang memiliki link dapat melihat"</strong> (Anyone with link can view).</li>
                            <li>Salin dan tempelkan link dari <strong>Folder Utama Project</strong> (bukan link file/subfolder) pada kolom di bawah.</li>
                        </ol>
                    </div>

                    <!-- Link Google Drive Input -->
                    <div class="space-y-1.5">
                        <Label for="link_berkas" class="text-xs font-semibold">
                            Link Folder Google Drive Utama <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="link_berkas"
                            v-model="berkasForm.link_berkas"
                            type="url"
                            placeholder="https://drive.google.com/drive/folders/..."
                            required
                            class="h-9 text-xs"
                        />
                        <p v-if="berkasForm.errors.link_berkas" class="text-[11px] text-destructive">
                            {{ berkasForm.errors.link_berkas }}
                        </p>
                    </div>

                    <DialogFooter class="pt-3 border-t">
                        <Button type="button" variant="outline" size="sm" @click="isBerkasModalOpen = false" class="h-8 text-xs cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="berkasForm.processing" class="h-8 text-xs cursor-pointer bg-emerald-600 hover:bg-emerald-700 text-white">
                            {{ berkasForm.processing ? 'Menyimpan...' : 'Simpan & Unggah Link Berkas' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>