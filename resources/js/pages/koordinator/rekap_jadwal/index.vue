<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    CalendarDays,
    Printer,
    Search,
    ArrowUpDown,
    CheckSquare,
    Square,
    ShieldCheck,
    GraduationCap,
    Users,
    Clock,
    ChevronLeft,
    ChevronRight,
    Layers,
    Calendar,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/AppLayout.vue';

interface TimPengujiItem {
    dosen_id: number;
    name: string;
    npp_nim?: string;
    peran: string;
}

interface PeriodeItem {
    id: number;
    tahun_ajaran: string;
    semester: string;
    label: string;
    is_active: boolean;
}

interface ActivePeriode {
    id: number;
    tahun_ajaran: string;
    semester: string;
    label: string;
}

interface RekapScheduleItem {
    id: string; // e.g. 'ujian_1' or 'kelayakan_2'
    raw_id: number;
    type: 'ujian' | 'kelayakan';
    type_label: string;
    kelompok_id: number;
    nama_kelompok: string;
    matakuliah_nama: string;
    periode_id?: number | null;
    periode_label?: string;
    is_active_periode?: boolean;
    judul_proyek: string;
    anggota_str: string;
    tanggal_ujian: string;
    jam_mulai: string;
    jam_selesai: string;
    ruang: string;
    status_final: string;
    tim_penguji: TimPengujiItem[];
}

interface KoordinatorInfo {
    name: string;
    npp_nim: string;
}

const props = defineProps<{
    schedules_ujian: RekapScheduleItem[];
    schedules_kelayakan: RekapScheduleItem[];
    matakuliah_list: string[];
    periode_list?: PeriodeItem[];
    active_periode?: ActivePeriode | null;
    koordinator_info: KoordinatorInfo;
    page_title?: string;
    is_admin?: boolean;
}>();

/* ---------------------------------------------------------------------- */
/* Combine & Filters State                                               */
/* ---------------------------------------------------------------------- */

const searchQuery = ref('');
const selectedPeriode = ref<string | number>('active');
const selectedType = ref<'all' | 'ujian' | 'kelayakan'>('all');
const selectedMatakuliah = ref('all');
const selectedStatus = ref('all');
const startDate = ref('');
const endDate = ref('');

const sortKey = ref<'tanggal_ujian' | 'nama_kelompok' | 'matakuliah_nama' | 'type' | 'ruang' | 'status_final'>('tanggal_ujian');
const sortOrder = ref<'asc' | 'desc'>('asc');

const selectedScheduleIds = ref<Set<string>>(new Set());

// Current Periode display text helper
const currentPeriodeText = computed(() => {
    if (selectedPeriode.value === 'active') {
        return props.active_periode ? `Tahun Ajaran Aktif (${props.active_periode.label})` : 'Tahun Ajaran Aktif';
    }
    if (selectedPeriode.value === 'all') {
        return 'Semua Tahun Ajaran';
    }
    const found = props.periode_list?.find((p) => String(p.id) === String(selectedPeriode.value));
    return found ? found.label : 'Periode Terpilih';
});

// Combine all schedules
const allSchedules = computed<RekapScheduleItem[]>(() => {
    return [...(props.schedules_ujian || []), ...(props.schedules_kelayakan || [])];
});

const totalUjian = computed(() => (props.schedules_ujian || []).length);
const totalKelayakan = computed(() => (props.schedules_kelayakan || []).length);

// Filter logic
const filteredSchedules = computed<RekapScheduleItem[]>(() => {
    return allSchedules.value.filter((s) => {
        // Search
        const search = searchQuery.value.toLowerCase().trim();
        if (search) {
            const matchesSearch =
                s.nama_kelompok.toLowerCase().includes(search) ||
                s.matakuliah_nama.toLowerCase().includes(search) ||
                (s.periode_label && s.periode_label.toLowerCase().includes(search)) ||
                s.judul_proyek.toLowerCase().includes(search) ||
                s.anggota_str.toLowerCase().includes(search) ||
                s.ruang.toLowerCase().includes(search) ||
                s.tim_penguji.some((tp) => tp.name.toLowerCase().includes(search));
            if (!matchesSearch) return false;
        }

        // Periode / Tahun Ajaran filter
        if (selectedPeriode.value === 'active') {
            if (!s.is_active_periode) return false;
        } else if (selectedPeriode.value !== 'all') {
            if (String(s.periode_id) !== String(selectedPeriode.value)) return false;
        }

        // Type filter
        if (selectedType.value !== 'all' && s.type !== selectedType.value) {
            return false;
        }

        // Matakuliah filter
        if (selectedMatakuliah.value !== 'all' && s.matakuliah_nama !== selectedMatakuliah.value) {
            return false;
        }

        // Status filter
        if (selectedStatus.value !== 'all') {
            const status = (s.status_final || '').toLowerCase();
            if (selectedStatus.value === 'scheduled' && status !== 'scheduled') return false;
            if (selectedStatus.value === 'layak' && status !== 'layak' && status !== 'lulus') return false;
            if (selectedStatus.value === 'tidak_layak' && status !== 'tidak_layak' && status !== 'tidak_lulus') return false;
        }

        // Date range filter
        if (startDate.value && s.tanggal_ujian < startDate.value) return false;
        if (endDate.value && s.tanggal_ujian > endDate.value) return false;

        return true;
    });
});

// Sorted schedules
const sortedSchedules = computed<RekapScheduleItem[]>(() => {
    return [...filteredSchedules.value].sort((a, b) => {
        let valA: any = a[sortKey.value] ?? '';
        let valB: any = b[sortKey.value] ?? '';

        if (typeof valA === 'string') valA = valA.toLowerCase();
        if (typeof valB === 'string') valB = valB.toLowerCase();

        if (valA < valB) return sortOrder.value === 'asc' ? -1 : 1;
        if (valA > valB) return sortOrder.value === 'asc' ? 1 : -1;
        return 0;
    });
});

/* ---------------------------------------------------------------------- */
/* Pagination State                                                       */
/* ---------------------------------------------------------------------- */

const currentPage = ref(1);
const perPage = ref<number | 'all'>(10);

watch([searchQuery, selectedPeriode, selectedType, selectedMatakuliah, selectedStatus, startDate, endDate, sortKey, sortOrder, perPage], () => {
    currentPage.value = 1;
});

const totalPages = computed(() => {
    if (perPage.value === 'all') return 1;
    return Math.max(1, Math.ceil(sortedSchedules.value.length / Number(perPage.value)));
});

const paginatedSchedules = computed(() => {
    if (perPage.value === 'all') return sortedSchedules.value;
    const size = Number(perPage.value);
    const start = (currentPage.value - 1) * size;
    return sortedSchedules.value.slice(start, start + size);
});

const startItem = computed(() => {
    if (sortedSchedules.value.length === 0) return 0;
    if (perPage.value === 'all') return 1;
    return (currentPage.value - 1) * Number(perPage.value) + 1;
});

const endItem = computed(() => {
    if (sortedSchedules.value.length === 0) return 0;
    if (perPage.value === 'all') return sortedSchedules.value.length;
    return Math.min(currentPage.value * Number(perPage.value), sortedSchedules.value.length);
});

/* ---------------------------------------------------------------------- */
/* Selection Helpers                                                      */
/* ---------------------------------------------------------------------- */

const isAllFilteredSelected = computed(() => {
    if (sortedSchedules.value.length === 0) return false;
    return sortedSchedules.value.every((s) => selectedScheduleIds.value.has(s.id));
});

function toggleSelectAllFiltered() {
    if (isAllFilteredSelected.value) {
        sortedSchedules.value.forEach((s) => selectedScheduleIds.value.delete(s.id));
    } else {
        sortedSchedules.value.forEach((s) => selectedScheduleIds.value.add(s.id));
    }
}

function toggleScheduleSelect(id: string) {
    if (selectedScheduleIds.value.has(id)) {
        selectedScheduleIds.value.delete(id);
    } else {
        selectedScheduleIds.value.add(id);
    }
}

function selectAllType(type: 'ujian' | 'kelayakan') {
    sortedSchedules.value
        .filter((s) => s.type === type)
        .forEach((s) => selectedScheduleIds.value.add(s.id));
}

function clearSelection() {
    selectedScheduleIds.value.clear();
}

/* ---------------------------------------------------------------------- */
/* Sorting Helper                                                         */
/* ---------------------------------------------------------------------- */

function toggleSort(key: typeof sortKey.value) {
    if (sortKey.value === key) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortOrder.value = 'asc';
    }
}

/* ---------------------------------------------------------------------- */
/* Print Processing                                                       */
/* ---------------------------------------------------------------------- */

function handlePrint() {
    const ids = Array.from(selectedScheduleIds.value).join(',');
    const printUrl = props.is_admin ? '/admin/rekap-jadwal/cetak' : '/koordinator/rekap-jadwal/cetak';
    window.open(`${printUrl}?ids=${encodeURIComponent(ids)}`, '_blank');
}

function formatTanggalIndo(dateStr: string | null | undefined): string {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) return dateStr;
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
}

function formatPeranLabel(peran: string) {
    if (!peran) return '';
    if (peran === 'ketua') return 'Ketua Penguji';
    if (peran === 'pembimbing') return 'Pembimbing';
    return peran.split(' ').map((w) => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
}

defineOptions({
    layout: (h: any, page: any) => {
        const title = page.props.page_title || 'Rekap Jadwal Ujian & Kelayakan';
        const href = page.props.is_admin ? '/admin/rekap-jadwal' : '/koordinator/rekap-jadwal';
        return h(
            AppLayout,
            {
                breadcrumbs: [
                    {
                        title: title,
                        href: href,
                    },
                ],
            },
            () => page,
        );
    },
});
</script>

<template>
    <Head :title="props.page_title || 'Rekap Jadwal Ujian & Uji Kelayakan'" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6 w-full">
        <!-- Header Controls -->
        <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <CalendarDays class="h-5 w-5 text-primary" />
                    <span>{{ props.page_title || 'Rekap Jadwal Sidang & Kelayakan' }}</span>
                    <span class="text-xs font-normal text-muted-foreground">({{ allSchedules.length }} jadwal)</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Monitoring, filter, dan rekapitulasi jadwal Uji Kelayakan serta Sidang Ujian Akhir mahasiswa.
                </p>
            </div>

            <!-- Print Trigger Button -->
            <div class="flex items-center gap-2 shrink-0">
                <Button
                    type="button"
                    variant="default"
                    size="sm"
                    :disabled="selectedScheduleIds.size === 0"
                    class="gap-1.5 cursor-pointer font-medium text-xs h-8"
                    @click="handlePrint"
                >
                    <Printer class="w-3.5 h-3.5" />
                    <span>Cetak PDF ({{ selectedScheduleIds.size }})</span>
                </Button>
            </div>
        </div>

        <!-- Filter Tabs Strip (Anti-AI-Slop: Interactive & Replaces 4 giant cards) -->
        <div class="no-print flex items-center gap-1 border-b border-border pb-2 text-xs overflow-x-auto">
            <button
                type="button"
                @click="selectedType = 'all'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    selectedType === 'all'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Semua Jadwal <span class="ml-1 text-[11px] text-muted-foreground">({{ allSchedules.length }})</span>
            </button>
            <button
                type="button"
                @click="selectedType = 'kelayakan'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    selectedType === 'kelayakan'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Uji Kelayakan <span class="ml-1 text-[11px] text-muted-foreground">({{ totalKelayakan }})</span>
            </button>
            <button
                type="button"
                @click="selectedType = 'ujian'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    selectedType === 'ujian'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Sidang Ujian Akhir <span class="ml-1 text-[11px] text-muted-foreground">({{ totalUjian }})</span>
            </button>
        </div>

        <!-- Filter & Search Toolbar (Hidden on print) -->
        <div class="no-print rounded-xl border bg-card p-3 shadow-xs space-y-2.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-2.5 items-center">
                <!-- Search Box -->
                <div class="md:col-span-4 relative">
                    <Search class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Cari kelompok, judul, dosen, ruang..."
                        class="w-full rounded-md border border-input pl-8 pr-3 py-1 text-xs focus:ring-1 focus:ring-primary bg-background text-foreground h-8"
                    />
                </div>

                <!-- Tahun Ajaran / Periode Akademik Filter -->
                <div class="md:col-span-3">
                    <select
                        v-model="selectedPeriode"
                        class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground focus:ring-1 focus:ring-primary cursor-pointer h-8"
                    >
                        <option value="active">Tahun Ajaran Aktif {{ props.active_periode ? `(${props.active_periode.label})` : '' }}</option>
                        <option value="all">Semua Tahun Ajaran</option>
                        <option v-for="p in props.periode_list" :key="p.id" :value="p.id">
                            {{ p.label }} {{ p.is_active ? '(Aktif)' : '' }}
                        </option>
                    </select>
                </div>

                <!-- Mata Kuliah Filter -->
                <div class="md:col-span-3">
                    <select
                        v-model="selectedMatakuliah"
                        class="w-full rounded-md border border-input px-2.5 py-1 text-xs bg-background text-foreground focus:ring-1 focus:ring-primary cursor-pointer h-8"
                    >
                        <option value="all">Semua Mata Kuliah</option>
                        <option v-for="mk in props.matakuliah_list" :key="mk" :value="mk">
                            {{ mk }}
                        </option>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="md:col-span-2">
                    <select
                        v-model="selectedStatus"
                        class="w-full rounded-md border border-input px-2.5 py-1.5 text-xs bg-background text-foreground focus:ring-2 focus:ring-primary focus:outline-none cursor-pointer"
                    >
                        <option value="all">Semua Status</option>
                        <option value="scheduled">Terjadwal</option>
                        <option value="layak">LAYAK / LULUS</option>
                        <option value="tidak_layak">TIDAK LAYAK</option>
                    </select>
                </div>
            </div>

            <!-- Date Range Filters & Batch Selection Actions -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t">
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    <span class="font-semibold flex items-center gap-1 text-foreground"><Calendar class="w-3.5 h-3.5 text-primary" /> Filter Tanggal:</span>
                    <input type="date" v-model="startDate" class="rounded-md border border-input px-2 py-1 bg-background text-foreground text-xs" />
                    <span>s/d</span>
                    <input type="date" v-model="endDate" class="rounded-md border border-input px-2 py-1 bg-background text-foreground text-xs" />
                </div>

                <div class="flex items-center gap-2 text-xs">
                    <span class="font-semibold text-muted-foreground">Pilih Cepat:</span>
                    <button
                        type="button"
                        class="px-2.5 py-1 rounded-md border border-border bg-secondary hover:bg-secondary/80 text-secondary-foreground cursor-pointer text-xs font-medium transition-colors"
                        @click="selectAllType('kelayakan')"
                    >
                        + Uji Kelayakan
                    </button>
                    <button
                        type="button"
                        class="px-2.5 py-1 rounded-md border border-border bg-secondary hover:bg-secondary/80 text-secondary-foreground cursor-pointer text-xs font-medium transition-colors"
                        @click="selectAllType('ujian')"
                    >
                        + Ujian Final
                    </button>
                    <button
                        v-if="selectedScheduleIds.size > 0"
                        type="button"
                        class="px-2.5 py-1 rounded-md border border-destructive/20 text-destructive hover:bg-destructive/10 cursor-pointer text-xs font-medium transition-colors"
                        @click="clearSelection"
                    >
                        Batal Pilihan
                    </button>
                </div>
            </div>
        </div>

        <!-- Interactive Data Table (Hidden on print) -->
        <div class="no-print rounded-xl border bg-card shadow-xs overflow-hidden">
            <!-- Table Header Bar -->
            <div class="p-3.5 border-b bg-muted/40 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                <div class="flex items-center gap-3 flex-wrap">
                    <button
                        type="button"
                        @click="toggleSelectAllFiltered"
                        class="flex items-center gap-2 text-xs font-semibold text-foreground cursor-pointer hover:text-primary transition-colors"
                    >
                        <CheckSquare v-if="isAllFilteredSelected" class="w-4 h-4 text-primary" />
                        <Square v-else class="w-4 h-4 text-muted-foreground" />
                        <span>Pilih Semua yang Tampil ({{ sortedSchedules.length }})</span>
                    </button>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-muted text-muted-foreground border border-border">
                        <Calendar class="w-3 h-3 text-primary" />
                        <span>Periode: {{ currentPeriodeText }}</span>
                    </span>
                </div>

                <div class="text-xs text-muted-foreground font-medium">
                    Terpilih <strong class="text-primary font-bold">{{ selectedScheduleIds.size }}</strong> dari {{ allSchedules.length }} total jadwal.
                </div>
            </div>

            <div v-if="sortedSchedules.length === 0" class="p-12 text-center text-muted-foreground space-y-2">
                <Users class="w-8 h-8 text-muted-foreground/60 mx-auto" />
                <p class="font-medium text-xs">Tidak ada jadwal yang cocok dengan filter atau kriteria pencarian.</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-muted/30 text-muted-foreground font-semibold border-b">
                        <tr>
                            <th class="p-3 w-10 text-center">#</th>
                            <th class="p-3 cursor-pointer hover:text-foreground" @click="toggleSort('type')">
                                <div class="flex items-center gap-1">
                                    <span>Jenis</span>
                                    <ArrowUpDown class="w-3 h-3 text-muted-foreground" />
                                </div>
                            </th>
                            <th class="p-3 cursor-pointer hover:text-foreground" @click="toggleSort('tanggal_ujian')">
                                <div class="flex items-center gap-1">
                                    <span>Tanggal & Waktu</span>
                                    <ArrowUpDown class="w-3 h-3 text-muted-foreground" />
                                </div>
                            </th>
                            <th class="p-3 cursor-pointer hover:text-foreground" @click="toggleSort('nama_kelompok')">
                                <div class="flex items-center gap-1">
                                    <span>Kelompok & Mata Kuliah</span>
                                    <ArrowUpDown class="w-3 h-3 text-muted-foreground" />
                                </div>
                            </th>
                            <th class="p-3">Judul & Mahasiswa</th>
                            <th class="p-3 cursor-pointer hover:text-foreground" @click="toggleSort('ruang')">
                                <div class="flex items-center gap-1">
                                    <span>Ruang</span>
                                    <ArrowUpDown class="w-3 h-3 text-muted-foreground" />
                                </div>
                            </th>
                            <th class="p-3">Tim Penguji</th>
                            <th class="p-3 cursor-pointer hover:text-foreground" @click="toggleSort('status_final')">
                                <div class="flex items-center gap-1">
                                    <span>Status</span>
                                    <ArrowUpDown class="w-3 h-3 text-muted-foreground" />
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="s in paginatedSchedules"
                            :key="s.id"
                            class="hover:bg-muted/30 transition-colors"
                            :class="{ 'bg-primary/5': selectedScheduleIds.has(s.id) }"
                        >
                            <td class="p-3 text-center">
                                <input
                                    type="checkbox"
                                    :checked="selectedScheduleIds.has(s.id)"
                                    @change="toggleScheduleSelect(s.id)"
                                    class="h-4 w-4 rounded border-border text-primary focus:ring-primary cursor-pointer accent-primary"
                                />
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center gap-1 text-[11px] font-medium px-2.5 py-0.5 rounded-full border"
                                    :class="s.type === 'kelayakan' ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20' : 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20'"
                                >
                                    <ShieldCheck v-if="s.type === 'kelayakan'" class="w-3 h-3" />
                                    <GraduationCap v-else class="w-3 h-3" />
                                    {{ s.type_label }}
                                </span>
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                <div class="font-semibold text-foreground">{{ formatTanggalIndo(s.tanggal_ujian) }}</div>
                                <div class="text-[11px] text-muted-foreground mt-0.5 flex items-center gap-1 font-mono">
                                    <Clock class="w-3 h-3" />
                                    <span>{{ s.jam_mulai }} - {{ s.jam_selesai }}</span>
                                </div>
                            </td>
                            <td class="p-3">
                                <div class="font-bold text-foreground">{{ s.nama_kelompok }}</div>
                                <div class="text-[11px] text-primary font-medium">{{ s.matakuliah_nama }}</div>
                                <div v-if="s.periode_label" class="text-[10px] text-muted-foreground flex items-center gap-1 mt-0.5">
                                    <span>{{ s.periode_label }}</span>
                                    <span v-if="s.is_active_periode" class="text-[9px] px-1 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 font-semibold border border-emerald-500/20">Aktif</span>
                                </div>
                            </td>
                            <td class="p-3 max-w-xs">
                                <div class="font-medium text-foreground line-clamp-1" :title="s.judul_proyek">{{ s.judul_proyek }}</div>
                                <div class="text-[11px] text-muted-foreground line-clamp-1 mt-0.5" :title="s.anggota_str">{{ s.anggota_str }}</div>
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded font-mono text-xs font-semibold bg-muted text-foreground border border-border">
                                    {{ s.ruang }}
                                </span>
                            </td>
                            <td class="p-3">
                                <div class="flex flex-wrap gap-1 max-w-xs">
                                    <span
                                        v-for="tp in s.tim_penguji"
                                        :key="tp.dosen_id"
                                        class="inline-block text-[10px] px-1.5 py-0.5 rounded border"
                                        :class="tp.peran === 'ketua' ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20 font-semibold' : 'bg-muted text-muted-foreground border-border'"
                                    >
                                        {{ formatPeranLabel(tp.peran) }}: {{ tp.name }}
                                    </span>
                                </div>
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                <span
                                    v-if="s.status_final === 'layak' || s.status_final === 'lulus'"
                                    class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20"
                                >
                                    LAYAK / LULUS
                                </span>
                                <span
                                    v-else-if="s.status_final === 'tidak_layak' || s.status_final === 'tidak_lulus'"
                                    class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20"
                                >
                                    TIDAK LAYAK
                                </span>
                                <span v-else class="text-[10px] font-medium px-2 py-0.5 rounded-full bg-muted text-muted-foreground border border-border">
                                    Terjadwal
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            <div class="p-3.5 border-t bg-muted/30 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                    <span>Menampilkan <strong>{{ startItem }}</strong> - <strong>{{ endItem }}</strong> dari <strong>{{ sortedSchedules.length }}</strong> data</span>
                    <span class="mx-1">|</span>
                    <div class="flex items-center gap-1">
                        <span>Per halaman:</span>
                        <select
                            v-model="perPage"
                            class="rounded border border-input px-2 py-1 text-xs bg-background text-foreground font-medium cursor-pointer"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option value="all">Semua</option>
                        </select>
                    </div>
                </div>

                <div v-if="perPage !== 'all' && totalPages > 1" class="flex items-center gap-1">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="currentPage === 1"
                        @click="currentPage--"
                        class="h-7 text-xs gap-1 cursor-pointer"
                    >
                        <ChevronLeft class="w-3.5 h-3.5" />
                        <span>Sebelumnya</span>
                    </Button>
                    <div class="px-2.5 py-1 text-xs font-semibold text-foreground">
                        {{ currentPage }} / {{ totalPages }}
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="currentPage >= totalPages"
                        @click="currentPage++"
                        class="h-7 text-xs gap-1 cursor-pointer"
                    >
                        <span>Selanjutnya</span>
                        <ChevronRight class="w-3.5 h-3.5" />
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
