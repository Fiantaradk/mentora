<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Users, ArrowRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface KelasDosenItem {
    id: number;
    matakuliah_kode: string;
    matakuliah_nama: string;
    periode: string;
    koordinator: string;
    tipe_kelas: string;
    total_peserta: number;
    total_kelompok: number;
    total_mahasiswa_berkelompok: number;
}

const props = defineProps<{
    kelas_list?: KelasDosenItem[];
}>();

// Filter so only Group classes are shown
const kelasList = computed<KelasDosenItem[]>(() => {
    return (props.kelas_list || []).filter(item => item.tipe_kelas === 'Grup');
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kelompok Kelas',
                href: '/dosen/kelompok',
            },
        ],
    },
});

const totalKelas = computed(() => kelasList.value.length);
const totalKelompok = computed(() => kelasList.value.reduce((sum, item) => sum + item.total_kelompok, 0));
const totalPeserta = computed(() => kelasList.value.reduce((sum, item) => sum + item.total_peserta, 0));
const totalBerkelompok = computed(() => kelasList.value.reduce((sum, item) => sum + (item.total_mahasiswa_berkelompok || 0), 0));
</script>

<template>

    <Head title="Kelompok Kelas - Dosen" />

    <div class="flex flex-col gap-4 p-4 mx-auto w-full">
        <!-- Compact Simple Header -->
        <div class="flex items-center justify-between bg-card p-3.5 rounded-lg border border-border/70 shadow-xs">
            <div>
                <h1 class="text-base font-bold tracking-tight text-foreground flex items-center gap-2">
                    <Users class="w-4 h-4 text-primary" />
                    Kelompok Kelas Saya (Grup)
                </h1>
            </div>
            <span class="text-xs text-muted-foreground font-semibold">
                {{ totalKelas }} Kelas Ampuan
            </span>
        </div>

        <!-- Class Cards Grid -->
        <div class="space-y-3">
            <div v-if="kelasList.length === 0"
                class="bg-card rounded-xl border border-dashed p-8 text-center text-muted-foreground text-xs">
                Belum ada kelas bertipe Grup yang dialokasikan untuk Anda.
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div v-for="item in kelasList" :key="item.id"
                    class="bg-card border border-border/70 rounded-xl p-4 shadow-xs hover:border-primary/40 transition-colors flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="px-2 py-0.5 text-[11px] font-bold rounded bg-primary/10 text-primary font-mono">
                                {{ item.matakuliah_kode }}
                            </span>
                        </div>

                        <div>
                            <h3 class="text-sm font-bold text-foreground">
                                {{ item.matakuliah_nama }}
                            </h3>
                            <p class="text-[11px] text-muted-foreground mt-0.5">
                                Periode: <strong class="text-foreground font-semibold">{{ item.periode }}</strong>
                            </p>
                        </div>

                        <!-- Progress Bar & Stats -->
                        <div class="bg-muted/40 p-2.5 rounded-lg border border-border/60 text-xs space-y-1.5">
                            <div class="flex items-center justify-between text-[11px] font-semibold">
                                <span class="text-muted-foreground">Progress</span>
                                <span class="text-primary font-bold">
                                    {{ item.total_mahasiswa_berkelompok || 0 }} / {{ item.total_peserta }} Mhs
                                </span>
                            </div>
                            <div class="w-full bg-secondary rounded-full h-1.5 overflow-hidden">
                                <div class="bg-primary h-1.5 rounded-full transition-all duration-300" :style="{
                                    width: item.total_peserta > 0
                                        ? `${Math.min(100, Math.round(((item.total_mahasiswa_berkelompok || 0) / item.total_peserta) * 100))}%`
                                        : '0%'
                                }"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 pt-2 border-t">
                        <Link :href="`/dosen/kelompok/${item.id}`" class="w-full block">
                            <Button size="sm"
                                class="w-full h-8 text-xs font-semibold flex items-center justify-center gap-1.5">
                                <span>Kelola Kelompok</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Button>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
