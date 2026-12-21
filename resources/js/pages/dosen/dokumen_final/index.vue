<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    FileCheck,
    Link as LinkIcon,
    CheckCircle2,
    Clock,
    Search,
    FileText,
    ExternalLink,
    Edit3,
} from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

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
const statusFilter = ref<'all' | 'has_link' | 'no_link' | 'verified'>('all');

const selectedDoc = ref<DokumenItem | null>(null);
const isLinkDialogOpen = ref(false);

const linkForm = useForm({
    link: '',
});

// KPI Stats
const stats = computed(() => {
    const list = props.dokumen_list || [];
    const total = list.length;
    const manuscriptDone = list.filter((d) => d.link && d.link.trim() !== '').length;
    const manuscriptPending = list.filter((d) => !d.link || d.link.trim() === '').length;
    const verifiedKoord = list.filter((d) => d.verify).length;

    return { total, manuscriptDone, manuscriptPending, verifiedKoord };
});

// Filtered List
const filteredDokumenList = computed(() => {
    let list = props.dokumen_list || [];

    if (statusFilter.value === 'has_link') {
        list = list.filter((d) => d.link && d.link.trim() !== '');
    } else if (statusFilter.value === 'no_link') {
        list = list.filter((d) => !d.link || d.link.trim() === '');
    } else if (statusFilter.value === 'verified') {
        list = list.filter((d) => d.verify);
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

const openEditLinkModal = (item: DokumenItem) => {
    selectedDoc.value = item;
    linkForm.link = item.link || '';
    isLinkDialogOpen.value = true;
};

const submitUpdateLink = () => {
    if (!selectedDoc.value) return;

    linkForm.post(`/dosen/dokumen-final/${selectedDoc.value.id}/update-link`, {
        preserveScroll: true,
        onSuccess: () => {
            isLinkDialogOpen.value = false;
            selectedDoc.value = null;
        },
    });
};
</script>

<template>
    <Head title="Dokumen Final & Manuscript" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <!-- Compact Header -->
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between border-b pb-3">
            <div>
                <h1 class="text-lg font-bold tracking-tight text-foreground flex items-center gap-2">
                    <FileCheck class="h-5 w-5 text-primary" />
                    Dokumen Final & Manuscript Mahasiswa
                </h1>
                <p class="text-xs text-muted-foreground">
                    Lihat berkas dokumen final dan kelola URL manuscript/repository mahasiswa bimbingan & pengujian Anda.
                </p>
            </div>
        </div>

        <!-- Filter & Search Bar (Anti-AI-Slop Single-Row Toolbar) -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 bg-card p-2.5 rounded-lg border border-border/70 shadow-xs">
            <div class="relative flex-1 max-w-sm">
                <Search class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                <Input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari mahasiswa, NIM, kelompok..."
                    class="pl-8 text-xs h-8 bg-background"
                />
            </div>

            <div class="flex items-center gap-1 overflow-x-auto text-xs bg-muted/40 p-1 rounded-md border border-border/50">
                <button
                    type="button"
                    class="h-7 px-2.5 rounded text-xs font-medium transition-colors flex items-center gap-1.5"
                    :class="statusFilter === 'all' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    @click="statusFilter = 'all'"
                >
                    Semua
                    <span class="rounded-full bg-muted px-1.5 py-0.2 text-[10px]">{{ stats.total }}</span>
                </button>
                <button
                    type="button"
                    class="h-7 px-2.5 rounded text-xs font-medium transition-colors flex items-center gap-1.5"
                    :class="statusFilter === 'has_link' ? 'bg-background text-purple-600 dark:text-purple-400 shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    @click="statusFilter = 'has_link'"
                >
                    Ada Link
                    <span class="rounded-full bg-purple-500/10 text-purple-600 dark:text-purple-400 px-1.5 py-0.2 text-[10px]">{{ stats.manuscriptDone }}</span>
                </button>
                <button
                    type="button"
                    class="h-7 px-2.5 rounded text-xs font-medium transition-colors flex items-center gap-1.5"
                    :class="statusFilter === 'no_link' ? 'bg-background text-amber-600 dark:text-amber-400 shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    @click="statusFilter = 'no_link'"
                >
                    Belum Ada Link
                    <span class="rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 px-1.5 py-0.2 text-[10px]">{{ stats.manuscriptPending }}</span>
                </button>
                <button
                    type="button"
                    class="h-7 px-2.5 rounded text-xs font-medium transition-colors flex items-center gap-1.5"
                    :class="statusFilter === 'verified' ? 'bg-background text-emerald-600 dark:text-emerald-400 shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    @click="statusFilter = 'verified'"
                >
                    Verified Koord
                    <span class="rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 px-1.5 py-0.2 text-[10px]">{{ stats.verifiedKoord }}</span>
                </button>
            </div>
        </div>

        <!-- Thin Native Vue Table -->
        <div class="rounded-lg border bg-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left align-middle border-collapse">
                    <thead class="bg-muted/50 border-b text-muted-foreground font-semibold text-[11px] uppercase tracking-wider">
                        <tr>
                            <th class="py-2.5 px-3 w-10 text-center">#</th>
                            <th class="py-2.5 px-3 min-w-[200px]">Mahasiswa & Kelompok</th>
                            <th class="py-2.5 px-3 min-w-[240px]">Judul Laporan</th>
                            <th class="py-2.5 px-3 min-w-[150px]">Berkas Final</th>
                            <th class="py-2.5 px-3 min-w-[180px]">Link Manuscript</th>
                            <th class="py-2.5 px-3 text-center min-w-[110px]">Status Koord</th>
                            <th class="py-2.5 px-3 text-center min-w-[100px]">Aksi Dosen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="(row, idx) in filteredDokumenList"
                            :key="row.id"
                            class="hover:bg-muted/30 transition-colors"
                        >
                            <td class="py-2.5 px-3 text-center text-muted-foreground font-mono text-[11px]">
                                {{ idx + 1 }}
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-foreground text-xs">{{ row.mahasiswa_name }}</div>
                                <div class="text-[11px] text-muted-foreground font-mono">NIM: {{ row.npp_nim }}</div>
                                <div class="inline-flex items-center gap-1 mt-1 text-[10px] font-medium text-primary bg-primary/10 px-1.5 py-0.5 rounded">
                                    {{ row.nama_kelompok }} • {{ row.matakuliah_nama }}
                                </div>
                            </td>
                            <td class="py-2.5 px-3">
                                <p class="font-medium text-foreground line-clamp-2 leading-snug">{{ row.judul }}</p>
                                <p class="text-[10px] text-muted-foreground mt-0.5 font-mono">
                                    Update: {{ row.updated_at }}
                                </p>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="flex flex-col gap-1 text-[11px]">
                                    <a
                                        v-if="row.file_pdf"
                                        :href="row.file_pdf"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-primary hover:underline font-semibold"
                                    >
                                        <ExternalLink class="h-3 w-3" /> PDF Laporan
                                    </a>
                                    <a
                                        v-if="row.lembar_pengesahan"
                                        :href="row.lembar_pengesahan"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 hover:underline font-semibold"
                                    >
                                        <ExternalLink class="h-3 w-3" /> Pengesahan
                                    </a>
                                    <a
                                        v-if="row.file_doc"
                                        :href="row.file_doc"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-blue-600 dark:text-blue-400 hover:underline font-semibold"
                                    >
                                        <ExternalLink class="h-3 w-3" /> Word (.DOC)
                                    </a>
                                    <a
                                        v-if="row.dokumen_pendukung"
                                        :href="row.dokumen_pendukung"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-orange-600 dark:text-orange-400 hover:underline font-semibold"
                                    >
                                        <ExternalLink class="h-3 w-3" /> Pendukung
                                    </a>
                                    <span v-if="!row.file_pdf && !row.lembar_pengesahan && !row.file_doc && !row.dokumen_pendukung" class="text-muted-foreground italic text-[10px]">
                                        Belum ada berkas
                                    </span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3">
                                <div v-if="row.link" class="space-y-0.5">
                                    <a
                                        :href="row.link"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-purple-600 dark:text-purple-400 hover:underline font-semibold text-xs"
                                    >
                                        <LinkIcon class="h-3 w-3" /> Buka Manuscript
                                    </a>
                                    <p class="text-[10px] text-muted-foreground font-mono truncate max-w-[180px]" :title="row.link">
                                        {{ row.link }}
                                    </p>
                                </div>
                                <span v-else class="text-amber-600 dark:text-amber-400 text-[11px] italic">
                                    Belum diisi link
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <Badge
                                    v-if="row.verify"
                                    variant="outline"
                                    class="text-[10px] bg-emerald-500/10 text-emerald-600 border-emerald-500/20 py-0"
                                >
                                    Verified
                                </Badge>
                                <Badge
                                    v-else
                                    variant="outline"
                                    class="text-[10px] bg-amber-500/10 text-amber-600 border-amber-500/20 py-0"
                                >
                                    Pending
                                </Badge>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <Button
                                    size="sm"
                                    class="h-7 text-[11px] px-2.5 font-semibold bg-purple-600 hover:bg-purple-700 text-white gap-1"
                                    @click="openEditLinkModal(row)"
                                >
                                    <Edit3 class="h-3 w-3" /> Edit Link
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="filteredDokumenList.length === 0">
                            <td colspan="7" class="py-8 text-center text-muted-foreground text-xs italic">
                                Tidak ada dokumen final yang sesuai dengan kriteria pencarian / filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Dialog Modal Update Link Manuscript -->
        <Dialog :open="isLinkDialogOpen" @update:open="isLinkDialogOpen = $event">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-purple-600 text-base">
                        <LinkIcon class="h-4 w-4" />
                        Edit Link Manuscript / Repository
                    </DialogTitle>
                    <DialogDescription class="text-xs text-muted-foreground">
                        Perbarui link publik manuscript/repository untuk:
                        <div v-if="selectedDoc" class="font-semibold text-foreground mt-1">
                            {{ selectedDoc.mahasiswa_name }} ({{ selectedDoc.nama_kelompok }})
                        </div>
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitUpdateLink" class="space-y-3 py-1">
                    <div class="space-y-1.5">
                        <Label for="manuscript_link" class="text-xs font-semibold">
                            URL Link Manuscript / Drive / Repository
                        </Label>
                        <Input
                            id="manuscript_link"
                            :model-value="linkForm.link"
                            @update:model-value="linkForm.link = String($event ?? '')"
                            type="url"
                            placeholder="https://drive.google.com/..."
                            class="text-xs h-9"
                            required
                        />
                        <p v-if="linkForm.errors.link" class="text-[11px] text-destructive">
                            {{ linkForm.errors.link }}
                        </p>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button type="button" variant="outline" size="sm" class="h-8 text-xs" @click="isLinkDialogOpen = false">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" class="h-8 text-xs bg-purple-600 hover:bg-purple-700 text-white" :disabled="linkForm.processing">
                            {{ linkForm.processing ? 'Menyimpan...' : 'Simpan Link' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
