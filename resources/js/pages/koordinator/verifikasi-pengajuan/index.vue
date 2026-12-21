<script setup lang="ts">
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';

import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import {
    AlertTriangle,
    Briefcase,
    Calendar,
    CheckCircle2,
    ExternalLink,
    FileCheck,
    GraduationCap,
    History,
    Phone,
    ShieldCheck,
    XCircle,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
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

if (typeof DataTable.use === 'function') {
    DataTable.use(DataTablesCore);
} else if ((DataTable as any).default?.use) {
    (DataTable as any).default.use(DataTablesCore);
}

interface DosenOption {
    id: number;
    name: string;
    npp_nim: string;
    label: string;
}

interface AcademicInfo {
    semester: number | string;
    ipk: string;
    sks: number | string;
    lulus_statistika: boolean;
    ambil_metopel: boolean;
}

interface ApprovalDetail {
    reviewer_name: string;
    status: string;
    catatan: string | null;
    updated_at: string;
}

interface HistoryItem {
    id: number;
    attempt_number: number;
    periode_label: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    rencana_topik: string | null;
    rencana_tgl_mulai: string | null;
    rencana_tgl_selesai: string | null;
    nomor_surat: string | null;
    status: string;
    status_label: string;
    status_diterima_perusahaan: string | null;
    tanggal_lapor: string | null;
    tanggal_mulai_aktual: string | null;
    tanggal_selesai_aktual: string | null;
    bukti_balasan_perusahaan: string | null;
    rejection_source: string | null;
    rejection_note: string | null;
    created_at: string;
}

interface PreviousStatusSummary {
    id: number;
    attempt_number: number;
    nama_perusahaan: string;
    status: string;
    status_label: string;
    status_diterima_perusahaan: string | null;
    rejection_source: string | null;
    has_proof: boolean;
    bukti_balasan_perusahaan: string | null;
}

interface KpApplication {
    id: number;
    prodi_id?: number | null;
    prodi_kode?: string;
    prodi_nama?: string;
    mahasiswa_id: number;
    mahasiswa_name: string;
    npp_nim: string;
    academic_info: AcademicInfo;
    matakuliah_kode: string;
    matakuliah_nama: string;
    periode_label: string;
    dosen_wali_id: number | null;
    dosen_wali_name: string;
    pembimbing_id: number | null;
    pembimbing_name: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    rencana_topik: string;
    rencana_tgl_mulai: string;
    rencana_tgl_selesai: string;
    contact_person: string;
    nomor_surat?: string | null;
    status_diterima_perusahaan?: string | null;
    tanggal_lapor?: string | null;
    tanggal_mulai_aktual?: string | null;
    tanggal_selesai_aktual?: string | null;
    bukti_balasan_perusahaan?: string | null;
    status: string;
    status_label: string;
    rejection_source?: string | null;
    attempt_number?: number;
    total_attempts?: number;
    has_multiple_attempts?: boolean;
    previous_status_summary?: PreviousStatusSummary | null;
    student_history?: HistoryItem[];
    created_at: string;
    dosen_wali_approval: ApprovalDetail | null;
    koordinator_approval: ApprovalDetail | null;
    pembimbing_approval: ApprovalDetail | null;
}

interface MbkmApplication {
    id: number;
    prodi_id?: number | null;
    prodi_kode?: string;
    mahasiswa_id: number;
    nim: string;
    nama: string;
    phone?: string | null;
    prodi: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    dosen_wali_id: number | null;
    dosen_wali_name: string;
    pembimbing_id: number | null;
    pembimbing_name: string;
    link_berkas_gdrive: string | null;
    nomor_surat?: string | null;
    status_diterima_perusahaan?: string | null;
    tanggal_lapor?: string | null;
    tanggal_mulai_aktual?: string | null;
    tanggal_selesai_aktual?: string | null;
    bukti_balasan_perusahaan?: string | null;
    status: string;
    status_label: string;
    rejection_source?: string | null;
    attempt_number?: number;
    total_attempts?: number;
    has_multiple_attempts?: boolean;
    previous_status_summary?: PreviousStatusSummary | null;
    student_history?: HistoryItem[];
    catatan_dosen_wali: string | null;
    catatan_koordinator: string | null;
    periode_label: string;
    created_at: string;
}

interface KpStats {
    total: number;
    pending: number;
    approved: number;
    rejected?: number;
    balasan?: number;
    confirmed_accepted?: number;
    confirmed_rejected?: number;
    multiple_attempts?: number;
}

interface MbkmStats {
    total: number;
    pending: number;
    approved: number;
    rejected: number;
    balasan?: number;
    confirmed_accepted?: number;
    confirmed_rejected?: number;
    multiple_attempts?: number;
}

const props = defineProps<{
    kp?: {
        applications?: KpApplication[];
        dosen_options?: DosenOption[];
        prodi_options?: { id: number; kode: string; nama: string; jenjang: string }[];
        user_managed_prodi_ids?: number[];
        stats?: KpStats;
    };
    mbkm?: {
        applications?: MbkmApplication[];
        dosen_options?: DosenOption[];
        prodi_options?: { id: number; kode: string; nama: string; jenjang: string }[];
        stats?: MbkmStats;
    };
    selected_prodi_id?: number | null;
}>();

const page = usePage();
const activeRoleName = computed(() => ((page.props.auth as any)?.active_role?.name || '').toLowerCase());
const capabilities = computed<Record<string, boolean>>(() => ((page.props.auth as any)?.capabilities || {}));
const isKoordinatorRole = computed(() => activeRoleName.value === 'koordinator');
const canSeeKpTab = computed(() => !isKoordinatorRole.value || Boolean(capabilities.value.is_koordinator_kp));
const canSeeMbkmTab = computed(() => !isKoordinatorRole.value || Boolean(capabilities.value.is_koordinator_mbkm));

const activeTab = ref<'kp' | 'mbkm'>('kp');
const selectedProdiFilter = ref<string>(props.selected_prodi_id ? String(props.selected_prodi_id) : '');
const kpProdiOptions = computed(() => props.kp?.prodi_options || []);
const mbkmProdiOptions = computed(() => props.mbkm?.prodi_options || []);

function applyProdiFilter() {
    router.get(
        '/koordinator/verifikasi-pengajuan',
        {
            tab: activeTab.value,
            prodi_id: selectedProdiFilter.value || undefined,
        },
        { preserveState: true, replace: true }
    );
}

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    if (tabParam === 'mbkm' && canSeeMbkmTab.value) {
        activeTab.value = 'mbkm';
    } else if (tabParam === 'kp' && canSeeKpTab.value) {
        activeTab.value = 'kp';
    } else if (!canSeeKpTab.value && canSeeMbkmTab.value) {
        activeTab.value = 'mbkm';
    }
});

// ==================== HELPERS ====================
function escapeHtml(value: unknown): string {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function renderAttemptBadgeHtml(row: {
    attempt_number?: number;
    total_attempts?: number;
    previous_status_summary?: PreviousStatusSummary | null;
}): string {
    const total = row.total_attempts || 1;
    if (total <= 1) return '';

    const attemptNo = row.attempt_number || 1;
    let html = `<div class="mt-1 flex flex-wrap items-center gap-1">
        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 border border-indigo-500/20">
            Pengajuan ke-${attemptNo} / ${total}
        </span>`;

    const prev = row.previous_status_summary;
    if (prev) {
        if (prev.rejection_source === 'PERUSAHAAN') {
            const proofTag = prev.has_proof
                ? '<span class="text-emerald-700 dark:text-emerald-400 font-semibold">✓ Ada Bukti</span>'
                : '<span class="text-amber-700 dark:text-amber-400 font-semibold">⚠ Tanpa Bukti</span>';
            html += `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-destructive/10 text-destructive border border-destructive/20">
                Sblmnya: Ditolak Perusahaan (${proofTag})
            </span>`;
        } else if (prev.status === 'DITOLAK') {
            html += `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-muted text-muted-foreground border">
                Sblmnya: Ditolak Reviewer
            </span>`;
        } else if (prev.status_diterima_perusahaan === 'DITERIMA') {
            html += `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                Sblmnya: Diterima Perusahaan
            </span>`;
        }
    }

    html += `</div>`;
    return html;
}

function renderCompanyResponseCell(row: {
    status: string;
    nomor_surat?: string | null;
    status_diterima_perusahaan?: string | null;
    tanggal_lapor?: string | null;
    tanggal_mulai_aktual?: string | null;
    tanggal_selesai_aktual?: string | null;
    bukti_balasan_perusahaan?: string | null;
}): string {
    const resp = (row.status_diterima_perusahaan || '').toUpperCase();
    const proofUrl = row.bukti_balasan_perusahaan ? escapeHtml(row.bukti_balasan_perusahaan) : '';
    const tglMulai = escapeHtml(row.tanggal_mulai_aktual || '-');
    const tglSelesai = escapeHtml(row.tanggal_selesai_aktual || '-');
    const tglLapor = row.tanggal_lapor ? escapeHtml(row.tanggal_lapor) : null;

    if (resp === 'DITERIMA') {
        return `
            <div class="space-y-1 text-[11px]">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20">
                    Diterima Perusahaan
                </span>
                <div class="text-foreground font-medium">${tglMulai} s/d ${tglSelesai}</div>
                ${tglLapor ? `<div class="text-[10px] text-muted-foreground">Lapor: ${tglLapor}</div>` : ''}
                ${proofUrl
                    ? `<a href="${proofUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:underline">Lihat Bukti ↗</a>`
                    : `<span class="text-[10px] text-amber-600">Bukti tidak ada</span>`}
            </div>
        `;
    }

    if (resp === 'DITOLAK') {
        return `
            <div class="space-y-1 text-[11px]">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-destructive/10 text-destructive border border-destructive/20">
                    Ditolak Perusahaan
                </span>
                ${tglLapor ? `<div class="text-[10px] text-muted-foreground">Lapor: ${tglLapor}</div>` : ''}
                ${proofUrl
                    ? `<a href="${proofUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:underline">Lihat Bukti Penolakan ↗</a>`
                    : `<span class="text-[10px] font-medium text-amber-600">Bukti belum diunggah</span>`}
            </div>
        `;
    }

    if (['SURAT_DITERBITKAN', 'SURAT_DITANDATANGANI', 'MENUNGGU_BALASAN_PERUSAHAAN', 'ONPROCESS'].includes((row.status || '').toUpperCase())) {
        return `
            <div class="space-y-1 text-[11px]">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-amber-500/10 text-amber-700 dark:text-amber-400">
                    Belum Lapor Balasan
                </span>
                ${row.nomor_surat ? `<div class="text-[10px] font-mono text-muted-foreground">No: ${escapeHtml(row.nomor_surat)}</div>` : ''}
            </div>
        `;
    }

    return `<span class="text-[11px] text-muted-foreground">-</span>`;
}

function renderStatusCell(row: {
    status: string;
    status_label: string;
    rejection_source?: string | null;
}): string {
    const st = (row.status || '').toUpperCase();
    if (st === 'MENUNGGU_KOORDINATOR') {
        return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-500/10 text-amber-700 dark:text-amber-400">Menunggu ACC</span>`;
    }
    if (st === 'DISETUJUI_DOSEN_WALI') {
        return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-500/10 text-amber-700 dark:text-amber-400">Disetujui Wali • Menunggu ACC</span>`;
    }
    if (st === 'MENUNGGU_DOSEN_WALI') {
        return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-muted text-muted-foreground">Menunggu Wali</span>`;
    }
    if (st === 'MENUNGGU_DOSEN_PEMBIMBING') {
        return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-indigo-500/10 text-indigo-700 dark:text-indigo-400">Menunggu Pembimbing</span>`;
    }
    if (st === 'MENUNGGU_SEKERTARIAT') {
        return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-blue-500/10 text-blue-700 dark:text-blue-400">Menunggu No. Surat</span>`;
    }
    if (st === 'AKTIF') {
        return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">Aktif Bimbingan</span>`;
    }
    if (st === 'DITOLAK') {
        const label = row.rejection_source === 'PERUSAHAAN' ? 'Ditolak Perusahaan' : 'Ditolak Reviewer';
        return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-destructive/10 text-destructive">${label}</span>`;
    }

    return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">${escapeHtml(row.status_label || 'Disetujui')}</span>`;
}

// ==================== KP LOGIC ====================
const kpApplicationsList = computed<KpApplication[]>(() => props.kp?.applications || []);
const kpDosenOptions = computed<DosenOption[]>(() => props.kp?.dosen_options || []);
const kpStats = computed<KpStats>(() => props.kp?.stats || { total: 0, pending: 0, approved: 0, rejected: 0, balasan: 0, multiple_attempts: 0 });

const kpStatusFilter = ref<string>('all');
const onlyMultipleKp = ref<boolean>(false);
const selectedKpApp = ref<KpApplication | null>(null);
const isKpModalOpen = ref(false);

const verifyKpForm = useForm({
    status: 'DISETUJUI',
    pembimbing_id: '' as string | number,
    catatan: '',
});

const KP_IN_PROGRESS_STATUSES = [
    'DISETUJUI',
    'MENUNGGU_DOSEN_PEMBIMBING',
    'MENUNGGU_SEKERTARIAT',
    'ONPROCESS',
    'SURAT_DITERBITKAN',
    'SURAT_DITANDATANGANI',
    'MENUNGGU_BALASAN_PERUSAHAAN',
    'AKTIF',
    'SELESAI',
];

const filteredKpApplications = computed(() => {
    return kpApplicationsList.value.filter((app) => {
        if (selectedProdiFilter.value && String(app.prodi_id) !== selectedProdiFilter.value) {
            return false;
        }
        if (onlyMultipleKp.value && !app.has_multiple_attempts) {
            return false;
        }
        if (kpStatusFilter.value !== 'all') {
            if (kpStatusFilter.value === 'MENUNGGU_KOORDINATOR') {
                if (app.status !== 'MENUNGGU_KOORDINATOR') return false;
            } else if (kpStatusFilter.value === 'DISETUJUI') {
                if (!KP_IN_PROGRESS_STATUSES.includes(app.status)) return false;
            } else if (kpStatusFilter.value === 'BALASAN_PERUSAHAAN') {
                if (!app.status_diterima_perusahaan) return false;
            } else if (kpStatusFilter.value === 'DITOLAK') {
                if (app.status !== 'DITOLAK') return false;
            }
        }
        return true;
    });
});

function openKpVerifyModal(app: KpApplication) {
    selectedKpApp.value = app;
    verifyKpForm.status = app.status === 'DITOLAK' ? 'DITOLAK' : 'DISETUJUI';
    verifyKpForm.catatan = app.koordinator_approval?.catatan || '';
    verifyKpForm.pembimbing_id = app.pembimbing_id || app.dosen_wali_id || '';
    isKpModalOpen.value = true;
}

function submitKpVerify() {
    if (!selectedKpApp.value) return;

    if (verifyKpForm.status === 'DISETUJUI' && !verifyKpForm.pembimbing_id) {
        toast.error('Harap pilih Dosen Pembimbing terlebih dahulu!');
        return;
    }

    verifyKpForm.post(`/koordinator/verifikasi-kp/${selectedKpApp.value.id}`, {
        onSuccess: () => {
            toast.success('Verifikasi KP berhasil disimpan!');
            isKpModalOpen.value = false;
        },
        onError: () => {
            toast.error('Gagal menyimpan verifikasi KP.');
        },
    });
}

// ==================== MBKM LOGIC ====================
const mbkmApplicationsList = computed<MbkmApplication[]>(() => props.mbkm?.applications || []);
const mbkmDosenOptions = computed<DosenOption[]>(() => props.mbkm?.dosen_options || []);
const mbkmStats = computed<MbkmStats>(() => props.mbkm?.stats || { total: 0, pending: 0, approved: 0, rejected: 0, balasan: 0, multiple_attempts: 0 });

const mbkmStatusFilter = ref<string>('all');
const onlyMultipleMbkm = ref<boolean>(false);
const selectedMbkmApp = ref<MbkmApplication | null>(null);
const isMbkmModalOpen = ref(false);

const verifyMbkmForm = useForm({
    status: 'DISETUJUI',
    pembimbing_id: '' as string | number,
    catatan: '',
});

const MBKM_IN_PROGRESS_STATUSES = [
    'DISETUJUI',
    'MENUNGGU_SEKERTARIAT',
    'ONPROCESS',
    'SURAT_DITERBITKAN',
    'AKTIF',
    'SELESAI',
];

const filteredMbkmApplications = computed(() => {
    return mbkmApplicationsList.value.filter((app) => {
        if (selectedProdiFilter.value && String(app.prodi_id) !== selectedProdiFilter.value) {
            return false;
        }
        if (onlyMultipleMbkm.value && !app.has_multiple_attempts) {
            return false;
        }
        if (mbkmStatusFilter.value !== 'all') {
            if (mbkmStatusFilter.value === 'MENUNGGU_KOORDINATOR') {
                if (app.status !== 'MENUNGGU_KOORDINATOR') return false;
            } else if (mbkmStatusFilter.value === 'DISETUJUI') {
                if (!MBKM_IN_PROGRESS_STATUSES.includes(app.status)) return false;
            } else if (mbkmStatusFilter.value === 'BALASAN_PERUSAHAAN') {
                if (!app.status_diterima_perusahaan) return false;
            } else if (mbkmStatusFilter.value === 'DITOLAK') {
                if (app.status !== 'DITOLAK') return false;
            }
        }
        return true;
    });
});

function openMbkmVerifyModal(app: MbkmApplication) {
    selectedMbkmApp.value = app;
    verifyMbkmForm.status = app.status === 'DITOLAK' ? 'DITOLAK' : 'DISETUJUI';
    verifyMbkmForm.catatan = app.catatan_koordinator || '';
    verifyMbkmForm.pembimbing_id = app.pembimbing_id || app.dosen_wali_id || '';
    isMbkmModalOpen.value = true;
}

function submitMbkmVerify() {
    if (!selectedMbkmApp.value) return;

    if (verifyMbkmForm.status === 'DISETUJUI' && !verifyMbkmForm.pembimbing_id) {
        toast.error('Harap pilih Dosen Pembimbing terlebih dahulu!');
        return;
    }

    verifyMbkmForm.post(`/koordinator/verifikasi-mbkm/${selectedMbkmApp.value.id}`, {
        onSuccess: () => {
            toast.success('Verifikasi MBKM & pemplotan Pembimbing berhasil disimpan!');
            isMbkmModalOpen.value = false;
        },
        onError: () => {
            toast.error('Gagal menyimpan verifikasi MBKM.');
        },
    });
}

// ==================== STUDENT HISTORY MODAL ====================
const isHistoryModalOpen = ref(false);
const historyModalTitle = ref('');
const historyModalSubtitle = ref('');
const historyModalItems = ref<HistoryItem[]>([]);
const historyModalActiveId = ref<number | null>(null);

function openHistoryModal(
    studentName: string,
    nim: string,
    items: HistoryItem[],
    activeId: number,
    kind: 'KP' | 'MBKM'
) {
    historyModalTitle.value = `Riwayat Pengajuan ${kind} - ${studentName}`;
    historyModalSubtitle.value = `NIM: ${nim} • Total ${items.length} kali pengajuan`;
    historyModalItems.value = items;
    historyModalActiveId.value = activeId;
    isHistoryModalOpen.value = true;
}

if (typeof window !== 'undefined') {
    (window as any).openKpVerifyModalById = (id: number) => {
        const app = kpApplicationsList.value.find((a) => a.id === id);
        if (app) openKpVerifyModal(app);
    };
    (window as any).openMbkmVerifyModalById = (id: number) => {
        const app = mbkmApplicationsList.value.find((a) => a.id === id);
        if (app) openMbkmVerifyModal(app);
    };
    (window as any).openKpHistoryModalById = (id: number) => {
        const app = kpApplicationsList.value.find((a) => a.id === id);
        if (app) {
            openHistoryModal(
                app.mahasiswa_name,
                app.npp_nim,
                app.student_history || [],
                app.id,
                'KP'
            );
        }
    };
    (window as any).openMbkmHistoryModalById = (id: number) => {
        const app = mbkmApplicationsList.value.find((a) => a.id === id);
        if (app) {
            openHistoryModal(
                app.nama,
                app.nim,
                app.student_history || [],
                app.id,
                'MBKM'
            );
        }
    };
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Koordinator', href: '#' },
            { title: 'Verifikasi Pengajuan', href: '/koordinator/verifikasi-pengajuan' },
        ],
    },
});

const kpDtColumns = [
    {
        data: 'mahasiswa_name',
        title: 'Mahasiswa',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => `
            <div>
                <div class="font-semibold text-foreground tracking-tight">${escapeHtml(row.mahasiswa_name)}</div>
                <div class="text-[11px] text-muted-foreground font-mono">NIM: ${escapeHtml(row.npp_nim)}</div>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <span class="text-[10px] text-muted-foreground">${escapeHtml(row.prodi_nama || 'KP')} • Smt ${escapeHtml(row.academic_info.semester)} • IPK ${escapeHtml(row.academic_info.ipk)}</span>
                </div>
                ${renderAttemptBadgeHtml(row)}
            </div>
        `,
    },
    {
        data: 'nama_perusahaan',
        title: 'Perusahaan / Instansi',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => `
            <div>
                <div class="font-medium text-foreground">${escapeHtml(row.nama_perusahaan)}</div>
                <div class="text-[11px] text-muted-foreground line-clamp-1">${escapeHtml(row.alamat_perusahaan)}</div>
                <div class="text-[10px] text-muted-foreground mt-0.5">Topik: ${escapeHtml(row.rencana_topik || '-')}</div>
                <div class="text-[10px] text-muted-foreground">Rencana: ${escapeHtml(row.rencana_tgl_mulai)} s/d ${escapeHtml(row.rencana_tgl_selesai)}</div>
            </div>
        `,
    },
    {
        data: 'dosen_wali_name',
        title: 'Wali & Pembimbing',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => `
            <div class="text-[11px] space-y-0.5">
                <div><span class="text-muted-foreground">Wali:</span> ${escapeHtml(row.dosen_wali_name)}</div>
                <div><span class="text-muted-foreground">Pembimbing:</span> <span class="${row.pembimbing_name !== '-' ? 'font-medium text-foreground' : 'text-amber-600'}">${escapeHtml(row.pembimbing_name)}</span></div>
            </div>
        `,
    },
    {
        data: 'status_diterima_perusahaan',
        title: 'Balasan Perusahaan & Tgl Aktual',
        className: 'text-xs',
        render: (data: any, type: any, row: KpApplication) => renderCompanyResponseCell(row),
    },
    {
        data: 'status',
        title: 'Status',
        className: 'text-xs',
        render: (data: string, type: any, row: KpApplication) => renderStatusCell(row),
    },
    {
        data: null,
        title: 'Aksi',
        className: 'text-right text-xs whitespace-nowrap',
        orderable: false,
        render: (data: any, type: any, row: KpApplication) => {
            const total = row.total_attempts || 1;
            const historyBtn = total > 1
                ? `<button onclick="window.openKpHistoryModalById(${row.id})" class="inline-flex items-center px-2 py-1 border border-input bg-background hover:bg-muted text-foreground text-xs font-medium rounded transition-colors cursor-pointer">
                        Riwayat (${total})
                   </button>`
                : '';

            return `
                <div class="inline-flex items-center justify-end gap-1.5">
                    ${historyBtn}
                    <button onclick="window.openKpVerifyModalById(${row.id})" class="inline-flex items-center px-2.5 py-1 bg-primary text-primary-foreground hover:bg-primary/90 text-xs font-medium rounded transition-colors cursor-pointer">
                        Verifikasi
                    </button>
                </div>
            `;
        },
    },
];

const mbkmDtColumns = [
    {
        data: 'nama',
        title: 'Mahasiswa',
        className: 'text-xs',
        render: (data: string, type: any, row: MbkmApplication) => `
            <div>
                <div class="font-semibold text-foreground tracking-tight">${escapeHtml(row.nama)}</div>
                <div class="text-[11px] text-muted-foreground font-mono">NIM: ${escapeHtml(row.nim)}</div>
                <div class="text-[10px] text-muted-foreground">Prodi: ${escapeHtml(row.prodi)}</div>
                <div class="text-[10px] text-muted-foreground font-mono">No. HP: ${escapeHtml(row.phone || '-')}</div>
                ${renderAttemptBadgeHtml(row)}
            </div>
        `,
    },
    {
        data: 'nama_perusahaan',
        title: 'Perusahaan / Lokasi MBKM',
        className: 'text-xs',
        render: (data: string, type: any, row: MbkmApplication) => `
            <div>
                <div class="font-medium text-foreground">${escapeHtml(row.nama_perusahaan)}</div>
                <div class="text-[11px] text-muted-foreground line-clamp-1">${escapeHtml(row.alamat_perusahaan)}</div>
                ${row.link_berkas_gdrive ? `
                    <a href="${escapeHtml(row.link_berkas_gdrive)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] text-primary hover:underline mt-0.5 font-medium">
                        Lihat Berkas MBKM ↗
                    </a>
                ` : ''}
            </div>
        `,
    },
    {
        data: 'pembimbing_name',
        title: 'Pembimbing & Wali',
        className: 'text-xs',
        render: (data: string, type: any, row: MbkmApplication) => `
            <div class="text-[11px] space-y-0.5">
                <div><span class="text-muted-foreground">Wali:</span> ${escapeHtml(row.dosen_wali_name)}</div>
                <div><span class="text-muted-foreground">Pembimbing:</span> <span class="${row.pembimbing_name !== '-' ? 'font-medium text-foreground' : 'text-amber-600'}">${escapeHtml(row.pembimbing_name)}</span></div>
            </div>
        `,
    },
    {
        data: 'status_diterima_perusahaan',
        title: 'Balasan Perusahaan & Tgl Aktual',
        className: 'text-xs',
        render: (data: any, type: any, row: MbkmApplication) => renderCompanyResponseCell(row),
    },
    {
        data: 'status',
        title: 'Status',
        className: 'text-xs',
        render: (data: string, type: any, row: MbkmApplication) => renderStatusCell(row),
    },
    {
        data: null,
        title: 'Aksi',
        className: 'text-right text-xs whitespace-nowrap',
        orderable: false,
        render: (data: any, type: any, row: MbkmApplication) => {
            const total = row.total_attempts || 1;
            const historyBtn = total > 1
                ? `<button onclick="window.openMbkmHistoryModalById(${row.id})" class="inline-flex items-center px-2 py-1 border border-input bg-background hover:bg-muted text-foreground text-xs font-medium rounded transition-colors cursor-pointer">
                        Riwayat (${total})
                   </button>`
                : '';

            return `
                <div class="inline-flex items-center justify-end gap-1.5">
                    ${historyBtn}
                    <button onclick="window.openMbkmVerifyModalById(${row.id})" class="inline-flex items-center px-2.5 py-1 bg-primary text-primary-foreground hover:bg-primary/90 text-xs font-medium rounded transition-colors cursor-pointer">
                        Verifikasi
                    </button>
                </div>
            `;
        },
    },
];

const dtOptions = {
    pageLength: 10,
    responsive: true,
    order: [],
    language: {
        search: '',
        searchPlaceholder: 'Cari mahasiswa, NIM, perusahaan...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
        paginate: {
            first: '«',
            previous: '‹',
            next: '›',
            last: '»',
        },
        emptyTable: 'Tidak ada data pengajuan yang ditemukan.',
    },
};
</script>

<template>
    <Head title="Verifikasi Pengajuan (KP & MBKM)" />

    <div class="flex flex-col gap-4 p-4 md:p-6 w-full">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <ShieldCheck class="h-5 w-5 text-primary" />
                    <span>Verifikasi Pengajuan Mahasiswa</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Validasi usulan Kerja Praktik (KP) & MBKM, pantau bukti balasan perusahaan, tanggal aktual, dan riwayat pengajuan ganda.
                </p>
            </div>

            <!-- Tab Switcher (KP vs MBKM) -->
            <div class="flex items-center gap-1 border rounded-lg p-0.5 bg-muted/40">
                <button
                    v-if="canSeeKpTab"
                    type="button"
                    @click="activeTab = 'kp'"
                    :class="[
                        'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium transition-colors cursor-pointer',
                        activeTab === 'kp'
                            ? 'bg-background text-foreground font-semibold shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    ]"
                >
                    <Briefcase class="w-3.5 h-3.5" />
                    <span>Kerja Praktik</span>
                    <span
                        v-if="kpStats.pending > 0"
                        class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-700 dark:text-amber-400"
                    >
                        {{ kpStats.pending }}
                    </span>
                </button>

                <button
                    v-if="canSeeMbkmTab"
                    type="button"
                    @click="activeTab = 'mbkm'"
                    :class="[
                        'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium transition-colors cursor-pointer',
                        activeTab === 'mbkm'
                            ? 'bg-background text-foreground font-semibold shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    ]"
                >
                    <GraduationCap class="w-3.5 h-3.5" />
                    <span>Program MBKM</span>
                    <span
                        v-if="mbkmStats.pending > 0"
                        class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-700 dark:text-amber-400"
                    >
                        {{ mbkmStats.pending }}
                    </span>
                </button>
            </div>
        </div>

        <!-- ==================== TAB 1: KERJA PRAKTIK ==================== -->
        <div v-show="activeTab === 'kp' && canSeeKpTab" class="flex flex-col gap-3">
            <!-- Filter Tabs Strip -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-2 text-xs">
                <div class="flex items-center gap-1 overflow-x-auto">
                    <button
                        type="button"
                        @click="kpStatusFilter = 'all'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpStatusFilter === 'all'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Semua <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.total }})</span>
                    </button>
                    <button
                        type="button"
                        @click="kpStatusFilter = 'MENUNGGU_KOORDINATOR'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpStatusFilter === 'MENUNGGU_KOORDINATOR'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Menunggu ACC <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.pending }})</span>
                    </button>
                    <button
                        type="button"
                        @click="kpStatusFilter = 'DISETUJUI'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpStatusFilter === 'DISETUJUI'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Proses / Aktif <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.approved }})</span>
                    </button>
                    <button
                        type="button"
                        @click="kpStatusFilter = 'BALASAN_PERUSAHAAN'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpStatusFilter === 'BALASAN_PERUSAHAAN'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Balasan Perusahaan <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.balasan ?? 0 }})</span>
                    </button>
                    <button
                        type="button"
                        @click="kpStatusFilter = 'DITOLAK'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            kpStatusFilter === 'DITOLAK'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Ditolak <span class="ml-1 text-[11px] text-muted-foreground">({{ kpStats.rejected ?? 0 }})</span>
                    </button>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        v-if="(kpStats.multiple_attempts ?? 0) > 0"
                        type="button"
                        @click="onlyMultipleKp = !onlyMultipleKp"
                        :class="[
                            'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border text-[11px] font-semibold transition-colors cursor-pointer',
                            onlyMultipleKp
                                ? 'border-indigo-500 bg-indigo-500/10 text-indigo-700 dark:text-indigo-400'
                                : 'border-input bg-background text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        <History class="w-3 h-3" />
                        <span>Pengajuan &gt;1x ({{ kpStats.multiple_attempts }})</span>
                    </button>

                    <!-- Prodi Switcher Filter -->
                    <div v-if="kpProdiOptions.length > 1" class="flex items-center gap-1.5">
                        <span class="text-muted-foreground text-[11px]">Prodi:</span>
                        <select
                            v-model="selectedProdiFilter"
                            @change="applyProdiFilter"
                            class="h-7 rounded border border-input bg-background px-2 text-xs focus:outline-none cursor-pointer"
                        >
                            <option value="">Semua Prodi ({{ kpProdiOptions.length }})</option>
                            <option v-for="p in kpProdiOptions" :key="p.id" :value="String(p.id)">
                                {{ p.nama }} ({{ p.jenjang }})
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Table KP -->
            <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs">
                <div class="datatable-wrapper overflow-x-auto">
                    <DataTable :data="filteredKpApplications" :columns="kpDtColumns" :options="dtOptions" class="w-full align-middle text-xs" />
                </div>
            </div>
        </div>

        <!-- ==================== TAB 2: PROGRAM MBKM ==================== -->
        <div v-show="activeTab === 'mbkm' && canSeeMbkmTab" class="flex flex-col gap-3">
            <!-- Filter Tabs Strip MBKM -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-2 text-xs">
                <div class="flex items-center gap-1 overflow-x-auto">
                    <button
                        type="button"
                        @click="mbkmStatusFilter = 'all'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmStatusFilter === 'all'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Semua <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.total }})</span>
                    </button>
                    <button
                        type="button"
                        @click="mbkmStatusFilter = 'MENUNGGU_KOORDINATOR'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmStatusFilter === 'MENUNGGU_KOORDINATOR'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Menunggu ACC <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.pending }})</span>
                    </button>
                    <button
                        type="button"
                        @click="mbkmStatusFilter = 'DISETUJUI'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmStatusFilter === 'DISETUJUI'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Proses / Aktif <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.approved }})</span>
                    </button>
                    <button
                        type="button"
                        @click="mbkmStatusFilter = 'BALASAN_PERUSAHAAN'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmStatusFilter === 'BALASAN_PERUSAHAAN'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Balasan Perusahaan <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.balasan ?? 0 }})</span>
                    </button>
                    <button
                        type="button"
                        @click="mbkmStatusFilter = 'DITOLAK'"
                        :class="[
                            'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                            mbkmStatusFilter === 'DITOLAK'
                                ? 'bg-muted text-foreground font-semibold'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        Ditolak <span class="ml-1 text-[11px] text-muted-foreground">({{ mbkmStats.rejected }})</span>
                    </button>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        v-if="(mbkmStats.multiple_attempts ?? 0) > 0"
                        type="button"
                        @click="onlyMultipleMbkm = !onlyMultipleMbkm"
                        :class="[
                            'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border text-[11px] font-semibold transition-colors cursor-pointer',
                            onlyMultipleMbkm
                                ? 'border-indigo-500 bg-indigo-500/10 text-indigo-700 dark:text-indigo-400'
                                : 'border-input bg-background text-muted-foreground hover:text-foreground'
                        ]"
                    >
                        <History class="w-3 h-3" />
                        <span>Pengajuan &gt;1x ({{ mbkmStats.multiple_attempts }})</span>
                    </button>

                    <div v-if="mbkmProdiOptions.length > 1" class="flex items-center gap-1.5">
                        <span class="text-muted-foreground text-[11px]">Prodi:</span>
                        <select
                            v-model="selectedProdiFilter"
                            @change="applyProdiFilter"
                            class="h-7 rounded border border-input bg-background px-2 text-xs focus:outline-none cursor-pointer"
                        >
                            <option value="">Semua Prodi ({{ mbkmProdiOptions.length }})</option>
                            <option v-for="p in mbkmProdiOptions" :key="p.id" :value="String(p.id)">
                                {{ p.nama }} ({{ p.jenjang }})
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Table MBKM -->
            <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs">
                <div class="datatable-wrapper overflow-x-auto">
                    <DataTable :data="filteredMbkmApplications" :columns="mbkmDtColumns" :options="dtOptions" class="w-full align-middle text-xs" />
                </div>
            </div>
        </div>

        <!-- ==================== MODAL VERIFIKASI KP ==================== -->
        <Dialog :open="isKpModalOpen" @update:open="(val) => isKpModalOpen = val">
            <DialogContent class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Verifikasi Pengajuan KP</DialogTitle>
                    <DialogDescription>
                        Konfirmasi persetujuan pengajuan Kerja Praktik mahasiswa, periksa bukti balasan perusahaan, serta pantau riwayat pengajuan sebelumnya.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedKpApp" class="space-y-4 py-1 text-xs">
                    <!-- Ringkasan Pengajuan Saat Ini -->
                    <div class="p-3 rounded-lg bg-muted/40 border space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-bold text-foreground">
                                {{ selectedKpApp.mahasiswa_name }} • {{ selectedKpApp.npp_nim }}
                            </div>
                            <span
                                v-if="(selectedKpApp.total_attempts ?? 1) > 1"
                                class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 border border-indigo-500/20"
                            >
                                Pengajuan ke-{{ selectedKpApp.attempt_number }} dari {{ selectedKpApp.total_attempts }}
                            </span>
                        </div>
                        <div class="text-muted-foreground">
                            Perusahaan: <strong class="text-foreground">{{ selectedKpApp.nama_perusahaan }}</strong>
                        </div>
                        <div class="text-[11px] text-muted-foreground">Topik: {{ selectedKpApp.rencana_topik || '-' }}</div>
                        <div class="text-[11px] text-muted-foreground flex flex-wrap gap-3">
                            <span>Rencana: {{ selectedKpApp.rencana_tgl_mulai }} s/d {{ selectedKpApp.rencana_tgl_selesai }}</span>
                            <span v-if="selectedKpApp.nomor_surat" class="font-mono">No. Surat: {{ selectedKpApp.nomor_surat }}</span>
                        </div>
                    </div>

                    <!-- Konfirmasi Balasan Perusahaan Saat Ini -->
                    <div
                        v-if="selectedKpApp.status_diterima_perusahaan || selectedKpApp.bukti_balasan_perusahaan"
                        class="p-3 rounded-lg border space-y-2"
                        :class="selectedKpApp.status_diterima_perusahaan === 'DITOLAK' ? 'bg-destructive/5 border-destructive/30' : 'bg-emerald-500/5 border-emerald-500/30'"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-semibold flex items-center gap-1.5 text-foreground">
                                <FileCheck class="w-3.5 h-3.5" />
                                <span>Konfirmasi Balasan Perusahaan</span>
                            </div>
                            <span
                                class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                :class="selectedKpApp.status_diterima_perusahaan === 'DITOLAK' ? 'bg-destructive/10 text-destructive' : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'"
                            >
                                {{ selectedKpApp.status_diterima_perusahaan === 'DITOLAK' ? 'Ditolak Perusahaan' : 'Diterima Perusahaan' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-muted-foreground">
                            <div>Tanggal Lapor: <strong class="text-foreground">{{ selectedKpApp.tanggal_lapor || '-' }}</strong></div>
                            <div>
                                Tanggal Aktual:
                                <strong class="text-foreground">
                                    {{ selectedKpApp.tanggal_mulai_aktual || '-' }} s/d {{ selectedKpApp.tanggal_selesai_aktual || '-' }}
                                </strong>
                            </div>
                        </div>
                        <div class="pt-0.5">
                            <a
                                v-if="selectedKpApp.bukti_balasan_perusahaan"
                                :href="selectedKpApp.bukti_balasan_perusahaan"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded border bg-background text-primary font-semibold hover:bg-muted text-[11px]"
                            >
                                <ExternalLink class="w-3 h-3" />
                                <span>Lihat Bukti Balasan Perusahaan</span>
                            </a>
                            <span v-else class="inline-flex items-center gap-1 text-[11px] text-amber-600 font-medium">
                                <AlertTriangle class="w-3.5 h-3.5" />
                                <span>Mahasiswa belum mengunggah file bukti balasan.</span>
                            </span>
                        </div>
                    </div>

                    <!-- Riwayat Pengajuan Sebelumnya (Tracing Multi-Pengajuan) -->
                    <div
                        v-if="(selectedKpApp.student_history?.length ?? 0) > 1"
                        class="rounded-lg border border-indigo-500/30 bg-indigo-500/5 p-3 space-y-2.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="font-bold text-foreground flex items-center gap-1.5">
                                <History class="w-4 h-4 text-indigo-600 dark:text-indigo-400" />
                                <span>Riwayat Pengajuan Mahasiswa ({{ selectedKpApp.student_history?.length }} Pengajuan)</span>
                            </div>
                            <span class="text-[10px] text-muted-foreground">Cek status &amp; bukti penolakan perusahaan sebelumnya</span>
                        </div>

                        <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                            <div
                                v-for="hist in selectedKpApp.student_history"
                                :key="hist.id"
                                class="p-2.5 rounded-md border bg-background text-[11px] space-y-1"
                                :class="hist.id === selectedKpApp.id ? 'border-primary/50 ring-1 ring-primary/20' : 'border-border'"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <div class="flex items-center gap-1.5 font-semibold text-foreground">
                                        <span class="px-1.5 py-0.5 rounded bg-muted font-mono text-[10px]">#{{ hist.attempt_number }}</span>
                                        <span>{{ hist.nama_perusahaan }}</span>
                                        <span
                                            v-if="hist.id === selectedKpApp.id"
                                            class="px-1.5 py-0.5 rounded text-[10px] bg-primary/10 text-primary font-semibold"
                                        >
                                            Sedang Ditinjau
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-muted-foreground">{{ hist.created_at }}</span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-[10px]">
                                    <span class="px-1.5 py-0.5 rounded bg-muted text-foreground font-medium">
                                        Status: {{ hist.status_label }}
                                    </span>
                                    <span
                                        v-if="hist.status_diterima_perusahaan === 'DITOLAK'"
                                        class="px-1.5 py-0.5 rounded bg-destructive/10 text-destructive font-semibold"
                                    >
                                        Ditolak Perusahaan
                                    </span>
                                    <span
                                        v-else-if="hist.status_diterima_perusahaan === 'DITERIMA'"
                                        class="px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-semibold"
                                    >
                                        Diterima Perusahaan ({{ hist.tanggal_mulai_aktual || '-' }} s/d {{ hist.tanggal_selesai_aktual || '-' }})
                                    </span>
                                    <span v-else class="text-muted-foreground">
                                        Balasan Perusahaan: Belum Lapor
                                    </span>
                                </div>

                                <div v-if="hist.rejection_note" class="text-[10px] text-muted-foreground">
                                    Catatan: {{ hist.rejection_note }}
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                    <span class="text-[10px] text-muted-foreground">{{ hist.periode_label }}</span>
                                    <a
                                        v-if="hist.bukti_balasan_perusahaan"
                                        :href="hist.bukti_balasan_perusahaan"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:underline"
                                    >
                                        <ExternalLink class="w-3 h-3" />
                                        <span>Lihat Bukti</span>
                                    </a>
                                    <span
                                        v-else-if="hist.status_diterima_perusahaan === 'DITOLAK'"
                                        class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-600"
                                    >
                                        <AlertTriangle class="w-3 h-3" />
                                        <span>Bukti penolakan belum diunggah</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold">Keputusan Koordinator</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer text-xs"
                                :class="verifyKpForm.status === 'DISETUJUI' ? 'border-primary bg-primary/5 font-semibold text-foreground' : 'border-input hover:bg-muted/40 text-muted-foreground'"
                            >
                                <input type="radio" v-model="verifyKpForm.status" value="DISETUJUI" class="sr-only" />
                                <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                                <span>Setujui Usulan</span>
                            </label>
                            <label
                                class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer text-xs"
                                :class="verifyKpForm.status === 'DITOLAK' ? 'border-destructive bg-destructive/5 font-semibold text-destructive' : 'border-input hover:bg-muted/40 text-muted-foreground'"
                            >
                                <input type="radio" v-model="verifyKpForm.status" value="DITOLAK" class="sr-only" />
                                <XCircle class="h-4 w-4 text-destructive" />
                                <span>Tolak Usulan</span>
                            </label>
                        </div>
                    </div>

                    <div v-if="verifyKpForm.status === 'DISETUJUI'" class="space-y-1">
                        <Label class="text-xs font-semibold">
                            Pilih Dosen Pembimbing <span class="text-destructive">*</span>
                        </Label>
                        <select
                            v-model="verifyKpForm.pembimbing_id"
                            class="w-full px-2.5 py-1.5 text-xs rounded-md border border-input bg-background text-foreground h-8 focus:ring-1 focus:ring-primary"
                        >
                            <option value="" disabled>-- Pilih Dosen Pembimbing --</option>
                            <option v-for="dosen in kpDosenOptions" :key="dosen.id" :value="dosen.id">
                                {{ dosen.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <Label class="text-xs font-semibold">Catatan (Opsional)</Label>
                        <textarea
                            v-model="verifyKpForm.catatan"
                            rows="2"
                            class="w-full p-2 text-xs rounded-md border border-input bg-background text-foreground focus:ring-1 focus:ring-primary"
                            placeholder="Tuliskan catatan jika ada..."
                        ></textarea>
                    </div>
                </div>

                <DialogFooter class="border-t pt-3 flex justify-end gap-2">
                    <Button variant="outline" size="sm" @click="isKpModalOpen = false">Batal</Button>
                    <Button size="sm" :disabled="verifyKpForm.processing" @click="submitKpVerify">
                        Simpan Keputusan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- ==================== MODAL VERIFIKASI MBKM ==================== -->
        <Dialog :open="isMbkmModalOpen" @update:open="(val) => isMbkmModalOpen = val">
            <DialogContent class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Verifikasi Pengajuan MBKM</DialogTitle>
                    <DialogDescription>
                        Konfirmasi persetujuan pengajuan MBKM mahasiswa, pantau bukti balasan instansi, dan riwayat pengajuan sebelumnya.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedMbkmApp" class="space-y-4 py-1 text-xs">
                    <div class="p-3 rounded-lg bg-muted/40 border space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-bold text-foreground">{{ selectedMbkmApp.nama }} • {{ selectedMbkmApp.nim }}</div>
                            <span
                                v-if="(selectedMbkmApp.total_attempts ?? 1) > 1"
                                class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 border border-indigo-500/20"
                            >
                                Pengajuan ke-{{ selectedMbkmApp.attempt_number }} dari {{ selectedMbkmApp.total_attempts }}
                            </span>
                        </div>
                        <div class="text-muted-foreground flex items-center gap-1.5">
                            <Phone class="w-3 h-3 shrink-0" />
                            <span>No. HP: <strong class="text-foreground font-mono">{{ selectedMbkmApp.phone || '-' }}</strong></span>
                        </div>
                        <div class="text-muted-foreground">Instansi / Mitra: <strong class="text-foreground">{{ selectedMbkmApp.nama_perusahaan }}</strong></div>
                        <div v-if="selectedMbkmApp.link_berkas_gdrive" class="text-[11px] pt-0.5">
                            <a :href="selectedMbkmApp.link_berkas_gdrive" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-primary hover:underline font-medium">
                                <ExternalLink class="w-3 h-3" />
                                <span>Buka Berkas Google Drive</span>
                            </a>
                        </div>
                    </div>

                    <!-- Konfirmasi Balasan Perusahaan Saat Ini -->
                    <div
                        v-if="selectedMbkmApp.status_diterima_perusahaan || selectedMbkmApp.bukti_balasan_perusahaan"
                        class="p-3 rounded-lg border space-y-2"
                        :class="selectedMbkmApp.status_diterima_perusahaan === 'DITOLAK' ? 'bg-destructive/5 border-destructive/30' : 'bg-emerald-500/5 border-emerald-500/30'"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="font-semibold flex items-center gap-1.5 text-foreground">
                                <FileCheck class="w-3.5 h-3.5" />
                                <span>Konfirmasi Balasan Instansi</span>
                            </div>
                            <span
                                class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                :class="selectedMbkmApp.status_diterima_perusahaan === 'DITOLAK' ? 'bg-destructive/10 text-destructive' : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'"
                            >
                                {{ selectedMbkmApp.status_diterima_perusahaan === 'DITOLAK' ? 'Ditolak Instansi' : 'Diterima Instansi' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-muted-foreground">
                            <div>Tanggal Lapor: <strong class="text-foreground">{{ selectedMbkmApp.tanggal_lapor || '-' }}</strong></div>
                            <div>
                                Tanggal Aktual:
                                <strong class="text-foreground">
                                    {{ selectedMbkmApp.tanggal_mulai_aktual || '-' }} s/d {{ selectedMbkmApp.tanggal_selesai_aktual || '-' }}
                                </strong>
                            </div>
                        </div>
                        <div class="pt-0.5">
                            <a
                                v-if="selectedMbkmApp.bukti_balasan_perusahaan"
                                :href="selectedMbkmApp.bukti_balasan_perusahaan"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded border bg-background text-primary font-semibold hover:bg-muted text-[11px]"
                            >
                                <ExternalLink class="w-3 h-3" />
                                <span>Lihat Bukti Balasan Instansi</span>
                            </a>
                            <span v-else class="inline-flex items-center gap-1 text-[11px] text-amber-600 font-medium">
                                <AlertTriangle class="w-3.5 h-3.5" />
                                <span>Mahasiswa belum mengunggah file bukti balasan.</span>
                            </span>
                        </div>
                    </div>

                    <!-- Riwayat Pengajuan MBKM Sebelumnya -->
                    <div
                        v-if="(selectedMbkmApp.student_history?.length ?? 0) > 1"
                        class="rounded-lg border border-indigo-500/30 bg-indigo-500/5 p-3 space-y-2.5"
                    >
                        <div class="font-bold text-foreground flex items-center gap-1.5">
                            <History class="w-4 h-4 text-indigo-600 dark:text-indigo-400" />
                            <span>Riwayat Pengajuan Mahasiswa ({{ selectedMbkmApp.student_history?.length }} Pengajuan)</span>
                        </div>

                        <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                            <div
                                v-for="hist in selectedMbkmApp.student_history"
                                :key="hist.id"
                                class="p-2.5 rounded-md border bg-background text-[11px] space-y-1"
                                :class="hist.id === selectedMbkmApp.id ? 'border-primary/50 ring-1 ring-primary/20' : 'border-border'"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <div class="flex items-center gap-1.5 font-semibold text-foreground">
                                        <span class="px-1.5 py-0.5 rounded bg-muted font-mono text-[10px]">#{{ hist.attempt_number }}</span>
                                        <span>{{ hist.nama_perusahaan }}</span>
                                        <span
                                            v-if="hist.id === selectedMbkmApp.id"
                                            class="px-1.5 py-0.5 rounded text-[10px] bg-primary/10 text-primary font-semibold"
                                        >
                                            Sedang Ditinjau
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-muted-foreground">{{ hist.created_at }}</span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-[10px]">
                                    <span class="px-1.5 py-0.5 rounded bg-muted text-foreground font-medium">
                                        Status: {{ hist.status_label }}
                                    </span>
                                    <span
                                        v-if="hist.status_diterima_perusahaan === 'DITOLAK'"
                                        class="px-1.5 py-0.5 rounded bg-destructive/10 text-destructive font-semibold"
                                    >
                                        Ditolak Instansi
                                    </span>
                                    <span
                                        v-else-if="hist.status_diterima_perusahaan === 'DITERIMA'"
                                        class="px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-semibold"
                                    >
                                        Diterima Instansi ({{ hist.tanggal_mulai_aktual || '-' }} s/d {{ hist.tanggal_selesai_aktual || '-' }})
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                    <span class="text-[10px] text-muted-foreground">{{ hist.periode_label }}</span>
                                    <a
                                        v-if="hist.bukti_balasan_perusahaan"
                                        :href="hist.bukti_balasan_perusahaan"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:underline"
                                    >
                                        <ExternalLink class="w-3 h-3" />
                                        <span>Lihat Bukti</span>
                                    </a>
                                    <span
                                        v-else-if="hist.status_diterima_perusahaan === 'DITOLAK'"
                                        class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-600"
                                    >
                                        <AlertTriangle class="w-3 h-3" />
                                        <span>Bukti penolakan belum diunggah</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold">Keputusan Koordinator</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer text-xs"
                                :class="verifyMbkmForm.status === 'DISETUJUI' ? 'border-primary bg-primary/5 font-semibold text-foreground' : 'border-input hover:bg-muted/40 text-muted-foreground'"
                            >
                                <input type="radio" v-model="verifyMbkmForm.status" value="DISETUJUI" class="sr-only" />
                                <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                                <span>Setujui Usulan</span>
                            </label>
                            <label
                                class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer text-xs"
                                :class="verifyMbkmForm.status === 'DITOLAK' ? 'border-destructive bg-destructive/5 font-semibold text-destructive' : 'border-input hover:bg-muted/40 text-muted-foreground'"
                            >
                                <input type="radio" v-model="verifyMbkmForm.status" value="DITOLAK" class="sr-only" />
                                <XCircle class="h-4 w-4 text-destructive" />
                                <span>Tolak Usulan</span>
                            </label>
                        </div>
                    </div>

                    <div v-if="verifyMbkmForm.status === 'DISETUJUI'" class="space-y-1">
                        <Label class="text-xs font-semibold">
                            Pilih Dosen Pembimbing MBKM <span class="text-destructive">*</span>
                        </Label>
                        <select
                            v-model="verifyMbkmForm.pembimbing_id"
                            class="w-full px-2.5 py-1.5 text-xs rounded-md border border-input bg-background text-foreground h-8 focus:ring-1 focus:ring-primary"
                        >
                            <option value="" disabled>-- Pilih Dosen Pembimbing --</option>
                            <option v-for="dosen in mbkmDosenOptions" :key="dosen.id" :value="dosen.id">
                                {{ dosen.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <Label class="text-xs font-semibold">Catatan (Opsional)</Label>
                        <textarea
                            v-model="verifyMbkmForm.catatan"
                            rows="2"
                            class="w-full p-2 text-xs rounded-md border border-input bg-background text-foreground focus:ring-1 focus:ring-primary"
                            placeholder="Tuliskan catatan jika ada..."
                        ></textarea>
                    </div>
                </div>

                <DialogFooter class="border-t pt-3 flex justify-end gap-2">
                    <Button variant="outline" size="sm" @click="isMbkmModalOpen = false">Batal</Button>
                    <Button size="sm" :disabled="verifyMbkmForm.processing" @click="submitMbkmVerify">
                        Simpan Keputusan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- ==================== MODAL RIWAYAT PENGAJUAN MAHASISWA ==================== -->
        <Dialog :open="isHistoryModalOpen" @update:open="(val) => isHistoryModalOpen = val">
            <DialogContent class="sm:max-w-2xl max-h-[85vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <History class="w-4 h-4 text-primary" />
                        <span>{{ historyModalTitle }}</span>
                    </DialogTitle>
                    <DialogDescription>{{ historyModalSubtitle }}</DialogDescription>
                </DialogHeader>

                <div class="space-y-3 py-1 text-xs">
                    <div
                        v-for="item in historyModalItems"
                        :key="item.id"
                        class="rounded-lg border p-3.5 space-y-2"
                        :class="item.id === historyModalActiveId ? 'border-primary/50 bg-primary/5' : 'bg-card'"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 font-bold text-foreground">
                                <span class="px-2 py-0.5 rounded bg-muted font-mono text-[11px]">Pengajuan ke-{{ item.attempt_number }}</span>
                                <span>{{ item.nama_perusahaan }}</span>
                            </div>
                            <span class="text-[11px] text-muted-foreground">{{ item.created_at }}</span>
                        </div>

                        <div class="text-[11px] text-muted-foreground">
                            {{ item.alamat_perusahaan }}
                            <span v-if="item.rencana_topik"> • Topik: {{ item.rencana_topik }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="px-2 py-0.5 rounded bg-muted font-medium text-foreground">
                                Status Sistem: {{ item.status_label }}
                            </span>
                            <span
                                v-if="item.status_diterima_perusahaan === 'DITERIMA'"
                                class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-semibold"
                            >
                                Diterima Perusahaan
                            </span>
                            <span
                                v-else-if="item.status_diterima_perusahaan === 'DITOLAK'"
                                class="px-2 py-0.5 rounded bg-destructive/10 text-destructive font-semibold"
                            >
                                Ditolak Perusahaan
                            </span>
                            <span v-else class="px-2 py-0.5 rounded bg-amber-500/10 text-amber-700 dark:text-amber-400">
                                Belum Lapor Balasan
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-muted-foreground pt-1 border-t border-border/50">
                            <div class="flex items-center gap-1.5">
                                <Calendar class="w-3.5 h-3.5 shrink-0" />
                                <span>
                                    Tgl Aktual:
                                    <strong class="text-foreground">
                                        {{ item.tanggal_mulai_aktual ? `${item.tanggal_mulai_aktual} s/d ${item.tanggal_selesai_aktual || '-'}` : 'Belum diisi' }}
                                    </strong>
                                </span>
                            </div>
                            <div>
                                Lapor: <strong class="text-foreground">{{ item.tanggal_lapor || '-' }}</strong>
                                <span v-if="item.nomor_surat" class="ml-2 font-mono">({{ item.nomor_surat }})</span>
                            </div>
                        </div>

                        <div v-if="item.rejection_note" class="text-[11px] text-muted-foreground">
                            Catatan Penolakan: <span class="text-foreground">{{ item.rejection_note }}</span>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="text-[10px] text-muted-foreground">{{ item.periode_label }}</span>
                            <a
                                v-if="item.bukti_balasan_perusahaan"
                                :href="item.bukti_balasan_perusahaan"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded border bg-background text-primary font-semibold hover:bg-muted text-[11px]"
                            >
                                <ExternalLink class="w-3 h-3" />
                                <span>Buka Bukti Balasan</span>
                            </a>
                            <span
                                v-else-if="item.status_diterima_perusahaan === 'DITOLAK'"
                                class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-600"
                            >
                                <AlertTriangle class="w-3.5 h-3.5" />
                                <span>Bukti penolakan tidak tersedia</span>
                            </span>
                        </div>
                    </div>
                </div>

                <DialogFooter class="border-t pt-3">
                    <Button variant="outline" size="sm" @click="isHistoryModalOpen = false">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
