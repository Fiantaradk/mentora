<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Calendar, CheckCircle2, Info, Save } from '@lucide/vue';
import { watch } from 'vue';
import { toast } from 'vue-sonner';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

interface PeriodeOption {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active: boolean;
    label: string;
}

interface KoordinatorPeriodeContext {
    selected: number | 'all' | null;
    selected_label: string;
    is_all: boolean;
    is_system_active: boolean;
    system_active_id: number | null;
    options: PeriodeOption[];
}

const props = defineProps<{
    koordinator_periode: KoordinatorPeriodeContext;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Periode Koordinator',
                href: '/settings/koordinator-periode',
            },
        ],
    },
});

const form = useForm<{
    periode_id: number | 'all' | '';
}>({
    periode_id: props.koordinator_periode.selected ?? 'all',
});

watch(
    () => props.koordinator_periode.selected,
    (next) => {
        if (next !== null && next !== undefined) {
            form.periode_id = next;
        }
    },
);

function submitPeriode() {
    form.post('/koordinator/switch-periode', {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Periode kerja Koordinator berhasil diperbarui.');
        },
        onError: () => {
            toast.error('Gagal menyimpan pengaturan periode Koordinator.');
        },
    });
}
</script>

<template>
    <Head title="Pengaturan Periode Koordinator" />

    <h1 class="sr-only">Pengaturan Periode Koordinator</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Periode Kerja Koordinator"
            description="Pilih periode akademik yang ditampilkan di seluruh menu Koordinator (verifikasi pengajuan KP/MBKM, kelas, uji kelayakan, ujian, rekap nilai, dan dokumen final)."
        />

        <div class="flex items-start gap-2.5 rounded-lg border border-blue-500/30 bg-blue-500/5 p-3.5 text-xs text-muted-foreground">
            <Info class="mt-0.5 h-4 w-4 shrink-0 text-blue-600 dark:text-blue-400" aria-hidden="true" />
            <p class="leading-relaxed">
                Jika terdapat kelompok atau mahasiswa dari periode sebelumnya yang belum menyelesaikan tahapan bimbingan atau ujian, Anda dapat memilih periode sebelumnya atau memilih
                <strong class="text-foreground">Semua Periode</strong> tanpa mengubah periode aktif sistem bagi mahasiswa.
            </p>
        </div>

        <form action="/koordinator/switch-periode" method="POST" @submit.prevent="submitPeriode" class="space-y-5">
            <fieldset class="space-y-2.5">
                <legend class="text-xs font-semibold text-foreground flex items-center gap-1.5 mb-2">
                    <Calendar class="h-4 w-4 text-primary" aria-hidden="true" />
                    <span>Pilih Periode Akademik</span>
                </legend>

                <label
                    for="periode-all"
                    class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border p-3.5 text-xs transition-colors"
                    :class="form.periode_id === 'all' ? 'border-primary bg-primary/5' : 'border-border hover:bg-muted/40'"
                >
                    <span class="flex items-center gap-3">
                        <input
                            id="periode-all"
                            v-model="form.periode_id"
                            type="radio"
                            name="periode_id"
                            value="all"
                            class="h-4 w-4 accent-primary"
                        />
                        <span>
                            <span class="block font-semibold text-foreground">Semua Periode</span>
                            <span class="block text-[11px] text-muted-foreground">
                                Menampilkan seluruh data dari periode aktif maupun periode sebelumnya.
                            </span>
                        </span>
                    </span>
                    <CheckCircle2 v-if="form.periode_id === 'all'" class="h-4 w-4 shrink-0 text-primary" aria-hidden="true" />
                </label>

                <label
                    v-for="period in props.koordinator_periode.options"
                    :key="period.id"
                    :for="`periode-${period.id}`"
                    class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border p-3.5 text-xs transition-colors"
                    :class="form.periode_id === period.id ? 'border-primary bg-primary/5' : 'border-border hover:bg-muted/40'"
                >
                    <span class="flex items-center gap-3">
                        <input
                            :id="`periode-${period.id}`"
                            v-model="form.periode_id"
                            type="radio"
                            name="periode_id"
                            :value="period.id"
                            class="h-4 w-4 accent-primary"
                        />
                        <span>
                            <span class="flex flex-wrap items-center gap-2 font-semibold text-foreground">
                                <span>{{ period.label }}</span>
                                <Badge
                                    v-if="period.is_active"
                                    variant="outline"
                                    class="border-emerald-500/40 bg-emerald-500/10 text-[10px] text-emerald-700 dark:text-emerald-300"
                                >
                                    Aktif Sistem
                                </Badge>
                            </span>
                            <span class="block text-[11px] text-muted-foreground">
                                {{ period.is_active ? 'Periode akademik aktif sistem saat ini.' : 'Periode akademik sebelumnya / arsip berjalan.' }}
                            </span>
                        </span>
                    </span>
                    <CheckCircle2 v-if="form.periode_id === period.id" class="h-4 w-4 shrink-0 text-primary" aria-hidden="true" />
                </label>

                <p v-if="form.errors.periode_id" class="text-xs font-medium text-destructive">
                    {{ form.errors.periode_id }}
                </p>
            </fieldset>

            <div class="flex items-center gap-3">
                <Button type="submit" :disabled="form.processing" class="gap-2 cursor-pointer text-xs font-semibold">
                    <Save class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Periode Kerja' }}</span>
                </Button>
                <span class="text-xs text-muted-foreground">
                    Saat ini aktif: <strong class="text-foreground">{{ props.koordinator_periode.selected_label }}</strong>
                </span>
            </div>
        </form>
    </div>
</template>

