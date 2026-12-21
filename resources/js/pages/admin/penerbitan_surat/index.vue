<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

import {
    FileSignature,
    Briefcase,
    GraduationCap,
    Send,
    Printer,
    FileCheck2,
    Clock,
    Layers,
    CheckCircle2,
    Calendar,
    Pencil,
    ExternalLink,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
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

interface AcademicInfo {
    semester: number | string;
    ipk: string;
    sks: number | string;
}

interface ApprovalDetail {
    reviewer_name: string;
    status: string;
    catatan: string | null;
    updated_at: string;
}

interface KpApplication {
    id: number;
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
    koordinator_name: string;
    admin_name: string;
    lokasi_kp_id: number;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    rencana_topik: string;
    rencana_tgl_mulai: string;
    rencana_tgl_selesai: string;
    contact_person: string;
    nomor_surat: string | null;
    tanggal_penerbitan_surat: string | null;
    tanggal_penerbitan_surat_raw: string | null;
    notified_at: string | null;
    status: string;
    status_label: string;
    created_at: string;
    dosen_wali_approval: ApprovalDetail | null;
    koordinator_approval: ApprovalDetail | null;
    pembimbing_approval: ApprovalDetail | null;
    admin_approval: ApprovalDetail | null;
}

interface MbkmApplication {
    id: number;
    mahasiswa_id: number;
    mahasiswa_name: string;
    npp_nim: string;
    prodi: string;
    periode_label: string;
    dosen_wali_id: number | null;
    dosen_wali_name: string;
    pembimbing_id: number | null;
    pembimbing_name: string;
    koordinator_name: string;
    admin_name: string;
    lokasi_kp_id: number | null;
    nama_perusahaan: string;
    alamat_perusahaan: string;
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
    tanggal_mulai_aktual_raw?: string | null;
    tanggal_selesai_aktual: string | null;
    tanggal_selesai_aktual_raw?: string | null;
    created_at: string;
}

interface Stats {
    total: number;
    pending: number;
    on_process?: number;
    issued: number;
}

const props = defineProps<{
    applications?: KpApplication[];
    stats?: Stats;
    kp?: {
        applications: KpApplication[];
        stats: Stats;
    };
    mbkm?: {
        applications: MbkmApplication[];
        stats: Stats;
    };
}>();

// Active Tab: 'kp' or 'mbkm'
const activeTab = ref<'kp' | 'mbkm'>('kp');

// KP data
const kpApplicationsList = computed<KpApplication[]>(() => props.kp?.applications || props.applications || []);
const kpStatsData = computed<Stats>(() => props.kp?.stats || props.stats || { total: 0, pending: 0, issued: 0 });

// MBKM data
const mbkmApplicationsList = computed<MbkmApplication[]>(() => props.mbkm?.applications || []);
const mbkmStatsData = computed<Stats>(() => props.mbkm?.stats || { total: 0, pending: 0, issued: 0 });

// Status filters
const selectedKpStatusFilter = ref<string>('MENUNGGU_SEKERTARIAT');
const selectedMbkmStatusFilter = ref<string>('MENUNGGU_SEKERTARIAT');

// Selections
const selectedKpIds = ref<number[]>([]);
const selectedMbkmIds = ref<number[]>([]);

// Modal state
const isModalOpen = ref(false);
const modalType = ref<'kp' | 'mbkm'>('kp');
const isEditMode = ref(false);
const editingTargetId = ref<number | null>(null);
const editOriginalNomorSurat = ref<string>('');
const editGroupPeerCount = ref<number>(0);

const suratKpForm = useForm({
    form_kp_ids: [] as number[],
    nomor_surat: '',
    tanggal_penerbitan_surat: new Date().toISOString().split('T')[0],
    update_group: false,
});

const suratMbkmForm = useForm({
    form_mbkm_ids: [] as number[],
    nomor_surat: '',
    tanggal_penerbitan_surat: new Date().toISOString().split('T')[0],
    tanggal_mulai: '',
    tanggal_selesai: '',
    update_group: false,
});

// Filtered KP list
const filteredKpApplications = computed(() => {
    return kpApplicationsList.value.filter((app) => {
        const st = (app.status || '').toUpperCase();
        if (selectedKpStatusFilter.value !== 'all') {
            if (selectedKpStatusFilter.value === 'MENUNGGU_SEKERTARIAT') {
                return st === 'MENUNGGU_SEKERTARIAT';
            } else if (selectedKpStatusFilter.value === 'ONPROCESS') {
                return st === 'ONPROCESS';
            } else if (selectedKpStatusFilter.value === 'SURAT_DITERBITKAN') {
                return st === 'SURAT_DITERBITKAN' || st === 'MENUNGGU_BALASAN_PERUSAHAAN';
            }
        }
        return true;
    });
});

// Filtered MBKM list
const filteredMbkmApplications = computed(() => {
    return mbkmApplicationsList.value.filter((app) => {
        const st = (app.status || '').toUpperCase();
        if (selectedMbkmStatusFilter.value !== 'all') {
            if (selectedMbkmStatusFilter.value === 'MENUNGGU_SEKERTARIAT') {
                return st === 'MENUNGGU_SEKERTARIAT';
            } else if (selectedMbkmStatusFilter.value === 'ONPROCESS') {
                return st === 'ONPROCESS';
            } else if (selectedMbkmStatusFilter.value === 'SURAT_DITERBITKAN') {
                return st === 'SURAT_DITERBITKAN' || st === 'MENUNGGU_BALASAN_PERUSAHAAN';
            }
        }
        return true;
    });
});

// Selected objects
const selectedKpApplications = computed(() => {
    return kpApplicationsList.value.filter((app) => selectedKpIds.value.includes(app.id));
});

const selectedMbkmApplications = computed(() => {
    return mbkmApplicationsList.value.filter((app) => selectedMbkmIds.value.includes(app.id));
});

// KP selection functions
function toggleSelectionKp(id: number) {
    const idx = selectedKpIds.value.indexOf(id);
    if (idx > -1) {
        selectedKpIds.value.splice(idx, 1);
    } else {
        selectedKpIds.value.push(id);
    }
}

// MBKM selection functions
function toggleSelectionMbkm(id: number) {
    const idx = selectedMbkmIds.value.indexOf(id);
    if (idx > -1) {
        selectedMbkmIds.value.splice(idx, 1);
    } else {
        selectedMbkmIds.value.push(id);
    }
}

// Open modal (Terbitkan)
function openSuratModal(type: 'kp' | 'mbkm', singleApp?: any) {
    modalType.value = type;
    isEditMode.value = false;
    editingTargetId.value = null;
    editOriginalNomorSurat.value = '';
    editGroupPeerCount.value = 0;

    if (type === 'kp') {
        if (singleApp) {
            selectedKpIds.value = [singleApp.id];
            suratKpForm.nomor_surat = singleApp.nomor_surat || '';
            suratKpForm.tanggal_penerbitan_surat = singleApp.tanggal_penerbitan_surat_raw || new Date().toISOString().split('T')[0];
        } else {
            if (selectedKpIds.value.length === 0) {
                toast.error('Pilih minimal satu mahasiswa KP terlebih dahulu!');
                return;
            }
            suratKpForm.nomor_surat = '';
            suratKpForm.tanggal_penerbitan_surat = new Date().toISOString().split('T')[0];
        }
        suratKpForm.update_group = false;
        suratKpForm.form_kp_ids = [...selectedKpIds.value];
    } else {
        if (singleApp) {
            selectedMbkmIds.value = [singleApp.id];
            suratMbkmForm.nomor_surat = singleApp.nomor_surat || '';
            suratMbkmForm.tanggal_penerbitan_surat = singleApp.tanggal_penerbitan_surat_raw || new Date().toISOString().split('T')[0];
            suratMbkmForm.tanggal_mulai = singleApp.tanggal_mulai_aktual_raw || '';
            suratMbkmForm.tanggal_selesai = singleApp.tanggal_selesai_aktual_raw || '';
        } else {
            if (selectedMbkmIds.value.length === 0) {
                toast.error('Pilih minimal satu mahasiswa MBKM terlebih dahulu!');
                return;
            }
            suratMbkmForm.nomor_surat = '';
            suratMbkmForm.tanggal_penerbitan_surat = new Date().toISOString().split('T')[0];
            suratMbkmForm.tanggal_mulai = '';
            suratMbkmForm.tanggal_selesai = '';
        }
        suratMbkmForm.update_group = false;
        suratMbkmForm.form_mbkm_ids = [...selectedMbkmIds.value];
    }

    isModalOpen.value = true;
}

// Open modal (Edit Nomor Surat)
function openEditSuratModal(type: 'kp' | 'mbkm', app: any) {
    modalType.value = type;
    isEditMode.value = true;
    editingTargetId.value = app.id;
    editOriginalNomorSurat.value = app.nomor_surat || '';

    if (type === 'kp') {
        selectedKpIds.value = [app.id];
        const peers = app.nomor_surat
            ? kpApplicationsList.value.filter((item) => item.nomor_surat === app.nomor_surat)
            : [app];
        editGroupPeerCount.value = peers.length;
        suratKpForm.form_kp_ids = [app.id];
        suratKpForm.nomor_surat = app.nomor_surat || '';
        suratKpForm.tanggal_penerbitan_surat = app.tanggal_penerbitan_surat_raw || new Date().toISOString().split('T')[0];
        suratKpForm.update_group = peers.length > 1;
    } else {
        selectedMbkmIds.value = [app.id];
        const peers = app.nomor_surat
            ? mbkmApplicationsList.value.filter((item) => item.nomor_surat === app.nomor_surat)
            : [app];
        editGroupPeerCount.value = peers.length;
        suratMbkmForm.form_mbkm_ids = [app.id];
        suratMbkmForm.nomor_surat = app.nomor_surat || '';
        suratMbkmForm.tanggal_penerbitan_surat = app.tanggal_penerbitan_surat_raw || new Date().toISOString().split('T')[0];
        suratMbkmForm.tanggal_mulai = app.tanggal_mulai_aktual_raw || '';
        suratMbkmForm.tanggal_selesai = app.tanggal_selesai_aktual_raw || '';
        suratMbkmForm.update_group = peers.length > 1;
    }

    isModalOpen.value = true;
}

function closeModal() {
    isModalOpen.value = false;
    isEditMode.value = false;
    editingTargetId.value = null;
    editOriginalNomorSurat.value = '';
    editGroupPeerCount.value = 0;
    suratKpForm.reset();
    suratMbkmForm.reset();
}

function submitPenerbitanSurat() {
    if (isEditMode.value && editingTargetId.value) {
        if (modalType.value === 'kp') {
            suratKpForm.put(`/penerbitan-surat/${editingTargetId.value}`, {
                onSuccess: () => {
                    closeModal();
                    selectedKpIds.value = [];
                    toast.success('Nomor surat KP berhasil diperbarui.');
                },
                onError: (errors) => {
                    const firstErr = Object.values(errors)[0];
                    toast.error(firstErr || 'Gagal memperbarui nomor surat KP.');
                },
            });
        } else {
            suratMbkmForm.put(`/penerbitan-surat-mbkm/${editingTargetId.value}`, {
                onSuccess: () => {
                    closeModal();
                    selectedMbkmIds.value = [];
                    toast.success('Nomor surat MBKM berhasil diperbarui.');
                },
                onError: (errors) => {
                    const firstErr = Object.values(errors)[0];
                    toast.error(firstErr || 'Gagal memperbarui nomor surat MBKM.');
                },
            });
        }
        return;
    }

    if (modalType.value === 'kp') {
        suratKpForm.form_kp_ids = [...selectedKpIds.value];
        suratKpForm.post('/penerbitan-surat', {
            onSuccess: () => {
                closeModal();
                selectedKpIds.value = [];
                toast.success('Nomor surat KP berhasil diterbitkan.');
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0];
                toast.error(firstErr || 'Gagal menerbitkan nomor surat KP.');
            },
        });
    } else {
        suratMbkmForm.form_mbkm_ids = [...selectedMbkmIds.value];
        suratMbkmForm.post('/penerbitan-surat-mbkm', {
            onSuccess: () => {
                closeModal();
                selectedMbkmIds.value = [];
                toast.success('Nomor surat dan periode magang MBKM berhasil diterbitkan.');
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0];
                toast.error(firstErr || 'Gagal menerbitkan nomor surat MBKM.');
            },
        });
    }
}

function openCetakWindowKp(app: KpApplication) {
    window.open(`/penerbitan-surat/${app.id}/cetak`, '_blank');
}

function openCetakWindowMbkm(app: MbkmApplication) {
    window.open(`/penerbitan-surat-mbkm/${app.id}/cetak`, '_blank');
}

function notifyMahasiswaKp(app: KpApplication) {
    router.post(`/penerbitan-surat/${app.id}/notify`, {}, {
        onSuccess: () => {
            toast.success('Notifikasi terkirim ke mahasiswa KP untuk cetak mandiri dan verifikasi.');
        },
        onError: () => {
            toast.error('Gagal mengirimkan notifikasi ke mahasiswa KP.');
        },
    });
}

function notifyMahasiswaMbkm(app: MbkmApplication) {
    router.post(`/penerbitan-surat-mbkm/${app.id}/notify`, {}, {
        onSuccess: () => {
            toast.success('Notifikasi terkirim ke mahasiswa MBKM untuk cetak mandiri dan verifikasi.');
        },
        onError: () => {
            toast.error('Gagal mengirimkan notifikasi ke mahasiswa MBKM.');
        },
    });
}

if (typeof window !== 'undefined') {
    (window as any).toggleSelectionKp = toggleSelectionKp;
    (window as any).toggleSelectionMbkm = toggleSelectionMbkm;
    (window as any).openSuratModalKpById = (id: number) => {
        const app = kpApplicationsList.value.find((a) => a.id === id);
        if (app) openSuratModal('kp', app);
    };
    (window as any).openEditSuratModalKpById = (id: number) => {
        const app = kpApplicationsList.value.find((a) => a.id === id);
        if (app) openEditSuratModal('kp', app);
    };
    (window as any).openSuratModalMbkmById = (id: number) => {
        const app = mbkmApplicationsList.value.find((a) => a.id === id);
        if (app) openSuratModal('mbkm', app);
    };
    (window as any).openEditSuratModalMbkmById = (id: number) => {
        const app = mbkmApplicationsList.value.find((a) => a.id === id);
        if (app) openEditSuratModal('mbkm', app);
    };
    (window as any).openCetakWindowKpById = (id: number) => {
        const app = kpApplicationsList.value.find((a) => a.id === id);
        if (app) openCetakWindowKp(app);
    };
    (window as any).openCetakWindowMbkmById = (id: number) => {
        const app = mbkmApplicationsList.value.find((a) => a.id === id);
        if (app) openCetakWindowMbkm(app);
    };
    (window as any).notifyMahasiswaKpById = (id: number) => {
        const app = kpApplicationsList.value.find((a) => a.id === id);
        if (app) notifyMahasiswaKp(app);
    };
    (window as any).notifyMahasiswaMbkmById = (id: number) => {
        const app = mbkmApplicationsList.value.find((a) => a.id === id);
        if (app) notifyMahasiswaMbkm(app);
    };
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Operasional', href: '#' },
            { title: 'Penerbitan Surat', href: '/penerbitan-surat' },
        ],
    },
});

// KP Datatable columns
const kpColumns = [
    {
        data: 'id',
        title: 'Pilih',
        orderable: false,
        className: 'text-center width-40',
        render: (data: number, type: any, row: KpApplication) => {
            if ((row.status || '').toUpperCase() !== 'MENUNGGU_SEKERTARIAT') return '-';
            const isChecked = selectedKpIds.value.includes(row.id) ? 'checked' : '';
            return `<input type="checkbox" onclick="window.toggleSelectionKp(${row.id})" ${isChecked} class="w-4 h-4 rounded border-border text-primary focus:ring-primary cursor-pointer accent-primary" />`;
        },
    },
    {
        data: 'mahasiswa_name',
        title: 'Mahasiswa',
        render: (data: string, type: any, row: KpApplication) => `
            <div class="flex flex-col">
                <span class="font-semibold text-foreground tracking-tight">${row.mahasiswa_name}</span>
                <span class="text-xs text-muted-foreground font-mono">NIM: ${row.npp_nim}</span>
            </div>
        `,
    },
    {
        data: 'nama_perusahaan',
        title: 'Instansi / Perusahaan Mitra',
        render: (data: string, type: any, row: KpApplication) => `
            <div class="flex flex-col max-w-xs">
                <span class="font-semibold text-foreground tracking-tight">${row.nama_perusahaan}</span>
                <span class="text-xs text-muted-foreground truncate" title="${row.alamat_perusahaan}">${row.alamat_perusahaan}</span>
            </div>
        `,
    },
    {
        data: 'rencana_topik',
        title: 'Rencana Pelaksanaan',
        render: (data: string, type: any, row: KpApplication) => `
            <div class="flex flex-col max-w-xs">
                <span class="font-medium text-foreground text-xs truncate" title="${row.rencana_topik}">${row.rencana_topik}</span>
                <span class="text-[11px] text-muted-foreground">${row.rencana_tgl_mulai} s/d ${row.rencana_tgl_selesai}</span>
            </div>
        `,
    },
    {
        data: 'pembimbing_name',
        title: 'Pembimbing & Wali',
        render: (data: string, type: any, row: KpApplication) => `
            <div class="flex flex-col text-xs">
                <span class="text-foreground"><span class="text-muted-foreground text-[11px]">Pembimbing:</span> <b>${row.pembimbing_name}</b></span>
                <span class="text-muted-foreground text-[11px]">Wali: ${row.dosen_wali_name}</span>
            </div>
        `,
    },
    {
        data: 'nomor_surat',
        title: 'Nomor Surat',
        render: (data: string | null, type: any, row: KpApplication) => `
            <div class="flex flex-col">
                <span class="font-mono text-xs font-semibold ${data ? 'text-primary' : 'text-muted-foreground/60'}">${data || '-'}</span>
                ${row.tanggal_penerbitan_surat ? `<span class="text-[10px] text-muted-foreground">Terbit: ${row.tanggal_penerbitan_surat}</span>` : ''}
            </div>
        `,
    },
    {
        data: 'status',
        title: 'Status',
        render: (data: string, type: any, row: KpApplication) => {
            const st = (row.status || '').toUpperCase();
            if (st === 'MENUNGGU_SEKERTARIAT') {
                return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">Menunggu No. Surat</span>`;
            } else if (st === 'ONPROCESS') {
                return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">On Process</span>`;
            }
            return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">${row.status_label || 'Surat Diterbitkan'}</span>`;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-right',
        render: (data: any, type: any, row: KpApplication) => {
            const st = (row.status || '').toUpperCase();
            if (st === 'MENUNGGU_SEKERTARIAT') {
                return `
                    <button onclick="window.openSuratModalKpById(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer shadow-xs">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        <span>Input Surat</span>
                    </button>
                `;
            }
            const isNotified = !!row.notified_at || st === 'SURAT_DITERBITKAN';
            return `
                <div class="flex items-center justify-end gap-1.5">
                    <button onclick="window.openEditSuratModalKpById(${row.id})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors cursor-pointer" title="Edit Nomor Surat">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        <span>Edit</span>
                    </button>
                    <button onclick="window.openCetakWindowKpById(${row.id})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors cursor-pointer" title="Cetak Surat">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                        <span>Cetak</span>
                    </button>
                    <button onclick="window.notifyMahasiswaKpById(${row.id})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md ${isNotified ? 'bg-muted text-muted-foreground border border-border' : 'bg-primary text-primary-foreground'} transition-colors cursor-pointer" title="Kirim Notifikasi Mahasiswa">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                        <span>${isNotified ? 'Notify Ulang' : 'Notify'}</span>
                    </button>
                </div>
            `;
        },
    },
];

// MBKM Datatable columns
const mbkmColumns = [
    {
        data: 'id',
        title: 'Pilih',
        orderable: false,
        className: 'text-center width-40',
        render: (data: number, type: any, row: MbkmApplication) => {
            if ((row.status || '').toUpperCase() !== 'MENUNGGU_SEKERTARIAT') return '-';
            const isChecked = selectedMbkmIds.value.includes(row.id) ? 'checked' : '';
            return `<input type="checkbox" onclick="window.toggleSelectionMbkm(${row.id})" ${isChecked} class="w-4 h-4 rounded border-border text-primary focus:ring-primary cursor-pointer accent-primary" />`;
        },
    },
    {
        data: 'mahasiswa_name',
        title: 'Mahasiswa & Prodi',
        render: (data: string, type: any, row: MbkmApplication) => `
            <div class="flex flex-col">
                <span class="font-semibold text-foreground tracking-tight">${row.mahasiswa_name}</span>
                <span class="text-xs text-muted-foreground font-mono">NIM: ${row.npp_nim} • ${row.prodi}</span>
            </div>
        `,
    },
    {
        data: 'nama_perusahaan',
        title: 'Instansi MBKM',
        render: (data: string, type: any, row: MbkmApplication) => `
            <div class="flex flex-col max-w-xs">
                <span class="font-semibold text-foreground tracking-tight">${row.nama_perusahaan}</span>
                <span class="text-xs text-muted-foreground truncate" title="${row.alamat_perusahaan}">${row.alamat_perusahaan}</span>
            </div>
        `,
    },
    {
        data: 'pembimbing_name',
        title: 'Pembimbing & Wali',
        render: (data: string, type: any, row: MbkmApplication) => `
            <div class="flex flex-col text-xs">
                <span class="text-foreground"><span class="text-muted-foreground text-[11px]">Pembimbing:</span> <b>${row.pembimbing_name}</b></span>
                <span class="text-muted-foreground text-[11px]">Wali: ${row.dosen_wali_name}</span>
            </div>
        `,
    },
    {
        data: 'link_berkas_gdrive',
        title: 'Berkas Proposal',
        render: (data: string | null) => {
            if (!data) return '<span class="text-muted-foreground/50 text-xs italic">-</span>';
            return `
                <a href="${data}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium text-primary hover:underline bg-primary/10 border border-primary/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                    <span>Google Drive</span>
                </a>
            `;
        },
    },
    {
        data: 'nomor_surat',
        title: 'Nomor Surat',
        render: (data: string | null, type: any, row: MbkmApplication) => `
            <div class="flex flex-col">
                <span class="font-mono text-xs font-semibold ${data ? 'text-primary' : 'text-muted-foreground/60'}">${data || '-'}</span>
                ${row.tanggal_penerbitan_surat ? `<span class="text-[10px] text-muted-foreground">Terbit: ${row.tanggal_penerbitan_surat}</span>` : ''}
            </div>
        `,
    },
    {
        data: 'status',
        title: 'Status',
        render: (data: string, type: any, row: MbkmApplication) => {
            const st = (row.status || '').toUpperCase();
            if (st === 'MENUNGGU_SEKERTARIAT') {
                return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">Menunggu No. Surat</span>`;
            } else if (st === 'ONPROCESS') {
                return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">On Process</span>`;
            } else if (st === 'AKTIF') {
                return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">Aktif Magang</span>`;
            }
            return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">${row.status_label || 'Surat Diterbitkan'}</span>`;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-right',
        render: (data: any, type: any, row: MbkmApplication) => {
            const st = (row.status || '').toUpperCase();
            if (st === 'MENUNGGU_SEKERTARIAT') {
                return `
                    <button onclick="window.openSuratModalMbkmById(${row.id})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer shadow-xs">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        <span>Input Surat</span>
                    </button>
                `;
            }
            const isNotified = !!row.notified_at || st === 'SURAT_DITERBITKAN' || st === 'AKTIF';
            return `
                <div class="flex items-center justify-end gap-1.5">
                    <button onclick="window.openEditSuratModalMbkmById(${row.id})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors cursor-pointer" title="Edit Nomor Surat">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        <span>Edit</span>
                    </button>
                    <button onclick="window.openCetakWindowMbkmById(${row.id})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md bg-secondary text-secondary-foreground hover:bg-secondary/80 border border-border/70 transition-colors cursor-pointer" title="Cetak Surat">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                        <span>Cetak</span>
                    </button>
                    <button onclick="window.notifyMahasiswaMbkmById(${row.id})" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded-md ${isNotified ? 'bg-muted text-muted-foreground border border-border' : 'bg-primary text-primary-foreground'} transition-colors cursor-pointer" title="Kirim Notifikasi Mahasiswa">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                        <span>${isNotified ? 'Notify Ulang' : 'Notify'}</span>
                    </button>
                </div>
            `;
        },
    },
];

const datatableOptions = {
    pageLength: 10,
    responsive: true,
    order: [[1, 'asc']],
    language: {
        search: '',
        searchPlaceholder: 'Cari mahasiswa, instansi, atau nomor surat...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ pengajuan',
        infoEmpty: 'Menampilkan 0 data',
        infoFiltered: '(disaring dari _MAX_ total)',
        zeroRecords: 'Tidak ada data pengajuan surat yang sesuai',
        paginate: {
            first: '«',
            previous: '‹',
            next: '›',
            last: '»',
        },
    },
};
</script>

<template>
    <Head title="Penerbitan Surat Pengantar - Sekretariat" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6 mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b pb-5">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-primary/10 text-primary">
                        <FileSignature class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Penerbitan Surat Pengantar
                        </h1>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Kelola penerbitan nomor surat pengantar resmi ke instansi untuk Kerja Praktik (KP) dan Magang MBKM.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tab Switcher Header Buttons -->
            <div class="flex items-center gap-1.5 p-1 bg-muted/60 rounded-xl border border-border/70">
                <button
                    type="button"
                    @click="activeTab = 'kp'"
                    :class="[
                        'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer',
                        activeTab === 'kp'
                            ? 'bg-background text-foreground shadow-xs font-semibold'
                            : 'text-muted-foreground hover:text-foreground'
                    ]"
                >
                    <Briefcase class="w-3.5 h-3.5" />
                    <span>Kerja Praktik (KP)</span>
                    <span v-if="kpStatsData.pending > 0" class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-amber-500 text-white">
                        {{ kpStatsData.pending }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'mbkm'"
                    :class="[
                        'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer',
                        activeTab === 'mbkm'
                            ? 'bg-background text-foreground shadow-xs font-semibold'
                            : 'text-muted-foreground hover:text-foreground'
                    ]"
                >
                    <GraduationCap class="w-3.5 h-3.5" />
                    <span>Magang MBKM</span>
                    <span v-if="mbkmStatsData.pending > 0" class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-primary text-primary-foreground">
                        {{ mbkmStatsData.pending }}
                    </span>
                </button>
            </div>
        </div>

        <!-- ════════════════════════════════════════════════════ -->
        <!-- TAB 1: KERJA PRAKTIK (KP)                            -->
        <!-- ════════════════════════════════════════════════════ -->
        <div v-show="activeTab === 'kp'" class="space-y-4">
            <!-- KP Metric KPI Strip -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                    <div class="p-3 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400">
                        <Clock class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-xs text-muted-foreground font-medium block">Menunggu No. Surat</span>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-2xl font-bold text-foreground font-mono">{{ kpStatsData.pending }}</span>
                            <span class="text-xs text-muted-foreground">pengajuan siap terbit</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                    <div class="p-3 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                        <Printer class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-xs text-muted-foreground font-medium block">On Process (Menunggu Notify)</span>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-2xl font-bold text-foreground font-mono">{{ kpStatsData.on_process || 0 }}</span>
                            <span class="text-xs text-muted-foreground">surat dalam proses cetak</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                    <div class="p-3 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <CheckCircle2 class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-xs text-muted-foreground font-medium block">Surat KP Diterbitkan</span>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-2xl font-bold text-foreground font-mono">{{ kpStatsData.issued }}</span>
                            <span class="text-xs text-muted-foreground">surat selesai</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KP Filter & Bulk Actions Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-3 bg-card p-3 rounded-xl border shadow-xs">
                <div class="flex items-center gap-2">
                    <Label class="text-xs font-semibold whitespace-nowrap text-muted-foreground">Filter Status:</Label>
                    <select v-model="selectedKpStatusFilter" class="h-8 rounded-md border border-input bg-background px-2.5 text-xs focus:ring-2 focus:ring-primary focus:outline-none cursor-pointer">
                        <option value="MENUNGGU_SEKERTARIAT">Menunggu No. Surat (Default)</option>
                        <option value="ONPROCESS">On Process (Menunggu Notify)</option>
                        <option value="SURAT_DITERBITKAN">Sudah Diterbitkan (Di-notify)</option>
                        <option value="all">Semua Status KP</option>
                    </select>
                </div>

                <div v-if="selectedKpIds.length > 0" class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-primary">
                        {{ selectedKpIds.length }} mahasiswa terpilih
                    </span>
                    <Button size="sm" @click="openSuratModal('kp')" class="h-8 text-xs font-semibold gap-1.5 cursor-pointer shadow-xs">
                        <FileSignature class="w-3.5 h-3.5" />
                        <span>Terbitkan Surat Kolektif</span>
                    </Button>
                </div>
            </div>

            <!-- KP Datatable -->
            <div class="rounded-xl border bg-card p-4 md:p-6 text-card-foreground shadow-xs">
                <div class="datatable-wrapper overflow-x-auto">
                    <DataTable :data="filteredKpApplications" :columns="kpColumns" :options="datatableOptions" class="w-full align-middle text-sm" />
                </div>
            </div>
        </div>

        <!-- ════════════════════════════════════════════════════ -->
        <!-- TAB 2: MAGANG MBKM                                   -->
        <!-- ════════════════════════════════════════════════════ -->
        <div v-show="activeTab === 'mbkm'" class="space-y-4">
            <!-- MBKM Metric KPI Strip -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                    <div class="p-3 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400">
                        <Clock class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-xs text-muted-foreground font-medium block">Menunggu No. Surat MBKM</span>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-2xl font-bold text-foreground font-mono">{{ mbkmStatsData.pending }}</span>
                            <span class="text-xs text-muted-foreground">pengajuan siap terbit</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                    <div class="p-3 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                        <Printer class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-xs text-muted-foreground font-medium block">On Process (Menunggu Notify)</span>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-2xl font-bold text-foreground font-mono">{{ mbkmStatsData.on_process || 0 }}</span>
                            <span class="text-xs text-muted-foreground">surat dalam proses cetak</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4 p-4 rounded-xl border bg-card text-card-foreground shadow-xs">
                    <div class="p-3 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <CheckCircle2 class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-xs text-muted-foreground font-medium block">Surat MBKM Diterbitkan</span>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-2xl font-bold text-foreground font-mono">{{ mbkmStatsData.issued }}</span>
                            <span class="text-xs text-muted-foreground">surat selesai</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MBKM Filter & Bulk Actions Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-3 bg-card p-3 rounded-xl border shadow-xs">
                <div class="flex items-center gap-2">
                    <Label class="text-xs font-semibold whitespace-nowrap text-muted-foreground">Filter Status MBKM:</Label>
                    <select v-model="selectedMbkmStatusFilter" class="h-8 rounded-md border border-input bg-background px-2.5 text-xs focus:ring-2 focus:ring-primary focus:outline-none cursor-pointer">
                        <option value="MENUNGGU_SEKERTARIAT">Menunggu No. Surat (Default)</option>
                        <option value="ONPROCESS">On Process (Menunggu Notify)</option>
                        <option value="SURAT_DITERBITKAN">Sudah Diterbitkan (Di-notify)</option>
                        <option value="all">Semua Status MBKM</option>
                    </select>
                </div>

                <div v-if="selectedMbkmIds.length > 0" class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-primary">
                        {{ selectedMbkmIds.length }} mahasiswa terpilih
                    </span>
                    <Button size="sm" @click="openSuratModal('mbkm')" class="h-8 text-xs font-semibold gap-1.5 cursor-pointer shadow-xs">
                        <FileSignature class="w-3.5 h-3.5" />
                        <span>Terbitkan Surat Kolektif</span>
                    </Button>
                </div>
            </div>

            <!-- MBKM Datatable -->
            <div class="rounded-xl border bg-card p-4 md:p-6 text-card-foreground shadow-xs">
                <div class="datatable-wrapper overflow-x-auto">
                    <DataTable :data="filteredMbkmApplications" :columns="mbkmColumns" :options="datatableOptions" class="w-full align-middle text-sm" />
                </div>
            </div>
        </div>

        <!-- ════════════════════════════════════════════════════ -->
        <!-- MODAL PENERBITAN NOMOR SURAT (SHARED)                -->
        <!-- ════════════════════════════════════════════════════ -->
        <Dialog :open="isModalOpen" @update:open="isModalOpen = $event">
            <DialogContent class="sm:max-w-lg p-5 sm:p-6">
                <DialogHeader class="border-b pb-3">
                    <DialogTitle class="flex items-center gap-2 text-lg font-bold">
                        <FileSignature class="w-5 h-5 text-primary" />
                        {{ isEditMode ? 'Edit Nomor Surat' : 'Terbitkan Nomor Surat' }}
                        {{ modalType === 'kp' ? 'Kerja Praktik (KP)' : 'Magang MBKM' }}
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground">
                        <template v-if="isEditMode">
                            Perbarui nomor surat resmi tanpa mengubah status pengajuan mahasiswa.
                        </template>
                        <template v-else>
                            Nomor surat resmi akan dicatat untuk
                            <strong>{{ modalType === 'kp' ? selectedKpApplications.length : selectedMbkmApplications.length }}</strong>
                            mahasiswa pengajuan terpilih.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitPenerbitanSurat" class="space-y-4 py-3">
                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold text-foreground">Daftar Mahasiswa Terpilih:</Label>
                        <div class="max-h-32 overflow-y-auto p-2.5 rounded-lg bg-muted/40 border border-border/70 space-y-1 text-xs">
                            <template v-if="modalType === 'kp'">
                                <div v-for="mhs in selectedKpApplications" :key="mhs.id" class="flex items-center justify-between">
                                    <span class="font-medium text-foreground">• {{ mhs.mahasiswa_name }} ({{ mhs.npp_nim }})</span>
                                    <span class="text-[11px] text-muted-foreground">{{ mhs.nama_perusahaan }}</span>
                                </div>
                            </template>
                            <template v-else>
                                <div v-for="mhs in selectedMbkmApplications" :key="mhs.id" class="flex items-center justify-between">
                                    <span class="font-medium text-foreground">• {{ mhs.mahasiswa_name }} ({{ mhs.npp_nim }})</span>
                                    <span class="text-[11px] text-muted-foreground">{{ mhs.nama_perusahaan }}</span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <Label for="nomor_surat" class="text-xs font-semibold text-foreground">
                            Nomor Surat Resmi <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="nomor_surat"
                            v-if="modalType === 'kp'"
                            v-model="suratKpForm.nomor_surat"
                            placeholder="Contoh: 123/UN38.1/KP/2026"
                            class="h-9 text-xs font-mono"
                        />
                        <Input
                            id="nomor_surat"
                            v-else
                            v-model="suratMbkmForm.nomor_surat"
                            placeholder="Contoh: 124/UN38.1/MBKM/2026"
                            class="h-9 text-xs font-mono"
                        />
                        <span v-if="modalType === 'kp' && suratKpForm.errors.nomor_surat" class="text-[11px] text-destructive">
                            {{ suratKpForm.errors.nomor_surat }}
                        </span>
                        <span v-if="modalType === 'mbkm' && suratMbkmForm.errors.nomor_surat" class="text-[11px] text-destructive">
                            {{ suratMbkmForm.errors.nomor_surat }}
                        </span>
                    </div>

                    <div class="space-y-1">
                        <Label for="tanggal_penerbitan_surat" class="text-xs font-semibold text-foreground">
                            Tanggal Penerbitan Surat <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="tanggal_penerbitan_surat"
                            type="date"
                            v-if="modalType === 'kp'"
                            v-model="suratKpForm.tanggal_penerbitan_surat"
                            class="h-9 text-xs"
                        />
                        <Input
                            id="tanggal_penerbitan_surat"
                            type="date"
                            v-else
                            v-model="suratMbkmForm.tanggal_penerbitan_surat"
                            class="h-9 text-xs"
                        />
                    </div>

                    <!-- Khusus MBKM: Input Tanggal Mulai & Tanggal Selesai Magang -->
                    <div v-if="modalType === 'mbkm'" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 bg-muted/40 rounded-lg border border-border/70">
                        <div class="space-y-1">
                            <Label for="tanggal_mulai" class="text-xs font-semibold text-foreground">
                                Tanggal Mulai Magang <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="tanggal_mulai"
                                type="date"
                                v-model="suratMbkmForm.tanggal_mulai"
                                required
                                class="h-9 text-xs"
                            />
                            <span v-if="suratMbkmForm.errors.tanggal_mulai" class="text-[11px] text-destructive block">
                                {{ suratMbkmForm.errors.tanggal_mulai }}
                            </span>
                        </div>

                        <div class="space-y-1">
                            <Label for="tanggal_selesai" class="text-xs font-semibold text-foreground">
                                Tanggal Selesai Magang <span class="text-destructive">*</span>
                            </Label>
                            <Input
                                id="tanggal_selesai"
                                type="date"
                                v-model="suratMbkmForm.tanggal_selesai"
                                required
                                class="h-9 text-xs"
                            />
                            <span v-if="suratMbkmForm.errors.tanggal_selesai" class="text-[11px] text-destructive block">
                                {{ suratMbkmForm.errors.tanggal_selesai }}
                            </span>
                        </div>
                        <p class="text-[11px] text-muted-foreground col-span-full">
                            * Periode tanggal magang ini akan disematkan ke dalam surat pengantar resmi.
                        </p>
                    </div>

                    <div v-if="isEditMode && editGroupPeerCount > 1" class="rounded-lg border border-border/70 bg-muted/40 p-3 text-xs">
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input
                                v-if="modalType === 'kp'"
                                type="checkbox"
                                v-model="suratKpForm.update_group"
                                class="mt-0.5 h-4 w-4 rounded border-border text-primary accent-primary cursor-pointer"
                            />
                            <input
                                v-else
                                type="checkbox"
                                v-model="suratMbkmForm.update_group"
                                class="mt-0.5 h-4 w-4 rounded border-border text-primary accent-primary cursor-pointer"
                            />
                            <span>
                                Perbarui juga seluruh <strong>{{ editGroupPeerCount }}</strong> mahasiswa lain yang menggunakan nomor surat
                                <span class="font-mono font-semibold">{{ editOriginalNomorSurat }}</span>
                            </span>
                        </label>
                    </div>

                    <DialogFooter class="border-t pt-3 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="closeModal" class="h-8 text-xs cursor-pointer">
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="modalType === 'kp' ? suratKpForm.processing : suratMbkmForm.processing"
                            class="h-8 text-xs font-semibold cursor-pointer"
                        >
                            {{
                                (modalType === 'kp' ? suratKpForm.processing : suratMbkmForm.processing)
                                    ? 'Menyimpan...'
                                    : (isEditMode ? 'Simpan Perubahan' : 'Terbitkan Nomor Surat')
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
