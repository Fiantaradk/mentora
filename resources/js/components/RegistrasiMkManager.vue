<script setup lang="ts">
/**
 * ==============================================================================
 * KOMPONEN REGISTRASI MATA KULIAH (REGISTRASI MK MANAGER)
 * ==============================================================================
 * Komponen ini digunakan di form Create & Edit User (Role Mahasiswa) untuk 
 * menambahkan, melihat, dan menghapus mata kuliah yang diregistrasikan.
 */

import { ref } from 'vue';
import { BookOpen, Plus, Trash2, AlertCircle } from '@lucide/vue';

export interface MatakuliahOption {
    id: number;
    kode: string;
    nama: string;
}

export interface PeriodeOption {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active?: boolean;
}

export interface RegistrasiMkItem {
    id?: number;
    matakuliah_id: number;
    periode_id: number;
}

const props = defineProps<{
    registrasiMk: RegistrasiMkItem[];
    matakuliah?: MatakuliahOption[];
    periode?: PeriodeOption[];
}>();

const selectedMatakuliahId = ref<number | ''>('');
const selectedPeriodeId = ref<number | ''>('');
const errorMessage = ref<string>('');

/** Menambahkan entri mata kuliah ke daftar registrasi */
const addRegistrasi = () => {
    errorMessage.value = '';

    if (!selectedMatakuliahId.value || !selectedPeriodeId.value) {
        errorMessage.value = 'Silakan pilih Mata Kuliah dan Periode Akademik terlebih dahulu.';
        return;
    }

    const mkId = Number(selectedMatakuliahId.value);
    const pId = Number(selectedPeriodeId.value);

    // Cek duplikasi registrasi mata kuliah pada periode yang sama
    const isDuplicate = props.registrasiMk.some(
        (item) => item.matakuliah_id === mkId && item.periode_id === pId
    );

    if (isDuplicate) {
        errorMessage.value = 'Mata kuliah ini sudah ditambahkan pada periode akademik yang dipilih.';
        return;
    }

    props.registrasiMk.push({
        matakuliah_id: mkId,
        periode_id: pId,
    });

    selectedMatakuliahId.value = '';
    selectedPeriodeId.value = '';
};

/** Menghapus entri registrasi dari daftar */
const removeRegistrasi = (index: number) => {
    props.registrasiMk.splice(index, 1);
};

/** Helper untuk mendapatkan detail nama mata kuliah */
const getMkDetail = (mkId: number) => {
    return props.matakuliah?.find((m) => m.id === mkId);
};

/** Helper untuk mendapatkan detail periode akademik */
const getPeriodeDetail = (pId: number) => {
    return props.periode?.find((p) => p.id === pId);
};
</script>

<template>
    <div class="space-y-4 border-t pt-4">
        <h4 class="flex items-center gap-2 text-sm font-semibold text-foreground border-b pb-2 md:col-span-2">
            <BookOpen class="h-5 w-5 text-primary" />
            Registrasi Mata Kuliah Mahasiswa
        </h4>
        <!-- Form Pemilihan MK & Periode -->
        <div class="rounded-lg border bg-muted/30 p-4 space-y-3">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-5 items-end">
                <!-- Select Mata Kuliah -->
                <div class="md:col-span-2">
                    <label for="reg_matakuliah" class="block text-xs font-medium text-foreground mb-1">
                        Pilih Mata Kuliah *
                    </label>
                    <select
                        id="reg_matakuliah"
                        v-model="selectedMatakuliahId"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none text-foreground"
                    >
                        <option value="">-- Pilih Mata Kuliah --</option>
                        <option v-for="mk in matakuliah" :key="mk.id" :value="mk.id">
                            [{{ mk.kode }}] {{ mk.nama }}
                        </option>
                    </select>
                </div>

                <!-- Select Periode Akademik -->
                <div class="md:col-span-2">
                    <label for="reg_periode" class="block text-xs font-medium text-foreground mb-1">
                        Pilih Periode Akademik *
                    </label>
                    <select
                        id="reg_periode"
                        v-model="selectedPeriodeId"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none text-foreground"
                    >
                        <option value="">-- Pilih Periode Akademik --</option>
                        <option v-for="p in periode" :key="p.id" :value="p.id">
                            {{ p.tahun_ajaran }} - {{ p.semester }} {{ p.is_active ? '(Aktif)' : '' }}
                        </option>
                    </select>
                </div>

                <!-- Tombol Tambah -->
                <div class="md:col-span-1">
                    <button
                        type="button"
                        @click="addRegistrasi"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 transition-colors shadow-xs"
                    >
                        <Plus class="h-4 w-4" />
                        Tambah
                    </button>
                </div>
            </div>

            <!-- Pesan Error Input -->
            <div v-if="errorMessage" class="flex items-center gap-1.5 text-xs text-red-500 font-medium">
                <AlertCircle class="h-4 w-4" />
                <span>{{ errorMessage }}</span>
            </div>
        </div>

        <!-- Tabel Daftar Registrasi Mata Kuliah -->
        <div class="overflow-x-auto rounded-lg border">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted text-xs font-medium text-muted-foreground uppercase border-b">
                    <tr>
                        <th class="px-4 py-2.5 w-12 text-center">#</th>
                        <th class="px-4 py-2.5">Kode MK</th>
                        <th class="px-4 py-2.5">Nama Mata Kuliah</th>
                        <th class="px-4 py-2.5">Periode Akademik</th>
                        <th class="px-4 py-2.5 w-20 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-card">
                    <tr v-if="registrasiMk.length === 0">
                        <td colspan="5" class="px-4 py-6 text-center text-sm text-muted-foreground">
                            Belum ada mata kuliah yang diregistrasikan. Silakan pilih mata kuliah dan periode di atas.
                        </td>
                    </tr>
                    <tr v-for="(item, index) in registrasiMk" :key="index" class="hover:bg-muted/50 transition-colors">
                        <td class="px-4 py-2.5 text-center text-xs font-medium text-muted-foreground">
                            {{ index + 1 }}
                        </td>
                        <td class="px-4 py-2.5 font-mono text-xs font-semibold">
                            {{ getMkDetail(item.matakuliah_id)?.kode || '-' }}
                        </td>
                        <td class="px-4 py-2.5 font-medium">
                            {{ getMkDetail(item.matakuliah_id)?.nama || 'Mata Kuliah #' + item.matakuliah_id }}
                        </td>
                        <td class="px-4 py-2.5">
                            <span class="inline-flex items-center gap-1 text-xs">
                                {{ getPeriodeDetail(item.periode_id)?.tahun_ajaran || '' }} 
                                ({{ getPeriodeDetail(item.periode_id)?.semester || '' }})
                                <span 
                                    v-if="getPeriodeDetail(item.periode_id)?.is_active" 
                                    class="ml-1 rounded bg-green-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-green-600 dark:text-green-400 border border-green-500/20"
                                >
                                    Aktif
                                </span>
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <button
                                type="button"
                                @click="removeRegistrasi(index)"
                                class="inline-flex items-center justify-center rounded p-1.5 text-red-500 hover:bg-red-500/10 transition-colors"
                                title="Hapus Registrasi"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
