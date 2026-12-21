<script setup lang="ts">
/**
 * ==============================================================================
 * MODUL MANAJEMEN USER - HALAMAN EDIT USER (EDIT)
 * ==============================================================================
 * File ini menangani form pengubahan data pengguna yang sudah ada, termasuk update role,
 * informasi mahasiswa, informasi akademik, serta pembaruan/preview tanda tangan digital.
 */

// 1. IMPORT DEPENDENSI TERKAIT INERTIA & VUE
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

// 2. IMPORT ICON & LAYOUT
import { ArrowLeft, Save, User, GraduationCap, FileCheck, KeyRound, Shield } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { User as UserType } from '@/types';
import RegistrasiMkManager, { type MatakuliahOption, type PeriodeOption, type RegistrasiMkItem } from '@/components/RegistrasiMkManager.vue';

// ==============================================================================
// 3. TIPE DATA & PROPS
// ==============================================================================

/** Interface pilihan role dari backend */
interface RoleOption {
    id: number;
    name: string;
}

/** Interface pilihan dosen pembimbing dari backend */
interface DosenOption {
    id: number;
    name: string;
    npp_nim?: string | null;
}

/** Props dikirim dari UserController@edit (termasuk objek user yang diedit) */
const props = defineProps<{
    roles?: RoleOption[];
    dosen?: DosenOption[];
    matakuliah?: MatakuliahOption[];
    periode?: PeriodeOption[];
    user: UserType;
}>();

// ==============================================================================
// 4. INERTIA FORM STATE (PRE-FILLED DATA USER)
// ==============================================================================
const form = useForm({
    name: props.user?.name || '',
    npp_nim: (props.user as any)?.npp_nim || '',
    phone: (props.user as any)?.phone || '',
    email: props.user?.email || '',
    password: '',
    password_confirmation: '',
    role_ids: (props.user as any)?.roles ? (props.user as any).roles.map((r: any) => r.id) : [],
    pembimbing_id: (props.user as any)?.mahasiswa?.pembimbing_id || '',
    tempat_lahir: (props.user as any)?.mahasiswa?.tempat_lahir || '',
    tanggal_lahir: (props.user as any)?.mahasiswa?.tanggal_lahir || '',
    semester: (props.user as any)?.mahasiswa?.academic_info?.semester || '',
    sks: (props.user as any)?.mahasiswa?.academic_info?.sks || '',
    ipk: (props.user as any)?.mahasiswa?.academic_info?.ipk || '',
    lulus_statistika: Boolean((props.user as any)?.mahasiswa?.academic_info?.lulus_statistika),
    ambil_metopel: Boolean((props.user as any)?.mahasiswa?.academic_info?.ambil_metopel),
    ambil_ppt_2: Boolean((props.user as any)?.mahasiswa?.academic_info?.ambil_ppt_2),
    signature: null as File | null,
    registrasi_mk: (props.user as any)?.registrasi_mk
        ? (props.user as any).registrasi_mk.map((item: any) => ({
            id: item.id,
            matakuliah_id: item.matakuliah_id,
            periode_id: item.periode_id,
        }))
        : [] as RegistrasiMkItem[],
});

// ==============================================================================
// 5. PREVIEW TANDA TANGAN DIGITAL (FILE INPUT)
// ==============================================================================

/** URL sementara untuk preview gambar tanda tangan baru */
const previewUrl = ref<string | null>(null);

/** Handler saat user memilih file tanda tangan baru */
const handleFileChange = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        const file = target.files[0];
        form.signature = file;
        previewUrl.value = URL.createObjectURL(file);
    }
};

// ==============================================================================
// 6. COMPUTED HELPERS UNTUK FORM KONDISIONAL
// ==============================================================================

/** List role yang dipilih */
const selectedRolesList = computed(() => {
    if (!props.roles) return [];
    return props.roles.filter((r) => form.role_ids.includes(r.id));
});

/** Mengecek apakah role 'Mahasiswa' dipilih */
const isMahasiswaSelected = computed(() => {
    return selectedRolesList.value.some(
        (r) => r.name.toLowerCase() === 'mahasiswa',
    );
});

/** Mengecek apakah role selain 'Mahasiswa' (Dosen/Admin) dipilih */
const isNonMahasiswaSelected = computed(() => {
    return selectedRolesList.value.some(
        (r) => r.name.toLowerCase() !== 'mahasiswa',
    );
});

// ==============================================================================
// 7. FUNGSI UTAMA (TOGGLE ROLE & SUBMIT UPDATE)
// ==============================================================================

/** Memilih atau membatalkan pilihan role */
const toggleRole = (roleId: number) => {
    const index = form.role_ids.indexOf(roleId);
    if (index > -1) {
        form.role_ids.splice(index, 1);
    } else {
        form.role_ids.push(roleId);
    }
};

/** Mengirim data pembaruan user ke UserController@update */
const submit = () => {
    form.put(`/user/${props.user.id}`);
};

// ==============================================================================
// 8. OPSI LAYOUT BREADCRUMBS
// ==============================================================================
defineOptions({
    layout: (h: any, page: any) =>
        h(
            AppLayout,
            {
                breadcrumbs: [
                    {
                        title: 'Users',
                        href: '/user',
                    },
                    {
                        title: 'Edit User ' + (page.props.user?.npp_nim || page.props.user?.name || '...'),
                        href: `/user/${page.props.user?.id ?? ''}/edit`,
                    },
                ],
            },
            () => page,
        ),
});
</script>

<template>

    <Head :title="'Edit User ' + (user.npp_nim || user.name)" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6  mx-auto w-full">
        <!-- Header Section -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h4 class="text-md font-semibold tracking-tight text-foreground">
                    Edit User {{ props.user.npp_nim }}
                </h4>
            </div>
            <div>
                <Button as-child variant="default" class="gap-2 bg-outline-primary">
                    <Link href="/user" class="text-sm gap-2 flex items-center">
                        <ArrowLeft class="h-4 w-4" />
                        Kembali
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Form Card Container -->
        <div class="rounded-xl border bg-card p-4 text-card-foreground shadow-xs md:p-6">
            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <!-- Section 1: Informasi Utama -->
                <div class="space-y-4">
                    <h4 class="flex items-center gap-2 text-sm text-sm font-semibold text-foreground border-b pb-2">
                        <User class="h-5 w-5 text-primary" />
                        Informasi Utama User
                    </h4>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <!-- Nama User -->
                        <div>
                            <label for="name" class="block text-sm font-medium mb-1">Nama Lengkap *</label>
                            <input type="text" id="name" v-model="form.name"
                                class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                :class="{ 'border-red-500': form.errors.name }" placeholder="Masukkan nama lengkap" />
                            <div v-if="form.errors.name" class="text-xs text-red-500 mt-1">
                                {{ form.errors.name }}
                            </div>
                        </div>

                        <!-- NPP / NIM -->
                        <div>
                            <label for="npp_nim" class="block text-sm font-medium mb-1">NPP / NIM</label>
                            <input type="text" id="npp_nim" v-model="form.npp_nim"
                                class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                :class="{ 'border-red-500': form.errors.npp_nim }"
                                placeholder="Masukkan NPP atau NIM" />
                            <div v-if="form.errors.npp_nim" class="text-xs text-red-500 mt-1">
                                {{ form.errors.npp_nim }}
                            </div>
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-sm font-medium mb-1">Email *</label>
                            <input type="email" id="email" v-model="form.email"
                                class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                :class="{ 'border-red-500': form.errors.email }" placeholder="contoh@domain.com" />
                            <div v-if="form.errors.email" class="text-xs text-red-500 mt-1">
                                {{ form.errors.email }}
                            </div>
                        </div>

                        <!-- No Telepon -->
                        <div>
                            <label for="phone" class="block text-sm font-medium mb-1">No. Telepon / WA</label>
                            <input type="text" id="phone" v-model="form.phone"
                                class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                :class="{ 'border-red-500': form.errors.phone }" placeholder="08xxxxxxxxxx" />
                            <div v-if="form.errors.phone" class="text-xs text-red-500 mt-1">
                                {{ form.errors.phone }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Multi Role Checkboxes -->
                <div class="space-y-4 border-t pt-4">
                    <h4 class="flex items-center gap-2 text-sm font-semibold text-foreground border-b pb-2">
                        <Shield class="h-5 w-5 text-primary" />
                        Pilih Role / Peran User * (Bisa Pilih Lebih dari 1)
                    </h4>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-5">
                        <div v-for="role in roles" :key="role.id" @click="toggleRole(role.id)"
                            class="flex cursor-pointer items-center justify-between rounded-lg border p-3 transition-all hover:border-primary/50"
                            :class="form.role_ids.includes(role.id)
                                ? 'border-primary bg-primary/5 shadow-xs font-semibold text-primary'
                                : 'border-border bg-card text-muted-foreground'
                                ">
                            <span class="text-sm">{{ role.name }}</span>
                            <input type="checkbox" :checked="form.role_ids.includes(role.id)"
                                class="h-4 w-4 rounded border-border text-primary focus:ring-primary" @click.stop
                                @change="toggleRole(role.id)" />
                        </div>
                    </div>
                    <div v-if="form.errors.role_ids" class="text-xs text-red-500 mt-1">
                        {{ form.errors.role_ids }}
                    </div>
                </div>

                <!-- Section 2: Password -->
                <div class="space-y-4 border-t pt-4">
                    <h4 class="flex items-center gap-2 text-sm font-semibold text-foreground border-b pb-2">
                        <KeyRound class="h-5 w-5 text-primary" />
                        Keamanan & Password
                    </h4>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label for="password" class="block text-sm font-medium mb-1">Password Baru
                                (Opsional)</label>
                            <input type="password" id="password" v-model="form.password"
                                class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                :class="{ 'border-red-500': form.errors.password }"
                                placeholder="Kosongkan jika tidak ingin mengubah" />
                            <div v-if="form.errors.password" class="text-xs text-red-500 mt-1">
                                {{ form.errors.password }}
                            </div>
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium mb-1">Konfirmasi
                                Password Baru</label>
                            <input type="password" id="password_confirmation" v-model="form.password_confirmation"
                                class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                :class="{ 'border-red-500': form.errors.password_confirmation }"
                                placeholder="Kosongkan jika tidak ingin mengubah" />
                            <div v-if="form.errors.password_confirmation" class="text-xs text-red-500 mt-1">
                                {{ form.errors.password_confirmation }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Field Khusus Mahasiswa & Academic Info -->
                <div v-if="isMahasiswaSelected" class="space-y-4 border-t pt-4 gap-4">
                    <div>
                        <h4
                            class="flex items-center gap-2 text-sm font-semibold text-foreground border-b pb-2 md:col-span-2">
                            <GraduationCap class="h-5 w-5 text-primary" />
                            Data Mahasiswa & Akademik
                        </h4>

                        <div class="grid grid-cols-1 mt-3 gap-4 md:grid-cols-3">
                            <!-- Dosen Pembimbing -->
                            <div>
                                <label for="pembimbing_id" class="block text-sm font-medium mb-1">Dosen
                                    Pembimbing</label>
                                <select id="pembimbing_id" v-model="form.pembimbing_id"
                                    class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                    :class="{ 'border-red-500': form.errors.pembimbing_id }">
                                    <option value="">-- Pilih Dosen Pembimbing (Opsional) --</option>
                                    <option v-for="d in dosen" :key="d.id" :value="d.id">
                                        {{ d.name }} {{ d.npp_nim ? `(${d.npp_nim})` : '' }}
                                    </option>
                                </select>
                                <div v-if="form.errors.pembimbing_id" class="text-xs text-red-500 mt-1">
                                    {{ form.errors.pembimbing_id }}
                                </div>
                            </div>

                            <!-- Tempat Lahir -->
                            <div>
                                <label for="tempat_lahir" class="block text-sm font-medium mb-1">Tempat Lahir</label>
                                <input type="text" id="tempat_lahir" v-model="form.tempat_lahir"
                                    class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                    placeholder="Kota Kelahiran" />
                            </div>

                            <!-- Tanggal Lahir -->
                            <div>
                                <label for="tanggal_lahir" class="block text-sm font-medium mb-1">Tanggal Lahir</label>
                                <input type="date" id="tanggal_lahir" v-model="form.tanggal_lahir"
                                    class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground" />
                            </div>

                            <!-- Semester -->
                            <div>
                                <label for="semester" class="block text-sm font-medium mb-1">Semester</label>
                                <input type="number" id="semester" v-model="form.semester"
                                    class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                    placeholder="Contoh: 7" />
                            </div>

                            <!-- SKS -->
                            <div>
                                <label for="sks" class="block text-sm font-medium mb-1">SKS yang Ditempuh</label>
                                <input type="number" id="sks" v-model="form.sks"
                                    class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                    placeholder="Contoh: 140" />
                            </div>

                            <!-- IPK -->
                            <div>
                                <label for="ipk" class="block text-sm font-medium mb-1">IPK</label>
                                <input type="number" step="0.01" min="0" max="4" id="ipk" v-model="form.ipk"
                                    class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground"
                                    placeholder="Contoh: 3.75" />
                            </div>

                            <!-- Checkboxes Akademik -->
                            <div class="grid md:grid-cols-3 col-span-3">
                                <div>
                                    <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                                        <input type="checkbox" v-model="form.lulus_statistika"
                                            class="rounded border-border text-primary focus:ring-primary h-4 w-4" />
                                        <span>Lulus Mata Kuliah Statistika</span>
                                    </label>
                                </div>
                                <div>
                                    <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                                        <input type="checkbox" v-model="form.ambil_metopel"
                                            class="rounded border-border text-primary focus:ring-primary h-4 w-4" />
                                        <span>Mengambil Metopel</span>
                                    </label>
                                </div>
                                <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" v-model="form.ambil_ppt_2"
                                        class="rounded border-border text-primary focus:ring-primary h-4 w-4" />
                                    <span>Mengambil PPT 2</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div>
                        <!-- Section Registrasi Mata Kuliah -->
                        <RegistrasiMkManager :registrasi-mk="form.registrasi_mk" :matakuliah="matakuliah"
                            :periode="periode" />
                    </div>
                </div>

                <!-- Section 4: Field Khusus Non-Mahasiswa (Digital Sign) -->
                <div v-if="isNonMahasiswaSelected" class="space-y-4 border-t pt-4">
                    <h4 class="flex items-center gap-2 text-sm font-semibold text-foreground border-b pb-2">
                        <FileCheck class="h-5 w-5 text-primary" />
                        Digital Signature (Untuk Peran Dosen/Staff/Admin/Kaprodi)
                    </h4>

                    <div>
                        <label for="signature" class="block text-sm font-medium mb-1">Upload Digital Signature
                            (Gambar PNG/JPG)</label>
                        <input type="file" id="signature" @change="handleFileChange" accept="image/png, image/jpeg"
                            class="w-full rounded-md border px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none bg-background text-foreground" />
                        <div v-if="form.errors.signature" class="text-xs text-red-500 mt-1">
                            {{ form.errors.signature }}
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">
                            Format yang diperbolehkan: PNG, JPG (Maks. 2MB). Dapat dikosongkan dan diunggah
                            kemudian.
                        </p>

                        <!-- Preview Gambar Baru -->
                        <div v-if="previewUrl" class="mt-3 space-y-1">
                            <p class="text-xs font-medium text-foreground">Preview Gambar Baru:</p>
                            <img :src="previewUrl"
                                class="h-28 max-w-xs rounded-md border p-1 object-contain bg-white shadow-xs"
                                alt="Preview Digital Signature Baru" />
                        </div>

                        <!-- Preview Gambar yang Sudah Tersimpan saat ini -->
                        <div v-else-if="(props.user as any)?.digital_sign?.signature" class="mt-3 space-y-1">
                            <p class="text-xs font-medium text-foreground">Digital Signature Terpasang Saat Ini:</p>
                            <img :src="(props.user as any).digital_sign?.signature_url || ((props.user as any).digital_sign.signature.startsWith('http') ? (props.user as any).digital_sign.signature : `/storage/${(props.user as any).digital_sign.signature}`)"
                                class="h-28 max-w-xs rounded-md border p-1 object-contain bg-white shadow-xs"
                                alt="Digital Signature Saat Ini" />
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="border-t pt-4 flex justify-end">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-md bg-primary px-6 py-2.5 text-sm font-medium text-primary-foreground shadow-xs hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-primary disabled:opacity-50 transition-colors"
                        :disabled="form.processing">
                        <Save class="h-4 w-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan User' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
