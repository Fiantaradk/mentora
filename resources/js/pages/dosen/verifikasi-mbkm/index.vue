<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    Briefcase,
    Building2,
    CheckCircle2,
    Clock,
    FileCheck,
    XCircle,
    UserCheck,
    Send,
    Search,
    Check,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';

interface MbkmAppItem {
    id: number;
    mahasiswa_id: number;
    nim: string;
    nama: string;
    prodi: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    link_berkas_gdrive: string | null;
    status: string;
    status_label: string;
    catatan_dosen_wali: string | null;
    catatan_koordinator: string | null;
    periode_label: string;
    created_at: string;
}

interface StatsProps {
    total: number;
    pending: number;
    approved: number;
    rejected: number;
}

const props = defineProps<{
    applications: MbkmAppItem[];
    stats: StatsProps;
}>();

const activeTab = ref<'pending' | 'approved' | 'rejected' | 'all'>('pending');
const searchQuery = ref('');
const selectedApp = ref<MbkmAppItem | null>(null);

const verifyForm = useForm({
    status: 'DISETUJUI',
    catatan: '',
});

const filteredApplications = computed(() => {
    let list = props.applications || [];

    // Filter tab
    if (activeTab.value === 'pending') {
        list = list.filter((a) => a.status === 'MENUNGGU_DOSEN_WALI');
    } else if (activeTab.value === 'approved') {
        list = list.filter((a) => ['DISETUJUI_DOSEN_WALI', 'MENUNGGU_KOORDINATOR', 'DISETUJUI'].includes(a.status));
    } else if (activeTab.value === 'rejected') {
        list = list.filter((a) => a.status === 'DITOLAK');
    }

    // Search query
    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(
            (a) =>
                a.nama.toLowerCase().includes(q) ||
                a.nim.toLowerCase().includes(q) ||
                a.nama_perusahaan.toLowerCase().includes(q) ||
                a.prodi.toLowerCase().includes(q)
        );
    }

    return list;
});

function openVerifyModal(app: MbkmAppItem) {
    selectedApp.value = app;
    verifyForm.status = app.status === 'DITOLAK' ? 'DITOLAK' : 'DISETUJUI';
    verifyForm.catatan = app.catatan_dosen_wali || '';
}

function submitQuickApprove(app: MbkmAppItem) {
    useForm({
        status: 'DISETUJUI',
        catatan: app.catatan_dosen_wali || '',
    }).post(`/dosen/verifikasi-mbkm/${app.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(`Pengajuan MBKM ${app.nama} berhasil disetujui!`);
        },
        onError: () => {
            toast.error('Gagal menyimpan verifikasi.');
        },
    });
}

function submitVerification(appId: number) {
    verifyForm.post(`/dosen/verifikasi-mbkm/${appId}`, {
        preserveScroll: true,
        onSuccess: () => {
            selectedApp.value = null;
            toast.success('Verifikasi pengajuan MBKM berhasil disimpan!');
        },
        onError: () => {
            toast.error('Gagal menyimpan verifikasi.');
        },
    });
}

function getStatusBadgeClass(status: string) {
    switch (status) {
        case 'MENUNGGU_DOSEN_WALI':
            return 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/50 dark:text-amber-300';
        case 'DISETUJUI_DOSEN_WALI':
            return 'bg-blue-50 text-blue-800 border-blue-300 dark:bg-blue-950/50 dark:text-blue-300';
        case 'MENUNGGU_KOORDINATOR':
            return 'bg-purple-50 text-purple-800 border-purple-300 dark:bg-purple-950/50 dark:text-purple-300';
        case 'DISETUJUI':
            return 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-950/50 dark:text-emerald-300';
        case 'DITOLAK':
            return 'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-950/50 dark:text-rose-300';
        default:
            return 'bg-slate-100 text-slate-800 border-slate-300';
    }
}

function getStatusLabel(status: string) {
    switch (status) {
        case 'MENUNGGU_DOSEN_WALI':
            return 'Menunggu Dosen Wali';
        case 'DISETUJUI_DOSEN_WALI':
            return 'Disetujui Dosen Wali';
        case 'MENUNGGU_KOORDINATOR':
            return 'Menunggu Koordinator';
        case 'DISETUJUI':
            return 'Disetujui & Pembimbing Diplot';
        case 'DITOLAK':
            return 'Ditolak';
        default:
            return status;
    }
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Verifikasi MBKM Dosen', href: '/dosen/verifikasi-mbkm' },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Verifikasi MBKM Dosen Wali" />

    <div class="flex flex-col gap-4 p-4 mx-auto w-full">
        <!-- Compact Simple Header -->
        <div class="flex items-center justify-between bg-card p-3.5 rounded-lg border shadow-2xs">
            <div class="flex items-center gap-2.5">
                <div class="p-2 bg-primary/10 text-primary rounded-lg shrink-0">
                    <FileCheck class="w-4 h-4" />
                </div>
                <div>
                    <h1 class="text-base font-bold text-gray-900 dark:text-gray-100">
                        Verifikasi MBKM Perwalian Dosen
                    </h1>
                    <p class="text-xs text-muted-foreground">
                        Persetujuan permohonan magang MBKM mahasiswa perwalian.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-600 font-semibold border border-amber-500/20">
                    Pending: {{ stats?.pending || 0 }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-600 font-semibold border border-emerald-500/20">
                    Disetujui: {{ stats?.approved || 0 }}
                </span>
            </div>
        </div>

        <!-- Filter Bar & Search -->
        <div class="bg-card border rounded-lg p-2.5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1 bg-muted/60 p-1 rounded-lg">
                <button
                    @click="activeTab = 'pending'"
                    :class="[
                        'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer flex items-center gap-1',
                        activeTab === 'pending' ? 'bg-background text-amber-600 font-bold shadow-2xs' : 'text-muted-foreground hover:text-foreground'
                    ]"
                >
                    <Clock class="w-3 h-3" />
                    <span>Menunggu ({{ stats?.pending || 0 }})</span>
                </button>

                <button
                    @click="activeTab = 'approved'"
                    :class="[
                        'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer flex items-center gap-1',
                        activeTab === 'approved' ? 'bg-background text-emerald-600 font-bold shadow-2xs' : 'text-muted-foreground hover:text-foreground'
                    ]"
                >
                    <CheckCircle2 class="w-3 h-3" />
                    <span>Disetujui ({{ stats?.approved || 0 }})</span>
                </button>

                <button
                    @click="activeTab = 'rejected'"
                    :class="[
                        'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer flex items-center gap-1',
                        activeTab === 'rejected' ? 'bg-background text-rose-600 font-bold shadow-2xs' : 'text-muted-foreground hover:text-foreground'
                    ]"
                >
                    <XCircle class="w-3 h-3" />
                    <span>Ditolak ({{ stats?.rejected || 0 }})</span>
                </button>

                <button
                    @click="activeTab = 'all'"
                    :class="[
                        'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer flex items-center gap-1',
                        activeTab === 'all' ? 'bg-background text-foreground font-bold shadow-2xs' : 'text-muted-foreground hover:text-foreground'
                    ]"
                >
                    <span>Semua ({{ stats?.total || 0 }})</span>
                </button>
            </div>

            <!-- Search Input -->
            <div class="relative w-full sm:w-64">
                <Search class="w-3.5 h-3.5 absolute left-2.5 top-2.5 text-muted-foreground" />
                <Input
                    v-model="searchQuery"
                    placeholder="Cari mahasiswa / prodi..."
                    class="pl-8 text-xs h-8"
                />
            </div>
        </div>

        <!-- Applications Table Card -->
        <Card class="border shadow-2xs">
            <CardHeader class="border-b bg-muted/30 pb-3">
                <CardTitle class="text-base font-bold flex items-center gap-2">
                    <UserCheck class="w-4 h-4 text-primary" /> Daftar Pengajuan MBKM Mahasiswa Perwalian
                </CardTitle>
                <CardDescription class="text-xs">
                    Berikan persetujuan untuk meneruskan pengajuan MBKM ke tahap pencetakan dan verifikasi Koordinator.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="uppercase bg-muted/60 text-muted-foreground border-b font-semibold">
                            <tr>
                                <th class="px-4 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">Prodi</th>
                                <th class="px-4 py-3">Lokasi Magang</th>
                                <th class="px-4 py-3">Tanggal Pengajuan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="filteredApplications.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-muted-foreground italic">
                                    Tidak ada data pengajuan MBKM pada kategori ini.
                                </td>
                            </tr>
                            <tr v-for="app in filteredApplications" :key="app.id" class="hover:bg-muted/40 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-foreground">{{ app.nama }}</div>
                                    <div class="text-[11px] text-muted-foreground font-mono">{{ app.nim }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="outline" class="bg-primary/10 text-primary border-primary/20">
                                        {{ app.prodi }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-foreground flex items-center gap-1">
                                        <Building2 class="w-3.5 h-3.5 text-primary" /> {{ app.nama_perusahaan }}
                                    </div>
                                    <div class="text-[11px] text-muted-foreground line-clamp-1">{{ app.alamat_perusahaan }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono">
                                    {{ app.created_at }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="outline" :class="getStatusBadgeClass(app.status)">
                                        {{ getStatusLabel(app.status) }}
                                    </Badge>
                                    <p v-if="app.catatan_dosen_wali" class="text-[11px] text-muted-foreground mt-1 italic">
                                        Catatan: {{ app.catatan_dosen_wali }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-right flex items-center gap-1.5">
                                    <Button
                                        v-if="app.status === 'MENUNGGU_DOSEN_WALI'"
                                        @click="submitQuickApprove(app)"
                                        size="sm"
                                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs gap-1 h-7 px-2.5 cursor-pointer"
                                    >
                                        <Check class="w-3.5 h-3.5" />
                                        <span>Acc</span>
                                    </Button>

                                    <Button
                                        @click="openVerifyModal(app)"
                                        size="sm"
                                        variant="outline"
                                        class="font-semibold text-xs gap-1 h-7 px-2.5 cursor-pointer"
                                    >
                                        <FileCheck class="w-3.5 h-3.5" />
                                        <span>Verifikasi</span>
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Modal Verification -->
        <div v-if="selectedApp" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <Card class="max-w-lg w-full border shadow-xl animate-in fade-in zoom-in-95">
                <CardHeader class="border-b bg-muted/30 flex flex-row items-center justify-between pb-3">
                    <div>
                        <CardTitle class="text-base font-bold flex items-center gap-2">
                            <FileCheck class="w-4 h-4 text-primary" /> Verifikasi Dosen Wali MBKM
                        </CardTitle>
                        <CardDescription class="text-xs">
                            {{ selectedApp.nama }} ({{ selectedApp.nim }}) - {{ selectedApp.prodi }}
                        </CardDescription>
                    </div>
                    <Button variant="ghost" size="icon" @click="selectedApp = null" class="h-8 w-8">
                        <XCircle class="w-4 h-4" />
                    </Button>
                </CardHeader>
                <CardContent class="p-5 space-y-4">
                    <div class="p-3 rounded-lg bg-muted/40 border text-xs space-y-1">
                        <div><span class="font-semibold text-muted-foreground">Perusahaan/Instansi:</span> {{ selectedApp.nama_perusahaan }}</div>
                        <div><span class="font-semibold text-muted-foreground">Alamat:</span> {{ selectedApp.alamat_perusahaan }}</div>
                    </div>

                    <form @submit.prevent="submitVerification(selectedApp.id)" class="space-y-4">
                        <div class="space-y-1.5">
                            <Label class="text-xs font-semibold">Keputusan Verifikasi</Label>
                            <div class="grid grid-cols-2 gap-3">
                                <label
                                    :class="[
                                        'flex items-center justify-center p-2.5 rounded-lg border text-xs font-bold cursor-pointer transition-all',
                                        verifyForm.status === 'DISETUJUI'
                                            ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                            : 'border-input hover:bg-muted/50'
                                    ]"
                                >
                                    <input type="radio" v-model="verifyForm.status" value="DISETUJUI" class="sr-only" />
                                    <CheckCircle2 class="w-4 h-4 mr-1.5 text-emerald-600" /> ACC / Setujui
                                </label>

                                <label
                                    :class="[
                                        'flex items-center justify-center p-2.5 rounded-lg border text-xs font-bold cursor-pointer transition-all',
                                        verifyForm.status === 'DITOLAK'
                                            ? 'border-rose-600 bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300'
                                            : 'border-input hover:bg-muted/50'
                                    ]"
                                >
                                    <input type="radio" v-model="verifyForm.status" value="DITOLAK" class="sr-only" />
                                    <XCircle class="w-4 h-4 mr-1.5 text-rose-600" /> Tolak Pengajuan
                                </label>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <Label class="text-xs font-semibold">Catatan Dosen Wali (Opsional)</Label>
                            <textarea
                                v-model="verifyForm.catatan"
                                placeholder="Tuliskan catatan atau masukan jika ada..."
                                class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-xs shadow-2xs focus:outline-none focus:ring-1 focus:ring-primary"
                            ></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <Button type="button" variant="outline" @click="selectedApp = null" class="text-xs">
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                :disabled="verifyForm.processing"
                                class="font-bold text-xs gap-1.5 cursor-pointer"
                            >
                                <Send class="w-3.5 h-3.5" />
                                <span>Simpan Verifikasi</span>
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
