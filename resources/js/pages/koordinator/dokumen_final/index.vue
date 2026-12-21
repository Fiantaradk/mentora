<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import {
    FileCheck2,
    CheckCircle2,
    Globe,
    Clock,
    Search,
    FileText,
    ExternalLink,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

interface DokumenItem {
    id: number;
    jadwal_id: number;
    mahasiswa_name: string;
    npp_nim: string;
    judul: string;
    tipe_kelas: string;
    matakuliah_nama: string;
    nama_kelompok: string;
    file_pdf?: string | null;
    lembar_pengesahan?: string | null;
    file_doc?: string | null;
    link?: string | null;
    dokumen_pendukung?: string | null;
    verify: boolean;
    verify_publish: boolean;
    updated_at: string;
}

const props = defineProps<{
    dokumen_list: DokumenItem[];
}>();

const searchQuery = ref('');
const statusFilter = ref<'all' | 'pending' | 'verified' | 'published'>('all');

// Pagination state
const currentPage = ref(1);
const pageSize = ref(10);

// KPI Stats
const stats = computed(() => {
    const list = props.dokumen_list || [];
    const total = list.length;
    const verified = list.filter((d) => d.verify).length;
    const published = list.filter((d) => d.verify_publish).length;
    const pending = list.filter((d) => !d.verify).length;

    return { total, verified, published, pending };
});

// Filtered list
const filteredDokumenList = computed(() => {
    let list = props.dokumen_list || [];

    if (statusFilter.value === 'pending') {
        list = list.filter((d) => !d.verify);
    } else if (statusFilter.value === 'verified') {
        list = list.filter((d) => d.verify);
    } else if (statusFilter.value === 'published') {
        list = list.filter((d) => d.verify_publish);
    }

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(
            (d) =>
                d.mahasiswa_name.toLowerCase().includes(q) ||
                d.npp_nim.toLowerCase().includes(q) ||
                d.nama_kelompok.toLowerCase().includes(q) ||
                d.matakuliah_nama.toLowerCase().includes(q) ||
                d.judul.toLowerCase().includes(q)
        );
    }

    return list;
});

// Paginated list
const totalItems = computed(() => filteredDokumenList.value.length);

const totalPages = computed(() => {
    if (pageSize.value === -1) return 1;
    return Math.max(1, Math.ceil(totalItems.value / pageSize.value));
});

const paginatedDokumenList = computed(() => {
    if (pageSize.value === -1) return filteredDokumenList.value;
    const start = (currentPage.value - 1) * pageSize.value;
    return filteredDokumenList.value.slice(start, start + pageSize.value);
});

const paginationInfo = computed(() => {
    if (totalItems.value === 0) return 'Menampilkan 0 data';
    if (pageSize.value === -1) return `Menampilkan 1 - ${totalItems.value} dari ${totalItems.value} dokumen`;
    const start = (currentPage.value - 1) * pageSize.value + 1;
    const end = Math.min(currentPage.value * pageSize.value, totalItems.value);
    return `Menampilkan ${start} - ${end} dari ${totalItems.value} dokumen`;
});

watch([searchQuery, statusFilter, pageSize], () => {
    currentPage.value = 1;
});

function goToPage(page: number) {
    if (page >= 1 && page <= totalPages.value) {
        currentPage.value = page;
    }
}

function toggleVerify(id: number) {
    router.post(`/koordinator/dokumen-final/${id}/verify`, {}, { preserveScroll: true });
}

function toggleVerifyPublish(id: number) {
    router.post(`/koordinator/dokumen-final/${id}/verify-publish`, {}, { preserveScroll: true });
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Koordinator',
                href: '#',
            },
            {
                title: 'Verifikasi Dokumen Final',
                href: '/koordinator/dokumen-final',
            },
        ],
    },
});
</script>

<template>
    <Head title="Verifikasi Dokumen Final" />

    <div class="flex flex-col gap-4 p-4 md:p-6 w-full">
        <!-- Compact Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <FileCheck2 class="h-5 w-5 text-primary" />
                    <span>Verifikasi Dokumen Final</span>
                    <span class="text-xs font-normal text-muted-foreground">({{ stats.total }} berkas)</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Validasi laporan revisi akhir, lembar pengesahan, naskah publikasi, dan verifikasi bebas tanggungan kelulusan.
                </p>
            </div>
        </div>

        <!-- Filter Tabs Strip (Anti-AI-Slop: Interactive & Replaces 4 giant cards) -->
        <div class="flex items-center gap-1 border-b border-border pb-2 text-xs overflow-x-auto">
            <button
                type="button"
                @click="statusFilter = 'all'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    statusFilter === 'all'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Semua <span class="ml-1 text-[11px] text-muted-foreground">({{ stats.total }})</span>
            </button>
            <button
                type="button"
                @click="statusFilter = 'pending'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    statusFilter === 'pending'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Belum Diverifikasi <span class="ml-1 text-[11px] text-muted-foreground">({{ stats.pending }})</span>
            </button>
            <button
                type="button"
                @click="statusFilter = 'verified'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    statusFilter === 'verified'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Terverifikasi (ACC) <span class="ml-1 text-[11px] text-muted-foreground">({{ stats.verified }})</span>
            </button>
            <button
                type="button"
                @click="statusFilter = 'published'"
                :class="[
                    'px-3 py-1.5 rounded-md font-medium transition-colors cursor-pointer shrink-0',
                    statusFilter === 'published'
                        ? 'bg-muted text-foreground font-semibold'
                        : 'text-muted-foreground hover:text-foreground'
                ]"
            >
                Siap Publikasi <span class="ml-1 text-[11px] text-muted-foreground">({{ stats.published }})</span>
            </button>
        </div>

        <!-- Single-Row Toolbar -->
        <div class="flex items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <Search class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                <Input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari mahasiswa, NIM, kelompok, judul..."
                    class="pl-8 text-xs h-8"
                />
            </div>
        </div>

        <!-- Table Container -->
        <div class="rounded-xl border bg-card text-card-foreground shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left align-middle border-collapse">
                    <thead class="bg-muted/40 border-b text-muted-foreground font-semibold text-[11px] uppercase tracking-wider">
                        <tr>
                            <th class="py-2.5 px-3 w-10 text-center font-mono">#</th>
                            <th class="py-2.5 px-3 min-w-[180px]">Mahasiswa & Kelompok</th>
                            <th class="py-2.5 px-3 min-w-[220px]">Judul Laporan</th>
                            <th class="py-2.5 px-3 min-w-[160px]">Berkas Final</th>
                            <th class="py-2.5 px-3 text-center min-w-[110px]">Status</th>
                            <th class="py-2.5 px-3 text-right min-w-[150px]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="(row, idx) in paginatedDokumenList"
                            :key="row.id"
                            class="hover:bg-muted/30 transition-colors"
                        >
                            <td class="py-2.5 px-3 text-center text-muted-foreground font-mono text-[11px]">
                                {{ (currentPage - 1) * (pageSize === -1 ? 0 : pageSize) + idx + 1 }}
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-semibold text-foreground">{{ row.mahasiswa_name }}</div>
                                <div class="text-[11px] text-muted-foreground font-mono">{{ row.npp_nim }}</div>
                                <div class="text-[10px] text-muted-foreground mt-0.5 font-mono">
                                    {{ row.nama_kelompok }} • {{ row.matakuliah_nama }}
                                </div>
                            </td>
                            <td class="py-2.5 px-3">
                                <p class="font-normal text-foreground line-clamp-2 leading-relaxed">{{ row.judul }}</p>
                                <p class="text-[10px] text-muted-foreground mt-0.5 font-mono">
                                    {{ row.updated_at }}
                                </p>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="flex flex-col gap-1 text-[11px]">
                                    <a
                                        v-if="row.file_pdf"
                                        :href="row.file_pdf"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-primary hover:underline font-medium"
                                    >
                                        <ExternalLink class="h-3 w-3" /> PDF Laporan
                                    </a>
                                    <a
                                        v-if="row.lembar_pengesahan"
                                        :href="row.lembar_pengesahan"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 hover:underline font-medium"
                                    >
                                        <ExternalLink class="h-3 w-3" /> Lembar Pengesahan
                                    </a>
                                    <a
                                        v-if="row.file_doc"
                                        :href="row.file_doc"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-blue-600 dark:text-blue-400 hover:underline font-medium"
                                    >
                                        <ExternalLink class="h-3 w-3" /> Word (.DOC)
                                    </a>
                                    <a
                                        v-if="row.link"
                                        :href="row.link"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-purple-600 dark:text-purple-400 hover:underline font-medium"
                                    >
                                        <ExternalLink class="h-3 w-3" /> Repositori / Naskah
                                    </a>
                                    <span v-if="!row.file_pdf && !row.lembar_pengesahan && !row.file_doc && !row.link" class="text-muted-foreground italic text-[11px]">
                                        Belum ada berkas
                                    </span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <div class="flex flex-col items-center gap-1">
                                    <span
                                        v-if="row.verify"
                                        class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"
                                    >
                                        Verified
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-500/10 text-amber-700 dark:text-amber-400"
                                    >
                                        Pending
                                    </span>

                                    <span
                                        v-if="row.verify_publish"
                                        class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-medium bg-blue-500/10 text-blue-700 dark:text-blue-400"
                                    >
                                        Published
                                    </span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <Button
                                        size="sm"
                                        class="h-7 text-xs px-2.5 font-medium cursor-pointer"
                                        :variant="row.verify ? 'outline' : 'default'"
                                        @click="toggleVerify(row.id)"
                                    >
                                        {{ row.verify ? 'Batal Verify' : 'Verify' }}
                                    </Button>

                                    <Button
                                        size="sm"
                                        variant="outline"
                                        class="h-7 text-xs px-2.5 font-medium cursor-pointer"
                                        @click="toggleVerifyPublish(row.id)"
                                    >
                                        {{ row.verify_publish ? 'Unpublish' : 'Publish' }}
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredDokumenList.length === 0">
                            <td colspan="6" class="p-8 text-center text-muted-foreground text-xs">
                                Tidak ada dokumen final yang sesuai dengan kriteria pencarian / filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination Controls Footer -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-muted-foreground">
            <div>{{ paginationInfo }}</div>

            <div class="flex items-center gap-2">
                <div class="flex items-center gap-1">
                    <span class="text-[11px]">Tampilkan:</span>
                    <select
                        v-model="pageSize"
                        class="h-7 px-2 text-xs rounded border border-input bg-background focus:outline-none cursor-pointer"
                    >
                        <option :value="10">10</option>
                        <option :value="25">25</option>
                        <option :value="50">50</option>
                        <option :value="-1">Semua</option>
                    </select>
                </div>

                <div v-if="pageSize !== -1 && totalPages > 1" class="flex items-center gap-1">
                    <Button
                        size="icon"
                        variant="outline"
                        class="h-7 w-7 text-xs cursor-pointer"
                        :disabled="currentPage === 1"
                        @click="goToPage(1)"
                    >
                        <ChevronsLeft class="h-3 w-3" />
                    </Button>
                    <Button
                        size="icon"
                        variant="outline"
                        class="h-7 w-7 text-xs cursor-pointer"
                        :disabled="currentPage === 1"
                        @click="goToPage(currentPage - 1)"
                    >
                        <ChevronLeft class="h-3 w-3" />
                    </Button>

                    <span class="px-2 font-medium text-foreground">{{ currentPage }} / {{ totalPages }}</span>

                    <Button
                        size="icon"
                        variant="outline"
                        class="h-7 w-7 text-xs cursor-pointer"
                        :disabled="currentPage === totalPages"
                        @click="goToPage(currentPage + 1)"
                    >
                        <ChevronRight class="h-3 w-3" />
                    </Button>
                    <Button
                        size="icon"
                        variant="outline"
                        class="h-7 w-7 text-xs cursor-pointer"
                        :disabled="currentPage === totalPages"
                        @click="goToPage(totalPages)"
                    >
                        <ChevronsRight class="h-3 w-3" />
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
