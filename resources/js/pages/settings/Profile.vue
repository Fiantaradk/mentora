<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    User,
    GraduationCap,
    FileCheck,
    KeyRound,
    Save,
} from '@lucide/vue';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from 'vue-sonner';
import { edit } from '@/routes/profile';

interface Props {
    user?: any;
    isMahasiswa?: boolean;
    isNonMahasiswa?: boolean;
    mustVerifyEmail?: boolean;
    status?: string;
}

const props = defineProps<Props>();
const page = usePage();

// Resolve active user model from props or Inertia auth page props
const currentUser = computed(() => props.user || page.props.auth.user);

// Extract roles list
const roles = computed<string[]>(() => {
    const rList = currentUser.value?.roles || [];
    return rList.map((r: any) => (typeof r === 'string' ? r : r.name));
});

// Role checkers
const isMahasiswaUser = computed(() => {
    if (props.isMahasiswa !== undefined) return props.isMahasiswa;
    return roles.value.some((r) => r.toLowerCase() === 'mahasiswa') || Boolean(currentUser.value?.mahasiswa);
});

const isNonMahasiswaUser = computed(() => {
    if (props.isNonMahasiswa !== undefined) return props.isNonMahasiswa;
    return roles.value.some((r) => r.toLowerCase() !== 'mahasiswa') || !isMahasiswaUser.value;
});

// Form state
const form = useForm({
    name: currentUser.value?.name || '',
    npp_nim: currentUser.value?.npp_nim || '',
    email: currentUser.value?.email || '',
    phone: currentUser.value?.phone || '',
    password: '',
    password_confirmation: '',
    tempat_lahir: currentUser.value?.mahasiswa?.tempat_lahir || '',
    tanggal_lahir: currentUser.value?.mahasiswa?.tanggal_lahir || '',
    profile_photo: null as File | null,
    signature: null as File | null,
});

// Digital signature preview URL for newly selected file
const previewUrl = ref<string | null>(null);
const profilePreviewUrl = ref<string | null>(null);

function handleFileChange(e: Event) {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        const file = target.files[0];
        form.signature = file;
        previewUrl.value = URL.createObjectURL(file);
    }
}

function handleProfilePhotoChange(e: Event) {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        const file = target.files[0];
        form.profile_photo = file;
        profilePreviewUrl.value = URL.createObjectURL(file);
    }
}

function submit() {
    form.post('/settings/profile', {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Profil berhasil diperbarui!');
            form.password = '';
            form.password_confirmation = '';
            previewUrl.value = null;
            profilePreviewUrl.value = null;
        },
        onError: () => {
            toast.error('Gagal memperbarui profil. Mohon periksa kembali inputan Anda.');
        },
    });
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pengaturan Profil',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Pengaturan Profil" />

    <div class="flex flex-col space-y-6 w-full">
        <!-- Top Profile Banner -->
        <div class="bg-card border rounded-xl p-4 shadow-2xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl overflow-hidden bg-primary/10 text-primary flex items-center justify-center font-extrabold text-lg shrink-0 border border-primary/20 shadow-2xs">
                <img
                    v-if="profilePreviewUrl || currentUser?.avatar || currentUser?.mahasiswa?.profile_url"
                    :src="profilePreviewUrl || currentUser?.avatar || currentUser?.mahasiswa?.profile_url"
                    :alt="currentUser?.name"
                    class="w-full h-full object-cover"
                />
                <span v-else>
                    {{ currentUser?.name ? currentUser.name.charAt(0).toUpperCase() : 'U' }}
                </span>
            </div>

            <div class="space-y-1 min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 truncate">
                        {{ currentUser?.name }}
                    </h3>
                    <span v-if="currentUser?.npp_nim" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-muted text-muted-foreground">
                        {{ currentUser.npp_nim }}
                    </span>
                </div>

                <div class="flex items-center gap-1.5 flex-wrap">
                    <span
                        v-for="roleName in roles"
                        :key="roleName"
                        class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-primary/10 text-primary border border-primary/20"
                    >
                        {{ roleName }}
                    </span>
                    <span v-if="roles.length === 0" class="text-[11px] text-muted-foreground italic">
                        Pengguna Aplikasi
                    </span>
                </div>
            </div>
        </div>

        <Heading
            variant="small"
            title="Edit Profil Akun"
            description="Perbarui informasi data pribadi, kontak, dan keamanan akun Anda."
        />

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Section 1: Informasi Utama & Kontak (Semua Role) -->
            <div class="p-4 rounded-xl border bg-card space-y-4 shadow-2xs">
                <h4 class="flex items-center gap-2 text-xs font-bold text-foreground border-b pb-2">
                    <User class="w-4 h-4 text-primary" />
                    Informasi Utama & Kontak
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <!-- Nama Lengkap -->
                    <div class="space-y-1">
                        <Label for="name" class="text-xs font-semibold">
                            Nama Lengkap <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Nama Lengkap"
                            class="h-8 text-xs"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.name" />
                    </div>

                    <!-- NPP / NIM -->
                    <div class="space-y-1">
                        <Label for="npp_nim" class="text-xs font-semibold">NPP / NIM</Label>
                        <Input
                            id="npp_nim"
                            v-model="form.npp_nim"
                            type="text"
                            placeholder="NPP atau NIM"
                            class="h-8 text-xs font-mono"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.npp_nim" />
                    </div>

                    <!-- Email -->
                    <div class="space-y-1">
                        <Label for="email" class="text-xs font-semibold">
                            Alamat Email <span class="text-destructive">*</span>
                        </Label>
                        <Input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            placeholder="email@example.com"
                            class="h-8 text-xs"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.email" />
                    </div>

                    <!-- No. Telepon / WA -->
                    <div class="space-y-1">
                        <Label for="phone" class="text-xs font-semibold">No. Telepon / WA</Label>
                        <Input
                            id="phone"
                            v-model="form.phone"
                            type="text"
                            placeholder="08xxxxxxxxxx"
                            class="h-8 text-xs"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.phone" />
                    </div>
                </div>
            </div>

            <!-- Section 2: Khusus Mahasiswa (Data Mahasiswa & Akademik) -->
            <div v-if="isMahasiswaUser" class="p-4 rounded-xl border bg-card space-y-4 shadow-2xs">
                <h4 class="flex items-center gap-2 text-xs font-bold text-foreground border-b pb-2">
                    <GraduationCap class="w-4 h-4 text-primary" />
                    Data Mahasiswa & Akademik
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <!-- Tempat Lahir -->
                    <div class="space-y-1">
                        <Label for="tempat_lahir" class="text-xs font-semibold">Tempat Lahir</Label>
                        <Input
                            id="tempat_lahir"
                            v-model="form.tempat_lahir"
                            type="text"
                            placeholder="Kota Kelahiran"
                            class="h-8 text-xs"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.tempat_lahir" />
                    </div>

                    <!-- Tanggal Lahir -->
                    <div class="space-y-1">
                        <Label for="tanggal_lahir" class="text-xs font-semibold">Tanggal Lahir</Label>
                        <Input
                            id="tanggal_lahir"
                            v-model="form.tanggal_lahir"
                            type="date"
                            class="h-8 text-xs"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.tanggal_lahir" />
                    </div>
                </div>

                <!-- Foto Profil Mahasiswa Upload -->
                <div class="space-y-2 pt-3 border-t">
                    <Label for="profile_photo" class="text-xs font-semibold">Foto Profil Mahasiswa</Label>
                    <Input
                        id="profile_photo"
                        type="file"
                        accept="image/png, image/jpeg, image/jpg"
                        class="h-8 text-xs cursor-pointer file:mr-2 file:py-0.5 file:px-2 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-primary-foreground"
                        @change="handleProfilePhotoChange"
                    />
                    <InputError class="mt-1 text-xs" :message="form.errors.profile_photo" />
                    <span class="text-[10px] text-muted-foreground block">Format: JPG, PNG (Maks 2MB). Foto ini akan digunakan sebagai foto profil resmi mahasiswa.</span>

                    <!-- Preview Foto Profil Baru -->
                    <div v-if="profilePreviewUrl" class="space-y-1 pt-1">
                        <span class="text-[11px] font-semibold text-muted-foreground block">Pratinjau Foto Profil Baru:</span>
                        <img
                            :src="profilePreviewUrl"
                            class="h-24 w-24 rounded-full border-2 border-primary object-cover shadow-2xs"
                            alt="Preview Foto Profil Baru"
                        />
                    </div>

                    <!-- Preview Foto Profil Tersimpan -->
                    <div v-else-if="currentUser?.mahasiswa?.profile_url || currentUser?.mahasiswa?.profile" class="space-y-1 pt-1">
                        <span class="text-[11px] font-semibold text-muted-foreground block">Foto Profil Terpasang Saat Ini:</span>
                        <img
                            :src="currentUser.mahasiswa.profile_url || (currentUser.mahasiswa.profile.startsWith('http') ? currentUser.mahasiswa.profile : `/storage/${currentUser.mahasiswa.profile}`)"
                            class="h-24 w-24 rounded-full border object-cover shadow-2xs"
                            alt="Foto Profil saat ini"
                        />
                    </div>
                </div>

                <!-- Summary Info Dosen Pembimbing & Akademik -->
                <div class="p-3 bg-muted/40 rounded-lg border space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-muted-foreground font-semibold">Dosen Pembimbing:</span>
                        <span class="font-bold text-foreground">
                            {{ currentUser?.mahasiswa?.pembimbing?.name || 'Belum Ditentukan' }}
                            <span v-if="currentUser?.mahasiswa?.pembimbing?.npp_nim" class="font-mono text-muted-foreground text-[10px]">
                                ({{ currentUser.mahasiswa.pembimbing.npp_nim }})
                            </span>
                        </span>
                    </div>

                    <div v-if="currentUser?.mahasiswa?.academic_info" class="grid grid-cols-3 gap-2 pt-2 border-t text-[11px] text-center">
                        <div class="bg-background p-1.5 rounded border">
                            <span class="text-muted-foreground block text-[10px]">Semester</span>
                            <strong class="text-foreground">Sem {{ currentUser.mahasiswa.academic_info.semester || '-' }}</strong>
                        </div>
                        <div class="bg-background p-1.5 rounded border">
                            <span class="text-muted-foreground block text-[10px]">SKS Ditempuh</span>
                            <strong class="text-foreground">{{ currentUser.mahasiswa.academic_info.sks || '-' }} SKS</strong>
                        </div>
                        <div class="bg-background p-1.5 rounded border">
                            <span class="text-muted-foreground block text-[10px]">IPK</span>
                            <strong class="text-primary font-mono font-bold">{{ currentUser.mahasiswa.academic_info.ipk || '-' }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Khusus Non-Mahasiswa (Digital Signature / TTD Digital) -->
            <div v-if="isNonMahasiswaUser" class="p-4 rounded-xl border bg-card space-y-4 shadow-2xs">
                <h4 class="flex items-center gap-2 text-xs font-bold text-foreground border-b pb-2">
                    <FileCheck class="w-4 h-4 text-primary" />
                    Tanda Tangan Digital (Dosen / Staff / Admin)
                </h4>

                <div class="space-y-3">
                    <p class="text-[11px] text-muted-foreground leading-relaxed">
                        Unggah berkas gambar TTD digital transparan (PNG/JPG maks. 2MB). Tanda tangan ini digunakan untuk pengesahan & verifikasi dokumen resmi pada aplikasi.
                    </p>

                    <div>
                        <Label for="signature" class="text-xs font-semibold block mb-1">Unggah TTD Digital Baru</Label>
                        <input
                            type="file"
                            id="signature"
                            @change="handleFileChange"
                            accept="image/png, image/jpeg"
                            class="w-full text-xs rounded-lg border border-input bg-background p-1.5 focus:outline-none focus:ring-1 focus:ring-primary cursor-pointer"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.signature" />
                    </div>

                    <!-- Preview Gambar Baru yang Dipilih -->
                    <div v-if="previewUrl" class="space-y-1 pt-1">
                        <span class="text-[11px] font-bold text-primary block">Preview Gambar Baru:</span>
                        <img
                            :src="previewUrl"
                            class="h-24 max-w-xs rounded-lg border p-1 object-contain bg-white shadow-2xs"
                            alt="Preview TTD Digital Baru"
                        />
                    </div>

                    <!-- Preview Gambar TTD Tersimpan Saat Ini -->
                    <div v-else-if="currentUser?.digital_sign?.signature" class="space-y-1 pt-1">
                        <span class="text-[11px] font-semibold text-muted-foreground block">TTD Digital Terpasang Saat Ini:</span>
                        <img
                            :src="currentUser.digital_sign.signature_url || (currentUser.digital_sign.signature.startsWith('http') ? currentUser.digital_sign.signature : `/storage/${currentUser.digital_sign.signature}`)"
                            class="h-24 max-w-xs rounded-lg border p-1 object-contain bg-white shadow-2xs"
                            alt="TTD Digital saat ini"
                        />
                    </div>
                </div>
            </div>

            <!-- Section 4: Keamanan & Password (Semua Role) -->
            <div class="p-4 rounded-xl border bg-card space-y-4 shadow-2xs">
                <h4 class="flex items-center gap-2 text-xs font-bold text-foreground border-b pb-2">
                    <KeyRound class="w-4 h-4 text-primary" />
                    Ubah Password (Opsional)
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div class="space-y-1">
                        <Label for="password" class="text-xs font-semibold">Password Baru</Label>
                        <Input
                            id="password"
                            v-model="form.password"
                            type="password"
                            placeholder="Kosongkan bila tak ingin diubah"
                            class="h-8 text-xs"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.password" />
                    </div>

                    <div class="space-y-1">
                        <Label for="password_confirmation" class="text-xs font-semibold">Konfirmasi Password Baru</Label>
                        <Input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            placeholder="Konfirmasi password baru"
                            class="h-8 text-xs"
                        />
                        <InputError class="mt-1 text-xs" :message="form.errors.password_confirmation" />
                    </div>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <Button
                    type="submit"
                    size="sm"
                    :disabled="form.processing"
                    class="h-9 px-5 text-xs font-bold bg-primary hover:bg-primary/90 text-primary-foreground flex items-center gap-1.5 cursor-pointer"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Profil' }}</span>
                </Button>
            </div>
        </form>

        <DeleteUser />
    </div>
</template>
