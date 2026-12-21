<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    Calendar,
    Clock,
    MapPin,
    Plus,
    Trash2,
    ShieldCheck,
    CheckCircle2,
    XCircle,
    Users,
    Layers,
    Lock,
    Unlock,
    Filter,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { toast } from 'vue-sonner';
import SearchableSelect, { type OptionItem } from '@/components/SearchableSelect.vue';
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
    peserta_mahasiswa_ids?: number[];
    tim_penguji: TimPengujiItem[];
    tanggal_uji: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    status_final: string;
    catatan_final?: string | null;
    decided_at?: string | null;
    koordinator_name: string;
    is_locked: boolean;
    unlocked_by_koordinator: boolean;
    is_auto_locked: boolean;
    is_effective_locked: boolean;
}

const props = defineProps<{
    eligible_kelompoks: EligibleKelompok[];
    dosen_list: DosenItem[];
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
const totalScheduled = computed(() => props.schedules.length);
const totalUnscheduled = computed(() => totalKelompok.value - totalScheduled.value);
const totalLayak = computed(() => props.schedules.filter((s) => s.status_final === 'layak').length);

const matakuliahOptions = computed(() => {
    const set = new Set<string>();
    props.eligible_kelompoks.forEach((k) => {
        if (k.matakuliah_nama && k.matakuliah_nama !== '-') {
            set.add(k.matakuliah_nama);
        }
    });
    return Array.from(set);
});

const selectedMatakuliahFilter = ref('all');
const selectedStatusFilter = ref('all');

const filteredKelompoks = computed(() => {
    return props.eligible_kelompoks.filter((k) => {
        const schedule = scheduleMap.value.get(k.id);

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
                if (!schedule || (schedule.status_final !== 'tidak_layak' && schedule.status_final !== 'revisi')) return false;
            }
        }

        return true;
    });
});

if (typeof window !== 'undefined') {
    (window as any).openScheduleModalByKelompokId = (kelompokId: number) => {
        const k = props.eligible_kelompoks.find((item) => item.id === kelompokId);
        if (k) openScheduleModal(k);
    };
    (window as any).deleteScheduleByKelompokId = (scheduleId: number) => {
        deleteSchedule(scheduleId);
    };
    (window as any).toggleLockScheduleByKelompokId = (scheduleId: number) => {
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
                title: 'Uji Kelayakan',
                href: '/koordinator/uji-kelayakan',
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
        title: 'Jadwal & Ruangan',
        className: 'text-xs',
        render: (data: number, type: any, row: EligibleKelompok) => {
            const sched = scheduleMap.value.get(row.id);
            if (!sched) {
                return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-normal text-muted-foreground bg-muted">Belum Terjadwal</span>`;
            }
            return `
                <div class="text-[11px] space-y-0.5">
                    <div class="font-medium text-foreground">${sched.tanggal_uji}</div>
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
                return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">Layak</span>`;
            } else if (sched.status_final === 'revisi') {
                return `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-500/10 text-amber-700 dark:text-amber-400">Revisi</span>`;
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

            const btnText = isLocked ? 'Buka' : 'Kunci';

            return `
                <div class="flex flex-col items-center gap-1">
                    ${badgeHtml}
                    <button onclick="window.toggleLockScheduleByKelompokId(${sched.id})" class="text-[10px] text-muted-foreground hover:text-foreground underline cursor-pointer">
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
            <button onclick="window.openScheduleModalByKelompokId(${row.id})" class="inline-flex items-center justify-center px-2.5 py-1 text-xs font-medium rounded border border-input bg-background hover:bg-muted text-foreground transition-colors cursor-pointer">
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

const form = useForm({
    kelompok_id: '' as string | number,
    ketua_penguji_id: '' as string | number,
    penguji_anggota_ids: [] as (number | string)[],
    peserta_mahasiswa_ids: [] as number[],
    tanggal_uji: '',
    jam_mulai: '',
    jam_selesai: '',
    ruang: '',
});

const ketuaPengujiOptions = computed<OptionItem[]>(() => {
    const selectedAnggotaIds = form.penguji_anggota_ids.map(Number).filter(Boolean);
    return props.dosen_list.map((d) => {
        const isSelectedAsAnggota = selectedAnggotaIds.includes(d.id);
        return {
            value: d.id,
            label: isSelectedAsAnggota
                ? `${d.name} (${d.npp_nim}) - Dipilih sebagai Anggota`
                : `${d.name} (${d.npp_nim})`,
            disabled: isSelectedAsAnggota,
        };
    });
});

function getAnggotaPengujiOptions(rowIndex: number): OptionItem[] {
    const ketuaId = Number(form.ketua_penguji_id);
    const otherAnggotaIds = form.penguji_anggota_ids
        .filter((_, i) => i !== rowIndex)
        .map(Number)
        .filter(Boolean);

    return props.dosen_list.map((d) => {
        const isKetua = ketuaId === d.id;
        const isOtherAnggota = otherAnggotaIds.includes(d.id);
        const isDisabled = isKetua || isOtherAnggota;

        let label = `${d.name} (${d.npp_nim})`;
        if (isKetua) {
            label += ' (Ketua Penguji)';
        } else if (isOtherAnggota) {
            label += ' (Sudah Dipilih)';
        }

        return {
            value: d.id,
            label,
            disabled: isDisabled,
        };
    });
}

function addAnggotaPengujiRow() {
    form.penguji_anggota_ids.push('');
}

function removeAnggotaPengujiRow(index: number) {
    form.penguji_anggota_ids.splice(index, 1);
}

function openScheduleModal(kelompok: EligibleKelompok) {
    currentKelompok.value = kelompok;
    const schedule = scheduleMap.value.get(kelompok.id);

    if (schedule) {
        isEditMode.value = true;
        currentScheduleId.value = schedule.id;
        form.kelompok_id = kelompok.id;
        form.ketua_penguji_id = schedule.ketua_penguji_id;
        form.penguji_anggota_ids = schedule.penguji_anggota_ids ? [...schedule.penguji_anggota_ids] : [];
        form.peserta_mahasiswa_ids = schedule.peserta_mahasiswa_ids && schedule.peserta_mahasiswa_ids.length > 0
            ? [...schedule.peserta_mahasiswa_ids]
            : (kelompok.anggota_details || []).map((a) => a.id);
        form.tanggal_uji = schedule.tanggal_uji;
        form.jam_mulai = schedule.jam_mulai;
        form.jam_selesai = schedule.jam_selesai;
        form.ruang = schedule.ruang;
    } else {
        isEditMode.value = false;
        currentScheduleId.value = null;
        form.reset();
        form.kelompok_id = kelompok.id;
        form.penguji_anggota_ids = [];
        const verifiedIds = (kelompok.anggota_details || [])
            .filter((a) => a.berkas_status === 'verified')
            .map((a) => a.id);
        form.peserta_mahasiswa_ids = verifiedIds.length > 0 ? verifiedIds : (kelompok.anggota_details || []).map((a) => a.id);
    }

    form.clearErrors();
    isModalOpen.value = true;
}

function submitForm() {
    form.penguji_anggota_ids = form.penguji_anggota_ids.filter((id) => id !== '' && id !== null);

    if (isEditMode.value && currentScheduleId.value) {
        form.put(`/koordinator/uji-kelayakan/${currentScheduleId.value}`, {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Jadwal Uji Kelayakan berhasil diperbarui.');
            },
            onError: () => {
                toast.error('Gagal memperbarui jadwal uji kelayakan.');
            },
        });
    } else {
        form.post('/koordinator/uji-kelayakan', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                toast.success('Jadwal Uji Kelayakan berhasil ditambahkan.');
            },
            onError: () => {
                toast.error('Gagal menambahkan jadwal uji kelayakan.');
            },
        });
    }
}

function deleteSchedule(scheduleId: number) {
    if (confirm('Apakah anda yakin ingin menghapus jadwal uji kelayakan ini?')) {
        router.delete(`/koordinator/uji-kelayakan/${scheduleId}`, {
            onSuccess: () => {
                toast.success('Jadwal berhasil dihapus.');
            },
            onError: () => {
                toast.error('Gagal menghapus jadwal.');
            },
        });
    }
}

function toggleLockSchedule(scheduleId: number) {
    router.post(`/koordinator/uji-kelayakan/${scheduleId}/toggle-lock`, {}, {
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
    <Head title="Penjadwalan Uji Kelayakan" />

    <div class="flex flex-col gap-4 p-4 md:p-6 w-full">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <ShieldCheck class="h-5 w-5 text-primary" />
                    <span>Uji Kelayakan</span>
                    <span class="text-xs font-normal text-muted-foreground">({{ totalKelompok }} kelompok)</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Plotting jadwal reviewer uji kelayakan proposal/judul proyek dan administrasi status kelayakan.
                </p>
            </div>

            <!-- Single Row MK Filter -->
            <div class="flex items-center gap-2">
                <span class="text-xs text-muted-foreground font-medium hidden sm:inline">Mata Kuliah:</span>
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

        <!-- Filter Tabs Strip (Anti-AI-Slop: Replaces 4 big cards) -->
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
                Belum Terjadwal <span class="ml-1 text-[11px] text-muted-foreground">({{ totalUnscheduled }})</span>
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
                Sudah Terjadwal <span class="ml-1 text-[11px] text-muted-foreground">({{ totalScheduled }})</span>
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
                Layak <span class="ml-1 text-[11px] text-muted-foreground">({{ totalLayak }})</span>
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
                Tidak Layak / Revisi
            </button>
        </div>

        <!-- Table Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs">
            <div class="datatable-wrapper overflow-x-auto">
                <DataTable :data="filteredKelompoks" :columns="dtColumns" :options="dtOptions" class="w-full align-middle text-xs" />
            </div>
        </div>

        <!-- Modal Penjadwalan Uji Kelayakan -->
        <Dialog v-model:open="isModalOpen">
            <DialogContent class="sm:max-w-[650px] max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{ isEditMode ? 'Edit Jadwal Uji Kelayakan' : 'Jadwalkan Uji Kelayakan' }}</DialogTitle>
                    <DialogDescription>
                        Tentukan Ketua Penguji & Anggota Penguji Reviewer, waktu, dan ruangan pelaksanaan.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-3.5 py-1">
                    <div v-if="currentKelompok" class="p-3 bg-muted/40 border rounded-lg text-xs space-y-1">
                        <div class="font-bold text-foreground">{{ currentKelompok.nama_kelompok }} — {{ currentKelompok.matakuliah_nama }}</div>
                        <div class="text-muted-foreground text-[11px] leading-relaxed">{{ currentKelompok.anggota_str }}</div>
                    </div>

                    <!-- Checklist Peserta Uji -->
                    <div class="space-y-2 border-t pt-3">
                        <label class="block text-xs font-semibold text-foreground">
                            Anggota Mahasiswa Peserta Uji <span class="text-destructive">*</span>
                        </label>
                        <div v-if="currentKelompok?.anggota_details && currentKelompok.anggota_details.length > 0" class="space-y-1.5 p-2.5 rounded-lg border bg-muted/20 max-h-40 overflow-y-auto">
                            <label
                                v-for="a in currentKelompok.anggota_details"
                                :key="a.id"
                                class="flex items-center justify-between p-2 rounded-md hover:bg-muted/40 cursor-pointer border bg-card text-xs"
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
                                    class="text-[10px] font-medium px-2 py-0.5 rounded-full border"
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

                    <!-- Ketua Penguji -->
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-foreground">
                            Ketua Penguji (Reviewer Utama) <span class="text-destructive">*</span>
                        </label>
                        <SearchableSelect
                            v-model="form.ketua_penguji_id"
                            :options="ketuaPengujiOptions"
                            placeholder="Pilih Ketua Penguji..."
                            :error="form.errors.ketua_penguji_id"
                        />
                    </div>

                    <!-- Dynamic Anggota Penguji -->
                    <div class="space-y-2 border-t pt-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-semibold text-foreground">Anggota Penguji Tambahan</label>
                            <Button type="button" variant="outline" size="sm" class="h-7 text-xs gap-1 cursor-pointer" @click="addAnggotaPengujiRow">
                                <Plus class="w-3 h-3" /> Tambah Penguji
                            </Button>
                        </div>

                        <div v-if="form.penguji_anggota_ids.length === 0" class="text-xs text-muted-foreground italic bg-muted/20 p-2.5 rounded-lg border text-center">
                            Belum ada penguji tambahan. Klik "+ Tambah Penguji" jika diperlukan penguji ke-2.
                        </div>

                        <div v-for="(_, index) in form.penguji_anggota_ids" :key="index" class="flex items-center gap-2">
                            <div class="flex-1 min-w-0">
                                <SearchableSelect
                                    v-model="form.penguji_anggota_ids[index]"
                                    :options="getAnggotaPengujiOptions(index)"
                                    placeholder="Pilih Dosen Penguji..."
                                />
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="h-8 w-8 p-0 text-destructive hover:bg-destructive/10 cursor-pointer shrink-0"
                                @click="removeAnggotaPengujiRow(index)"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                            </Button>
                        </div>
                    </div>

                    <!-- Date, Time, Room -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 border-t pt-3">
                        <div class="space-y-1">
                            <label for="tanggal_uji" class="block text-xs font-semibold text-foreground">Tanggal Uji *</label>
                            <input
                                type="date"
                                id="tanggal_uji"
                                v-model="form.tanggal_uji"
                                class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground h-8"
                                :class="{ 'border-destructive': form.errors.tanggal_uji }"
                            />
                        </div>
                        <div class="space-y-1">
                            <label for="jam_mulai" class="block text-xs font-semibold text-foreground">Jam Mulai *</label>
                            <input
                                type="time"
                                id="jam_mulai"
                                v-model="form.jam_mulai"
                                class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground h-8"
                                :class="{ 'border-destructive': form.errors.jam_mulai }"
                            />
                        </div>
                        <div class="space-y-1">
                            <label for="jam_selesai" class="block text-xs font-semibold text-foreground">Jam Selesai *</label>
                            <input
                                type="time"
                                id="jam_selesai"
                                v-model="form.jam_selesai"
                                class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground h-8"
                                :class="{ 'border-destructive': form.errors.jam_selesai }"
                            />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="ruang" class="block text-xs font-semibold text-foreground">Ruangan / Tempat Uji *</label>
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
