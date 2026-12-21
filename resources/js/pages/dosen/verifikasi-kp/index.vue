<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    FileCheck,
    CheckCircle2,
    XCircle,
    Clock,
    UserCheck,
    Building2,
    Calendar,
    PhoneCall,
    MessageSquare,
    UserPlus,
    Search,
    ExternalLink,
    Check,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';

interface AcademicInfo {
    semester: number | string;
    ipk: string;
    sks: number | string;
    lulus_statistika: boolean;
    ambil_metopel: boolean;
}

interface ApprovalLog {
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
    nama_perusahaan: string;
    alamat_perusahaan: string;
    rencana_topik: string;
    rencana_tgl_mulai: string;
    rencana_tgl_selesai: string;
    contact_person: string;
    pembimbing_id: number | null;
    pembimbing_name: string;
    is_dosen_wali: boolean;
    is_dosen_pembimbing: boolean;
    status_diterima_perusahaan?: string | null;
    tanggal_lapor?: string | null;
    tanggal_mulai_aktual?: string | null;
    tanggal_selesai_aktual?: string | null;
    bukti_balasan_perusahaan?: string | null;
    status: string;
    status_label: string;
    created_at: string;
    dosen_wali_approval: ApprovalLog | null;
    koordinator_approval: ApprovalLog | null;
    pembimbing_approval: ApprovalLog | null;
}

interface Stats {
    total: number;
    pending_wali: number;
    pending_pembimbing: number;
    verified: number;
}

const props = defineProps<{
    applications?: KpApplication[];
    stats?: Stats;
}>();

const applicationsList = computed<KpApplication[]>(() => props.applications || []);
const activeTab = ref<'pending_wali' | 'pending_pembimbing' | 'verified' | 'all'>('pending_wali');
const searchQuery = ref('');

const selectedApp = ref<KpApplication | null>(null);
const isModalOpen = ref(false);

const verifyForm = useForm({
    status: 'DISETUJUI' as 'DISETUJUI' | 'DITOLAK',
    catatan: '',
    is_pembimbing: false,
});

const filteredApplications = computed(() => {
    return applicationsList.value.filter((app) => {
        let matchesTab = true;

        if (activeTab.value === 'pending_wali') {
            matchesTab = app.is_dosen_wali && app.status === 'MENUNGGU_DOSEN_WALI';
        } else if (activeTab.value === 'pending_pembimbing') {
            matchesTab = app.is_dosen_pembimbing && app.status === 'MENUNGGU_DOSEN_PEMBIMBING';
        } else if (activeTab.value === 'verified') {
            matchesTab = app.status !== 'MENUNGGU_DOSEN_WALI' && app.status !== 'MENUNGGU_DOSEN_PEMBIMBING';
        }

        const q = searchQuery.value.toLowerCase().trim();
        const matchesSearch =
            !q ||
            app.mahasiswa_name.toLowerCase().includes(q) ||
            app.npp_nim.toLowerCase().includes(q) ||
            app.nama_perusahaan.toLowerCase().includes(q) ||
            app.rencana_topik.toLowerCase().includes(q);

        return matchesTab && matchesSearch;
    });
});

function quickApproveKp(app: KpApplication) {
    router.post(
        `/dosen/verifikasi-kp/${app.id}`,
        {
            status: 'DISETUJUI',
            catatan: 'Disetujui',
            is_pembimbing: app.pembimbing_id === app.dosen_wali_id,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(`Pengajuan KP ${app.mahasiswa_name} berhasil disetujui!`);
            },
            onError: () => {
                toast.error('Gagal menyimpan verifikasi.');
            },
        }
    );
}

function openVerifyModal(app: KpApplication) {
    selectedApp.value = app;

    if (app.status === 'MENUNGGU_DOSEN_PEMBIMBING') {
        verifyForm.status = app.pembimbing_approval?.status === 'DITOLAK' ? 'DITOLAK' : 'DISETUJUI';
        verifyForm.catatan = app.pembimbing_approval?.catatan || '';
        verifyForm.is_pembimbing = false;
    } else {
        verifyForm.status = app.dosen_wali_approval?.status === 'DITOLAK' ? 'DITOLAK' : 'DISETUJUI';
        verifyForm.catatan = app.dosen_wali_approval?.catatan || '';
        verifyForm.is_pembimbing = app.pembimbing_id === app.dosen_wali_id;
    }

    isModalOpen.value = true;
}

function closeModal() {
    isModalOpen.value = false;
    selectedApp.value = null;
    verifyForm.reset();
}

function submitVerification() {
    if (!selectedApp.value) return;

    verifyForm.post(`/dosen/verifikasi-kp/${selectedApp.value.id}`, {
        onSuccess: () => {
            closeModal();
            toast.success('Verifikasi pengajuan KP berhasil disimpan!');
        },
        onError: () => {
            toast.error('Gagal menyimpan verifikasi.');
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
            return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
        case 'DITOLAK':
            return 'bg-destructive/10 text-destructive border-destructive/20';
        case 'MENUNGGU_KOORDINATOR':
        case 'MENUNGGU_DOSEN_PEMBIMBING':
        case 'MENUNGGU_SEKERTARIAT':
        case 'ONPROCESS':
            return 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20';
        default:
            return 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20';
    }
}

defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    { title: 'Verifikasi KP Dosen', href: '/dosen/verifikasi-kp' },
                ],
            },
            () => page,
        ),
});
</script>

<template>
    <Head title="Verifikasi KP Dosen" />

    <div class="flex flex-col gap-4 p-4 mx-auto w-full">
        <!-- Compact Simple Header -->
        <div class="flex items-center justify-between bg-card p-3.5 rounded-lg border shadow-2xs">
            <div class="flex items-center gap-2.5">
                <div class="p-2 bg-primary/10 text-primary rounded-lg shrink-0">
                    <FileCheck class="w-4 h-4" />
                </div>
                <h1 class="text-base font-bold text-gray-900 dark:text-gray-100">
                    Verifikasi KP Dosen (Wali & Pembimbing)
                </h1>
            </div>

            <div class="flex items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-600 font-semibold border border-amber-500/20">
                    Wali: {{ stats?.pending_wali || 0 }}
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-blue-500/10 text-blue-600 font-semibold border border-blue-500/20">
                    Pembimbing: {{ stats?.pending_pembimbing || 0 }}
                </span>
            </div>
        </div>

        <!-- Filter Bar & Search -->
        <div class="bg-card border rounded-lg p-2.5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1 bg-muted/60 p-1 rounded-lg">
                <button
                    @click="activeTab = 'pending_wali'"
                    :class="[
                        'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer flex items-center gap-1',
                        activeTab === 'pending_wali' ? 'bg-background text-amber-600 font-bold shadow-2xs' : 'text-muted-foreground'
                    ]"
                >
                    <Clock class="w-3 h-3" />
                    <span>Wali Pending ({{ stats?.pending_wali || 0 }})</span>
                </button>

                <button
                    @click="activeTab = 'pending_pembimbing'"
                    :class="[
                        'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer flex items-center gap-1',
                        activeTab === 'pending_pembimbing' ? 'bg-background text-blue-600 font-bold shadow-2xs' : 'text-muted-foreground'
                    ]"
                >
                    <UserCheck class="w-3 h-3" />
                    <span>Pembimbing Pending ({{ stats?.pending_pembimbing || 0 }})</span>
                </button>

                <button
                    @click="activeTab = 'verified'"
                    :class="[
                        'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer',
                        activeTab === 'verified' ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground'
                    ]"
                >
                    Riwayat ({{ stats?.verified || 0 }})
                </button>

                <button
                    @click="activeTab = 'all'"
                    :class="[
                        'px-3 py-1 text-xs font-semibold rounded-md transition-all cursor-pointer',
                        activeTab === 'all' ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground'
                    ]"
                >
                    Semua ({{ stats?.total || 0 }})
                </button>
            </div>

            <div class="relative w-full md:w-56">
                <Search class="w-3.5 h-3.5 absolute left-2 top-2 text-muted-foreground" />
                <Input v-model="searchQuery" placeholder="Cari..." class="h-7 text-xs pl-8 rounded-lg" />
            </div>
        </div>

        <!-- Empty State -->
        <div v-if="filteredApplications.length === 0" class="p-8 text-center border border-dashed rounded-lg bg-card text-xs text-muted-foreground">
            Tidak ada pengajuan KP pada kategori ini.
        </div>

        <!-- Application Cards Grid -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            <div
                v-for="app in filteredApplications"
                :key="app.id"
                class="rounded-lg border bg-card text-card-foreground shadow-2xs p-4 flex flex-col justify-between gap-3 hover:border-primary/40 transition-colors"
            >
                <div class="space-y-2.5">
                    <!-- Top Header -->
                    <div class="flex items-center justify-between gap-2 border-b pb-2">
                        <div>
                            <h3 class="text-xs font-bold text-gray-900 dark:text-gray-100">
                                {{ app.mahasiswa_name }} <span class="font-normal text-muted-foreground font-mono text-[10px]">({{ app.npp_nim }})</span>
                            </h3>
                        </div>

                        <span
                            :class="[
                                'inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border shrink-0',
                                getStatusBadgeClass(app.status)
                            ]"
                        >
                            {{ app.status_label }}
                        </span>
                    </div>

                    <!-- Role & Academic Info Badges -->
                    <div class="flex items-center justify-between gap-2 text-[10px]">
                        <span v-if="app.is_dosen_wali" class="px-1.5 py-0.5 rounded bg-amber-500/10 text-amber-700 dark:text-amber-300 font-bold border border-amber-500/20">
                            Role: Wali
                        </span>
                        <span v-if="app.is_dosen_pembimbing" class="px-1.5 py-0.5 rounded bg-blue-500/10 text-blue-700 dark:text-blue-300 font-bold border border-blue-500/20">
                            Role: Pembimbing
                        </span>
                        <span class="text-muted-foreground font-mono">
                            Sem {{ app.academic_info.semester }} | IPK {{ app.academic_info.ipk }}
                        </span>
                    </div>

                    <!-- Proposal Details -->
                    <div class="space-y-1.5 text-xs">
                        <div class="bg-muted/30 p-2 rounded border">
                            <span class="text-[10px] font-bold uppercase text-muted-foreground block">Topik KP:</span>
                            <p class="font-semibold text-gray-900 dark:text-gray-100 text-xs leading-snug">
                                {{ app.rencana_topik }}
                            </p>
                        </div>

                        <div class="text-[11px] space-y-0.5 text-muted-foreground">
                            <p><strong class="text-foreground">Perusahaan:</strong> {{ app.nama_perusahaan }}</p>
                            <p><strong class="text-foreground">Rencana:</strong> {{ app.rencana_tgl_mulai }} - {{ app.rencana_tgl_selesai }}</p>
                        </div>
                    </div>
                </div>

                <!-- Action Button Bar -->
                <div class="pt-2 border-t flex items-center justify-between gap-2 text-xs">
                    <span class="text-muted-foreground text-[10px] font-mono">{{ app.created_at }}</span>

                    <div class="flex items-center gap-1.5">
                        <template v-if="(app.is_dosen_pembimbing && app.status === 'MENUNGGU_DOSEN_PEMBIMBING') || (app.is_dosen_wali && app.status === 'MENUNGGU_DOSEN_WALI')">
                            <!-- 1-CLICK QUICK SETUJUI -->
                            <Button
                                size="sm"
                                @click="quickApproveKp(app)"
                                class="h-7 px-2.5 text-[11px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white flex items-center gap-1 cursor-pointer"
                            >
                                <Check class="w-3.5 h-3.5" />
                                <span>Quick Setujui</span>
                            </Button>

                            <Button
                                size="sm"
                                variant="outline"
                                @click="openVerifyModal(app)"
                                class="h-7 px-2 text-[11px] font-semibold cursor-pointer"
                            >
                                Catatan / Tolak
                            </Button>
                        </template>

                        <span v-else class="text-[10px] font-semibold text-muted-foreground italic">
                            Telah diproses
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Verification Form Modal -->
        <Dialog :open="isModalOpen" @update:open="isModalOpen = $event">
            <DialogContent class="sm:max-w-[400px] p-4 rounded-lg">
                <DialogHeader>
                    <DialogTitle class="text-sm font-bold">Verifikasi: {{ selectedApp?.mahasiswa_name }}</DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitVerification" class="space-y-3 py-1">
                    <div class="space-y-1">
                        <Label class="text-xs font-semibold">Keputusan</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="verifyForm.status = 'DISETUJUI'"
                                class="p-2 rounded-lg border text-xs font-bold flex items-center justify-center gap-1 cursor-pointer"
                                :class="verifyForm.status === 'DISETUJUI' ? 'bg-emerald-500/15 border-emerald-500 text-emerald-700 dark:text-emerald-300' : 'bg-background'"
                            >
                                <CheckCircle2 class="w-3.5 h-3.5 text-emerald-600" />
                                <span>Setujui</span>
                            </button>

                            <button
                                type="button"
                                @click="verifyForm.status = 'DITOLAK'"
                                class="p-2 rounded-lg border text-xs font-bold flex items-center justify-center gap-1 cursor-pointer"
                                :class="verifyForm.status === 'DITOLAK' ? 'bg-destructive/15 border-destructive text-destructive' : 'bg-background'"
                            >
                                <XCircle class="w-3.5 h-3.5 text-destructive" />
                                <span>Tolak</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="selectedApp?.status === 'MENUNGGU_DOSEN_WALI' && verifyForm.status === 'DISETUJUI'" class="p-2.5 bg-muted/40 border rounded-lg">
                        <label class="flex items-center gap-2 cursor-pointer text-xs">
                            <input type="checkbox" v-model="verifyForm.is_pembimbing" class="rounded text-primary h-3.5 w-3.5" />
                            <span class="font-semibold">Sekaligus Menjadi Dosen Pembimbing KP</span>
                        </label>
                    </div>

                    <div class="space-y-1">
                        <Label for="catatan" class="text-xs font-semibold">Catatan</Label>
                        <textarea
                            id="catatan"
                            v-model="verifyForm.catatan"
                            rows="2"
                            placeholder="Catatan..."
                            class="w-full p-2 text-xs rounded border border-input bg-background"
                        ></textarea>
                    </div>

                    <DialogFooter class="pt-2 border-t">
                        <Button type="button" variant="outline" size="sm" @click="closeModal" class="h-8 text-xs">Batal</Button>
                        <Button type="submit" size="sm" :disabled="verifyForm.processing" class="h-8 text-xs font-semibold">Simpan Verifikasi</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
