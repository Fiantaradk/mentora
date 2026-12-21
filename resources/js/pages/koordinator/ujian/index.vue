<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import * as XLSX from 'xlsx';
import {
    Calendar,
    Clock,
    MapPin,
    Plus,
    Trash2,
    Search,
    GraduationCap,
    CheckCircle2,
    XCircle,
    FileSpreadsheet,
    X,
    Lock,
    Unlock,
    Users,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { toast } from 'vue-sonner';
import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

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

interface AnggotaDetail {
    id: number;
    name: string;
    nim: string;
    stage: string;
    berkas_status: string;
    status_label: string;
    status_color: string;
}

interface EligibleKelompok {
    id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    matakuliah_kode: string;
    judul_proyek: string;
    has_uji_kelayakan: boolean;
    uji_kelayakan_status?: string | null;
    proses_kondisi?: string;
    proses_kondisi_code?: string;
    proses_kondisi_color?: string;
    anggota_str: string;
    anggota_details?: AnggotaDetail[];
    label: string;
    is_reschedule_needed?: boolean;
    reschedule_status?: string;
}

interface DosenItem {
    id: number;
    name: string;
    npp_nim: string;
}

interface TimPengujiItem {
    dosen_id: number;
    name: string;
    peran: string;
}

interface MatakuliahItem {
    id: number;
    kode: string;
    nama: string;
}

interface MbkmPlotItem {
    mbkm_matakuliah_konversi_id: number;
    dosen_id: number;
    nama_mk?: string;
    kode_mk?: string;
    sks?: number;
    dosen_name?: string;
}

interface MbkmMatakuliahItem {
    id: number;
    kode_mk: string;
    nama_mk: string;
    sks: number;
    semester?: number | null;
    cpmks?: { id: number; kode_cpmk: string; deskripsi: string }[];
}

interface ScheduleItem {
    id: number;
    kelompok_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    judul_proyek: string;
    anggota_str: string;
    ketua_penguji_id: number;
    ketua_penguji_name: string;
    penguji_anggota_ids: number[];
    penguji_pembimbing_id?: number | null;
    peserta_mahasiswa_ids?: number[];
    konversi_matakuliah_ids?: number[];
    mbkm_plots?: MbkmPlotItem[];
    tim_penguji: TimPengujiItem[];
    tanggal_ujian: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    status_final: string;
    catatan_final?: string | null;
    decided_at?: string | null;
    koordinator_name: string;
    is_locked: boolean;
    unlocked_by_koordinator: boolean;
    is_effective_locked: boolean;
}

const props = defineProps<{
    eligible_kelompoks: EligibleKelompok[];
    dosen_list: DosenItem[];
    matakuliah_all_list?: MatakuliahItem[];
    mbkm_matakuliah_all_list?: MbkmMatakuliahItem[];
    schedules: ScheduleItem[];
}>();

const scheduleMap = computed(() => {
    const map = new Map<number, ScheduleItem>();
    props.schedules.forEach((s) => {
        map.set(s.kelompok_id, s);
    });
    return map;
});

const totalKelompok = computed(() => props.eligible_kelompoks.length);
const totalTerjadwal = computed(() => props.schedules.length);
const totalBelumTerjadwal = computed(() => props.eligible_kelompoks.filter((k) => !scheduleMap.value.has(k.id)).length);
const totalLulus = computed(() => props.schedules.filter((s) => s.status_final === 'layak').length);

const matakuliahOptions = computed(() => {
    const set = new Set<string>();
    props.eligible_kelompoks.forEach((k) => {
        if (k.matakuliah_nama && k.matakuliah_nama !== '-') {
            set.add(k.matakuliah_nama);
        }
    });
    return Array.from(set);
});

const searchQuery = ref('');
const selectedMatakuliahFilter = ref('all');
const selectedStatusFilter = ref('all');

// Excel Filter State (100% Client-Side)
const excelFilterNims = ref<Set<string>>(new Set());
const excelFilterFileName = ref<string>('');
const excelFileInput = ref<HTMLInputElement | null>(null);

function triggerExcelFilterInput() {
    excelFileInput.value?.click();
}

function handleExcelFilterUpload(event: Event) {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    excelFilterFileName.value = file.name;

    const reader = new FileReader();
    reader.onload = (e) => {
        try {
            const data = new Uint8Array(e.target?.result as ArrayBuffer);
            const workbook = XLSX.read(data, { type: 'array' });
            const firstSheetName = workbook.SheetNames[0];
            const worksheet = workbook.Sheets[firstSheetName];
            const jsonData: any[] = XLSX.utils.sheet_to_json(worksheet, { header: 1 });

            if (jsonData.length <= 1) {
                toast.error('File Excel kosong atau tidak memiliki data.');
                clearExcelFilter();
                return;
            }

            const headerRow = (jsonData[0] as any[]).map((col) =>
                String(col || '').toLowerCase().trim()
            );

            let nimIndex = headerRow.findIndex((h) =>
                ['nim', 'npp_nim', 'npp', 'nim_mahasiswa', 'no_induk'].includes(h)
            );

            if (nimIndex === -1) {
                nimIndex = headerRow.findIndex((h) => h.includes('nim'));
            }

            if (nimIndex === -1) {
                nimIndex = 0;
            }

            const extractedNims = new Set<string>();

            for (let i = 1; i < jsonData.length; i++) {
                const row = jsonData[i] as any[];
                if (!row || row.length === 0) continue;

                const val = String(row[nimIndex] ?? '').trim();
                const cleanVal = val.toLowerCase().replace(/[\s\-_.]/g, '');
                if (cleanVal.length >= 4) {
                    extractedNims.add(cleanVal);
                    extractedNims.add(val.toLowerCase());
                }
            }

            if (extractedNims.size === 0) {
                toast.error('Tidak ditemukan data NIM pada file Excel.');
                clearExcelFilter();
                return;
            }

            excelFilterNims.value = extractedNims;
            toast.success(`Filter Excel aktif: ${extractedNims.size} NIM terbaca dari ${file.name}`);
        } catch (err) {
            console.error('Error parsing Excel:', err);
            toast.error('Gagal membaca file Excel. Pastikan format file .xlsx, .xls, atau .csv valid.');
            clearExcelFilter();
        } finally {
            if (target) target.value = '';
        }
    };

    reader.onerror = () => {
        toast.error('Terjadi kesalahan saat membaca file.');
        clearExcelFilter();
    };

    reader.readAsArrayBuffer(file);
}

function clearExcelFilter() {
    excelFilterNims.value = new Set();
    excelFilterFileName.value = '';
    if (excelFileInput.value) {
        excelFileInput.value.value = '';
    }
}

const filteredKelompoks = computed(() => {
    return props.eligible_kelompoks.filter((k) => {
        const schedule = scheduleMap.value.get(k.id);
        const search = searchQuery.value.toLowerCase().trim();

        const matchesSearch =
            !search ||
            k.nama_kelompok.toLowerCase().includes(search) ||
            k.matakuliah_nama.toLowerCase().includes(search) ||
            k.matakuliah_kode.toLowerCase().includes(search) ||
            k.judul_proyek.toLowerCase().includes(search) ||
            k.anggota_str.toLowerCase().includes(search);

        if (!matchesSearch) return false;

        if (excelFilterNims.value.size > 0) {
            const matchesExcel =
                k.anggota_details?.some((a) => {
                    const nimRaw = (a.nim || '').toLowerCase().trim();
                    const nimClean = nimRaw.replace(/[\s\-_.]/g, '');
                    return excelFilterNims.value.has(nimRaw) || excelFilterNims.value.has(nimClean);
                }) ||
                Array.from(excelFilterNims.value).some((nim) =>
                    k.anggota_str.toLowerCase().includes(nim)
                );

            if (!matchesExcel) return false;
        }

        if (
            selectedMatakuliahFilter.value !== 'all' &&
            k.matakuliah_nama !== selectedMatakuliahFilter.value
        ) {
            return false;
        }

        if (selectedStatusFilter.value !== 'all') {
            if (selectedStatusFilter.value === 'unscheduled') {
                if (schedule) return false;
            } else if (selectedStatusFilter.value === 'scheduled') {
                if (!schedule || schedule.status_final !== 'scheduled') return false;
            } else if (selectedStatusFilter.value === 'layak') {
                if (!schedule || schedule.status_final !== 'layak') return false;
            } else if (selectedStatusFilter.value === 'tidak_layak') {
                if (!schedule || schedule.status_final !== 'tidak_layak') return false;
            }
        }

        return true;
    });
});

if (typeof window !== 'undefined') {
    (window as any).openScheduleModalByKelompokIdUjian = (kelompokId: number) => {
        const k = props.eligible_kelompoks.find((item) => item.id === kelompokId);
        if (k) openScheduleModal(k);
    };
    (window as any).toggleLockScheduleIdUjian = (scheduleId: number) => {
        toggleLockSchedule(scheduleId);
    };
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Koordinator',
                href: '#',
            },
            {
                title: 'Penjadwalan Sidang Ujian',
                href: '/koordinator/ujian',
            },
        ],
    },
});

const dtColumns = [
    {
        data: null,
        title: 'No',
        width: '45px',
        orderable: false,
        className: 'text-center text-muted-foreground font-mono text-xs',
        render: (data: any, type: any, row: any, meta: any) => meta.row + 1,
    },
    {
        data: 'nama_kelompok',
        title: 'Kelompok & Mata Kuliah',
        className: 'text-xs',
        render: (data: string, type: any, row: EligibleKelompok) => `
            <div>
                <div class="font-semibold text-foreground tracking-tight">${row.nama_kelompok}</div>
                <div class="text-[11px] text-muted-foreground font-mono mt-0.5">${row.matakuliah_nama} (${row.matakuliah_kode})</div>
            </div>
        `,
    },
    {
        data: 'judul_proyek',
        title: 'Judul Proyek / TA',
        className: 'text-xs',
        render: (data: string) => `<div class="line-clamp-2 text-foreground font-normal max-w-sm">${data || '-'}</div>`,
    },
    {
        data: 'anggota_str',
        title: 'Anggota Mahasiswa',
        className: 'text-xs',
        render: (data: string) => `<div class="text-muted-foreground text-[11px] max-w-xs leading-relaxed">${data || '-'}</div>`,
    },
    {
        data: 'id',
        title: 'Jadwal & Ruang',
        className: 'text-xs',
        render: (data: number, type: any, row: EligibleKelompok) => {
            const sched = scheduleMap.value.get(row.id);
            if (!sched) {
                return `
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-normal text-muted-foreground bg-muted">
                        ${row.proses_kondisi || 'Belum Terjadwal'}
                    </span>
                `;
            }
            return `
                <div class="text-[11px] space-y-0.5">
                    <div class="font-medium text-foreground">${sched.tanggal_ujian}</div>
                    <div class="text-muted-foreground">${sched.jam_mulai} - ${sched.jam_selesai} WIB • ${sched.ruang}</div>
                </div>
            `;
        },
    },
    {
        data: 'id',
        title: 'Status Final',
        className: 'text-xs',
        render: (data: number, type: any, row: EligibleKelompok) => {
            const sched = scheduleMap.value.get(row.id);
            if (!sched) return `<span class="text-muted-foreground text-[11px]">-</span>`;
            if (sched.status_final === 'layak') {
                return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">Lulus / Layak</span>`;
            } else if (sched.status_final === 'tidak_layak') {
                return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-destructive/10 text-destructive">Tidak Layak</span>`;
            }
            return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-blue-500/10 text-blue-700 dark:text-blue-400">Terjadwal</span>`;
        },
    },
    {
        data: 'id',
        title: 'Akses Nilai',
        className: 'text-center text-xs',
        render: (data: number, type: any, row: EligibleKelompok) => {
            const sched = scheduleMap.value.get(row.id);
            if (!sched) return `<span class="text-muted-foreground text-[11px]">-</span>`;

            const isLocked = sched.is_effective_locked;
            const badgeHtml = isLocked
                ? `<span class="inline-flex items-center px-2 py-0.5 text-[10px] font-medium rounded bg-rose-500/10 text-rose-700 dark:text-rose-400">Terkunci</span>`
                : `<span class="inline-flex items-center px-2 py-0.5 text-[10px] font-medium rounded bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">Terbuka</span>`;

            const btnText = isLocked ? 'Buka Kunci' : 'Kunci Manual';

            return `
                <div class="flex flex-col items-center gap-1">
                    ${badgeHtml}
                    <button onclick="window.toggleLockScheduleIdUjian(${sched.id})" class="text-[10px] text-muted-foreground hover:text-foreground underline cursor-pointer">
                        ${btnText}
                    </button>
                </div>
            `;
        },
    },
    {
        data: null,
        title: 'Aksi',
        orderable: false,
        className: 'text-center',
        render: (data: any, type: any, row: EligibleKelompok) => `
            <button onclick="window.openScheduleModalByKelompokIdUjian(${row.id})" class="inline-flex items-center justify-center px-2.5 py-1 text-xs font-medium rounded border border-input bg-background hover:bg-muted text-foreground transition-colors cursor-pointer">
                ${scheduleMap.value.has(row.id) ? 'Edit Jadwal' : 'Jadwalkan'}
            </button>
        `,
    },
];

const dtOptions = {
    pageLength: 10,
    responsive: true,
    order: [[1, 'asc']],
    language: {
        search: '',
        searchPlaceholder: 'Cari kelompok, NIM, judul...',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
        paginate: {
            first: '«',
            previous: '‹',
            next: '›',
            last: '»',
        },
        emptyTable: 'Tidak ada kelompok yang ditemukan.',
    },
};

const isModalOpen = ref(false);
const isEditMode = ref(false);
const currentScheduleId = ref<number | null>(null);
const currentKelompok = ref<EligibleKelompok | null>(null);

interface PengujiInput {
    dosen_id: number | string;
    peran: string;
}

interface MbkmPlotInput {
    mbkm_matakuliah_konversi_id: number;
    dosen_id: number | string;
}

const form = useForm({
    kelompok_id: '' as string | number,
    penguji: [
        { dosen_id: '' as string | number, peran: 'ketua' }
    ] as PengujiInput[],
    peserta_mahasiswa_ids: [] as number[],
    konversi_matakuliah_ids: [] as number[],
    mbkm_plots: [] as MbkmPlotInput[],
    tanggal_ujian: '',
    jam_mulai: '',
    jam_selesai: '',
    ruang: '',
});

const isSelectedKelompokMbkm = computed(() => {
    if (!currentKelompok.value) return false;
    const kode = currentKelompok.value.matakuliah_kode?.toLowerCase() || '';
    const nama = currentKelompok.value.matakuliah_nama?.toLowerCase() || '';
    return kode.includes('mbkm') || nama.includes('mbkm');
});

function getAvailableRoleOptions(rowIndex: number) {
    const otherRoles = form.penguji
        .filter((_, i) => i !== rowIndex)
        .map((p) => p.peran?.toLowerCase().trim());

    const options: { value: string; label: string }[] = [];

    if (!otherRoles.includes('ketua')) {
        options.push({ value: 'ketua', label: 'Ketua Penguji' });
    }

    if (!otherRoles.includes('pembimbing')) {
        options.push({ value: 'pembimbing', label: 'Pembimbing' });
    }

    const usedPengujiNums = new Set<number>();
    otherRoles.forEach((r) => {
        if (r && r.startsWith('penguji ')) {
            const num = parseInt(r.replace('penguji ', ''), 10);
            if (!isNaN(num)) {
                usedPengujiNums.add(num);
            }
        }
    });

    const currentRole = form.penguji[rowIndex]?.peran?.toLowerCase().trim() || '';
    if (currentRole.startsWith('penguji ')) {
        const currentNum = parseInt(currentRole.replace('penguji ', ''), 10);
        if (!isNaN(currentNum)) {
            options.push({ value: `penguji ${currentNum}`, label: `Penguji ${currentNum}` });
        }
    }

    let nextNum = 1;
    while (usedPengujiNums.has(nextNum) || currentRole === `penguji ${nextNum}`) {
        nextNum++;
    }

    options.push({ value: `penguji ${nextNum}`, label: `Penguji ${nextNum}` });

    return options;
}

function addPengujiRow() {
    const available = getAvailableRoleOptions(form.penguji.length);
    const defaultRole = available.length > 0 ? available[0].value : 'penguji 1';
    form.penguji.push({ dosen_id: '', peran: defaultRole });
}

function removePengujiRow(index: number) {
    form.penguji.splice(index, 1);
}

function openScheduleModal(kelompok: EligibleKelompok) {
    currentKelompok.value = kelompok;
    const schedule = scheduleMap.value.get(kelompok.id);

    if (schedule) {
        isEditMode.value = true;
        currentScheduleId.value = schedule.id;
        form.kelompok_id = kelompok.id;
        form.penguji = schedule.tim_penguji && schedule.tim_penguji.length > 0
            ? schedule.tim_penguji.map((tp) => ({ dosen_id: tp.dosen_id, peran: tp.peran }))
            : [{ dosen_id: '', peran: 'ketua' }];
        form.peserta_mahasiswa_ids = schedule.peserta_mahasiswa_ids && schedule.peserta_mahasiswa_ids.length > 0
            ? [...schedule.peserta_mahasiswa_ids]
            : (kelompok.anggota_details || []).map((a) => a.id);
        form.konversi_matakuliah_ids = schedule.konversi_matakuliah_ids && schedule.konversi_matakuliah_ids.length > 0
            ? [...schedule.konversi_matakuliah_ids]
            : [];
        form.mbkm_plots = schedule.mbkm_plots && schedule.mbkm_plots.length > 0
            ? schedule.mbkm_plots.map((p) => ({ mbkm_matakuliah_konversi_id: p.mbkm_matakuliah_konversi_id, dosen_id: p.dosen_id }))
            : [];
        form.tanggal_ujian = schedule.tanggal_ujian;
        form.jam_mulai = schedule.jam_mulai;
        form.jam_selesai = schedule.jam_selesai;
        form.ruang = schedule.ruang;
    } else {
        isEditMode.value = false;
        currentScheduleId.value = null;
        form.reset();
        form.kelompok_id = kelompok.id;
        form.penguji = [{ dosen_id: '', peran: 'ketua' }];
        const verifiedIds = (kelompok.anggota_details || [])
            .filter((a) => a.berkas_status === 'verified' || a.stage === 'pemberkasan')
            .map((a) => a.id);
        form.peserta_mahasiswa_ids = verifiedIds.length > 0 ? verifiedIds : (kelompok.anggota_details || []).map((a) => a.id);
        form.konversi_matakuliah_ids = [];
        form.mbkm_plots = [];
    }

    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    form.penguji = form.penguji.filter((p) => p.dosen_id !== '' && p.dosen_id !== null);

    if (isEditMode.value && currentScheduleId.value) {
        form.put(`/koordinator/ujian/${currentScheduleId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Jadwal Ujian berhasil diperbarui.');
            },
            onError: () => {
                toast.error('Gagal memperbarui jadwal ujian.');
            },
        });
    } else {
        form.post('/koordinator/ujian', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Jadwal Ujian berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan jadwal ujian.');
            },
        });
    }
}

function toggleLockSchedule(scheduleId: number) {
    router.post(`/koordinator/ujian/${scheduleId}/toggle-lock`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Status penguncian jadwal berhasil diperbarui.');
        },
        onError: () => {
            toast.error('Gagal memperbarui status penguncian.');
        },
    });
}
</script>

<template>
    <Head title="Penjadwalan Sidang Ujian Akhir" />

    <div class="flex flex-col gap-4 p-4 md:p-6 w-full">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <GraduationCap class="h-5 w-5 text-primary" />
                    <span>Penjadwalan Sidang Ujian</span>
                    <span class="text-xs font-normal text-muted-foreground">({{ totalKelompok }} kelompok)</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Atur dewan penguji, jadwal, ruangan, dan checklist peserta sidang ujian tugas akhir / KP / MBKM.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <input
                    ref="excelFileInput"
                    type="file"
                    accept=".xlsx,.xls,.csv"
                    class="hidden"
                    @change="handleExcelFilterUpload"
                />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="triggerExcelFilterInput"
                    class="gap-1.5 text-xs font-semibold cursor-pointer h-8"
                >
                    <FileSpreadsheet class="w-3.5 h-3.5 text-emerald-600" />
                    Filter via Excel
                </Button>

                <select
                    v-model="selectedMatakuliahFilter"
                    class="rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground h-8"
                >
                    <option value="all">Semua Mata Kuliah</option>
                    <option v-for="mk in matakuliahOptions" :key="mk" :value="mk">
                        {{ mk }}
                    </option>
                </select>
            </div>
        </div>

        <!-- Filter Tabs Strip (Anti-AI-Slop: Interactive & Replaces 4 giant cards) -->
        <div class="flex items-center gap-1 border-b border-border pb-2 text-xs overflow-x-auto">
            <button
                type="button"
                @click="selectedStatusFilter = 'all'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    selectedStatusFilter === 'all'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Semua <span class="ml-1 text-[11px] text-muted-foreground">({{ totalKelompok }})</span>
            </button>
            <button
                type="button"
                @click="selectedStatusFilter = 'unscheduled'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    selectedStatusFilter === 'unscheduled'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Belum Terjadwal <span class="ml-1 text-[11px] text-muted-foreground">({{ totalBelumTerjadwal }})</span>
            </button>
            <button
                type="button"
                @click="selectedStatusFilter = 'scheduled'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    selectedStatusFilter === 'scheduled'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Sudah Terjadwal <span class="ml-1 text-[11px] text-muted-foreground">({{ totalTerjadwal }})</span>
            </button>
            <button
                type="button"
                @click="selectedStatusFilter = 'layak'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    selectedStatusFilter === 'layak'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Lulus / Layak <span class="ml-1 text-[11px] text-muted-foreground">({{ totalLulus }})</span>
            </button>
            <button
                type="button"
                @click="selectedStatusFilter = 'tidak_layak'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    selectedStatusFilter === 'tidak_layak'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Tidak Layak
            </button>

            <!-- Active Excel Filter Chip -->
            <div
                v-if="excelFilterFileName"
                class="ml-auto inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-emerald-500/10 text-emerald-800 dark:text-emerald-300 text-xs shrink-0"
            >
                <FileSpreadsheet class="w-3.5 h-3.5 text-emerald-600" />
                <span>{{ excelFilterFileName }} ({{ filteredKelompoks.length }} cocok)</span>
                <button
                    type="button"
                    @click="clearExcelFilter"
                    class="ml-1 text-destructive hover:underline cursor-pointer"
                >
                    <X class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        <!-- Table Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable
                    :data="filteredKelompoks"
                    :columns="dtColumns"
                    :options="dtOptions"
                    class="w-full align-middle text-xs"
                />
            </div>
        </div>

        <!-- Modal Penjadwalan Ujian -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[700px] max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{ isEditMode ? 'Edit Jadwal Sidang Ujian' : 'Jadwalkan Sidang Ujian' }}</DialogTitle>
                    <DialogDescription>
                        Tentukan Ketua Penguji, Pembimbing, Penguji Tambahan, tanggal, ruang, dan checklist anggota peserta ujian.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-3.5 py-1">
                    <div v-if="currentKelompok" class="p-3 bg-muted/40 border rounded-lg text-xs space-y-1">
                        <div class="font-bold text-foreground">
                            {{ currentKelompok.nama_kelompok }} • {{ currentKelompok.matakuliah_nama }}
                        </div>
                        <div class="text-muted-foreground text-[11px] leading-relaxed">
                            {{ currentKelompok.anggota_str }}
                        </div>
                    </div>

                    <!-- Checklist Peserta Ujian (Mahasiswa) -->
                    <div class="space-y-2 border-t pt-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-semibold text-foreground">
                                Anggota Peserta Ujian <span class="text-destructive">*</span>
                            </label>
                            <span class="text-[11px] text-muted-foreground">
                                Terpilih: {{ form.peserta_mahasiswa_ids.length }} mahasiswa
                            </span>
                        </div>

                        <div
                            v-if="currentKelompok?.anggota_details && currentKelompok.anggota_details.length > 0"
                            class="space-y-1.5 bg-muted/20 p-2 rounded-lg border max-h-40 overflow-y-auto"
                        >
                            <label
                                v-for="a in currentKelompok.anggota_details"
                                :key="a.id"
                                class="flex items-center justify-between p-2 rounded-md hover:bg-muted/40 cursor-pointer border bg-card transition-colors text-xs"
                            >
                                <div class="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        :value="a.id"
                                        v-model="form.peserta_mahasiswa_ids"
                                        class="h-4 w-4 rounded border-input text-primary focus:ring-primary cursor-pointer"
                                    />
                                    <span class="font-medium text-foreground">
                                        {{ a.name }} <span class="text-muted-foreground font-mono text-[11px]">({{ a.nim }})</span>
                                    </span>
                                </div>

                                <span
                                    class="inline-block text-[10px] font-medium px-2 py-0.5 rounded-full border"
                                    :class="{
                                        'bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/20': a.status_color === 'amber',
                                        'bg-rose-500/10 text-rose-700 dark:text-rose-400 border-rose-500/20': a.status_color === 'red',
                                        'bg-blue-500/10 text-blue-700 dark:text-blue-400 border-blue-500/20': a.status_color === 'blue',
                                        'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/20': a.status_color === 'emerald',
                                    }"
                                >
                                    {{ a.status_label }}
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Plotting Konversi MBKM (Khusus MBKM) -->
                    <div v-if="isSelectedKelompokMbkm" class="space-y-3 border-t pt-3">
                        <div>
                            <label class="block text-xs font-semibold text-foreground">
                                Konversi Mata Kuliah & Plotting Dosen Pengampu (MBKM) <span class="text-destructive">*</span>
                            </label>
                            <p class="text-[11px] text-muted-foreground">
                                Pilih mata kuliah konversi dan tentukan Dosen Pengampu yang berhak menginput nilai CPMK.
                            </p>
                        </div>

                        <div v-if="props.mbkm_matakuliah_all_list && props.mbkm_matakuliah_all_list.length > 0" class="space-y-2">
                            <div
                                v-for="mk in props.mbkm_matakuliah_all_list"
                                :key="mk.id"
                                class="p-3 rounded-lg border bg-card transition-colors"
                                :class="form.mbkm_plots.some(p => p.mbkm_matakuliah_konversi_id === mk.id) ? 'border-primary/50 bg-primary/5' : 'hover:bg-muted/20'"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <label class="flex items-center gap-2 cursor-pointer flex-1">
                                        <input
                                            type="checkbox"
                                            :checked="form.mbkm_plots.some(p => p.mbkm_matakuliah_konversi_id === mk.id)"
                                            @change="((e: Event) => {
                                                const checked = (e.target as HTMLInputElement).checked;
                                                const idx = form.mbkm_plots.findIndex(p => p.mbkm_matakuliah_konversi_id === mk.id);
                                                if (checked && idx === -1) {
                                                    form.mbkm_plots.push({ mbkm_matakuliah_konversi_id: mk.id, dosen_id: '' });
                                                } else if (!checked && idx > -1) {
                                                    form.mbkm_plots.splice(idx, 1);
                                                }
                                            })($event)"
                                            class="h-4 w-4 rounded border-input text-primary focus:ring-primary cursor-pointer"
                                        />
                                        <div class="space-y-0.5">
                                            <div class="font-medium text-xs text-foreground flex items-center gap-2">
                                                <span>{{ mk.nama_mk }}</span>
                                                <span class="font-mono text-[10px] px-1.5 py-0.2 rounded bg-muted text-muted-foreground">
                                                    {{ mk.kode_mk }}
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-muted-foreground flex items-center gap-2">
                                                <span class="font-medium text-primary">{{ mk.sks }} SKS</span>
                                                <span>•</span>
                                                <span>{{ mk.cpmks?.length || 0 }} Capaian (CPMK)</span>
                                            </div>
                                        </div>
                                    </label>
                                </div>

                                <div
                                    v-if="form.mbkm_plots.some(p => p.mbkm_matakuliah_konversi_id === mk.id)"
                                    class="mt-2 pt-2 border-t flex flex-col sm:flex-row sm:items-center gap-2"
                                >
                                    <span class="text-[11px] font-semibold text-foreground sm:w-32 shrink-0">
                                        Dosen Pengampu:
                                    </span>
                                    <select
                                        :value="form.mbkm_plots.find(p => p.mbkm_matakuliah_konversi_id === mk.id)?.dosen_id"
                                        @change="((e: Event) => {
                                            const val = (e.target as HTMLSelectElement).value;
                                            const p = form.mbkm_plots.find(item => item.mbkm_matakuliah_konversi_id === mk.id);
                                            if (p) p.dosen_id = Number(val) || '';
                                        })($event)"
                                        required
                                        class="w-full text-xs rounded-md border border-input bg-background px-2.5 py-1 text-foreground focus:ring-1 focus:ring-primary h-8"
                                    >
                                        <option value="">-- Pilih Dosen Pengampu MK Ini * --</option>
                                        <option v-for="dosen in props.dosen_list" :key="dosen.id" :value="dosen.id">
                                            {{ dosen.name }} ({{ dosen.npp_nim }})
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dynamic Tim Penguji Selection -->
                    <div class="space-y-3 border-t pt-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="block text-xs font-semibold text-foreground">
                                    Tim Penguji <span class="text-destructive">*</span>
                                </label>
                                <p class="text-[11px] text-muted-foreground">
                                    1 Ketua Penguji, 1 Pembimbing (opsional), dan Penguji Tambahan.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-7 text-xs gap-1 cursor-pointer"
                                @click="addPengujiRow"
                            >
                                <Plus class="w-3.5 h-3.5" /> Tambah Penguji
                            </Button>
                        </div>

                        <div v-if="form.errors.penguji" class="text-xs text-destructive font-medium">
                            {{ form.errors.penguji }}
                        </div>

                        <div
                            v-for="(item, index) in form.penguji"
                            :key="index"
                            class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 p-2 rounded-lg border bg-muted/20"
                        >
                            <div class="w-full sm:w-44 shrink-0">
                                <select
                                    v-model="item.peran"
                                    class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground font-medium h-8"
                                >
                                    <option v-for="opt in getAvailableRoleOptions(index)" :key="opt.value" :value="opt.value">
                                        {{ opt.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="flex-1">
                                <select
                                    v-model="item.dosen_id"
                                    class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground h-8"
                                >
                                    <option value="" disabled>-- Pilih Dosen --</option>
                                    <option
                                        v-for="d in props.dosen_list"
                                        :key="d.id"
                                        :value="d.id"
                                        :disabled="form.penguji.some((p, i) => i !== index && Number(p.dosen_id) === d.id)"
                                    >
                                        {{ d.name }} ({{ d.npp_nim }})
                                    </option>
                                </select>
                            </div>

                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="h-8 w-8 p-0 text-destructive hover:bg-destructive/10 cursor-pointer shrink-0"
                                @click="removePengujiRow(index)"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                            </Button>
                        </div>
                    </div>

                    <!-- Date, Time, Room -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 border-t pt-3">
                        <div>
                            <label for="tanggal_ujian" class="block text-xs font-semibold mb-1 text-foreground">
                                Tanggal Ujian <span class="text-destructive">*</span>
                            </label>
                            <input
                                type="date"
                                id="tanggal_ujian"
                                v-model="form.tanggal_ujian"
                                class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground h-8"
                                :class="{ 'border-destructive': form.errors.tanggal_ujian }"
                            />
                        </div>
                        <div>
                            <label for="jam_mulai" class="block text-xs font-semibold mb-1 text-foreground">
                                Jam Mulai <span class="text-destructive">*</span>
                            </label>
                            <input
                                type="time"
                                id="jam_mulai"
                                v-model="form.jam_mulai"
                                class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground h-8"
                                :class="{ 'border-destructive': form.errors.jam_mulai }"
                            />
                        </div>
                        <div>
                            <label for="jam_selesai" class="block text-xs font-semibold mb-1 text-foreground">
                                Jam Selesai <span class="text-destructive">*</span>
                            </label>
                            <input
                                type="time"
                                id="jam_selesai"
                                v-model="form.jam_selesai"
                                class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground h-8"
                                :class="{ 'border-destructive': form.errors.jam_selesai }"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="ruang" class="block text-xs font-semibold mb-1 text-foreground">
                            Ruangan / Tempat <span class="text-destructive">*</span>
                        </label>
                        <input
                            type="text"
                            id="ruang"
                            v-model="form.ruang"
                            class="w-full rounded-md border border-input px-2.5 py-1.5 text-xs bg-background text-foreground h-8"
                            :class="{ 'border-destructive': form.errors.ruang }"
                            placeholder="Contoh: Ruang D.2.1 / Online via Zoom"
                        />
                    </div>

                    <DialogFooter class="border-t pt-3 flex justify-end gap-2">
                        <Button type="button" variant="outline" size="sm" @click="isModalOpen = false" class="cursor-pointer">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="cursor-pointer">
                            {{ form.processing ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Simpan Jadwal') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
