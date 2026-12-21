<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    GraduationCap,
    UserCheck,
    Shield,
    Briefcase,
    CheckCircle2,
    ArrowRight,
    User,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface Role {
    id: number;
    name: string;
}

const props = defineProps<{
    roles: Role[];
    activeRole?: Role | null;
}>();

const getRoleIcon = (name: string) => {
    const lname = name.toLowerCase();
    if (lname === 'mahasiswa') return GraduationCap;
    if (lname === 'dosen') return UserCheck;
    if (lname === 'admin') return Shield;
    if (lname === 'kaprodi' || lname === 'staff') return Briefcase;
    return User;
};

const getRoleDescription = (name: string) => {
    const lname = name.toLowerCase();
    if (lname === 'mahasiswa') return 'Akses portal tugas akhir & kerja praktik mahasiswa.';
    if (lname === 'dosen') return 'Akses bimbingan, penilaian, & verifikasi berkas mahasiswa.';
    if (lname === 'admin') return 'Akses penuh manajemen sistem, user, & pengaturan master data.';
    if (lname === 'kaprodi') return 'Akses persetujuan program studi & laporan akademis.';
    if (lname === 'staff') return 'Akses verifikasi dokumen administrasi prodi & operasional.';
    return 'Akses portal sesuai dengan hak akses peran ini.';
};

const selectRole = (roleId: number) => {
    router.post('/switch-role', { role_id: roleId });
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pilih Role',
                href: '/pilih-role',
            },
        ],
    },
});
</script>

<template>
    <Head title="Pilih Peran Akun" />

    <div class="flex min-h-[80vh] flex-col items-center justify-center p-4 md:p-6">
        <div class="mx-auto w-full max-w-4xl space-y-8">
            <!-- Header Section -->
            <div class="text-center space-y-2">
                <div class="inline-flex items-center justify-center rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary border border-primary/20">
                    Sistem Multi-Role MENTORA 2.0
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground md:text-3xl">
                    Pilih Peran Akun Anda
                </h1>
                <p class="text-sm text-muted-foreground max-w-md mx-auto">
                    Akun Anda memiliki beberapa peran. Pilih peran yang ingin Anda aktifkan untuk menggunakan aplikasi saat ini.
                </p>
            </div>

            <!-- Role Cards Grid -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
                <div
                    v-for="role in roles"
                    :key="role.id"
                    @click="selectRole(role.id)"
                    class="group relative flex cursor-pointer flex-col justify-between rounded-xl border p-5 transition-all duration-200 hover:-translate-y-1 hover:shadow-lg"
                    :class="
                        activeRole && activeRole.id === role.id
                            ? 'border-primary bg-primary/5 shadow-md ring-2 ring-primary/20'
                            : 'border-border bg-card hover:border-primary/50'
                    "
                >
                    <!-- Active Badge -->
                    <div
                        v-if="activeRole && activeRole.id === role.id"
                        class="absolute -top-3 right-4 inline-flex items-center gap-1 rounded-full bg-primary px-2.5 py-0.5 text-xs font-semibold text-primary-foreground shadow-xs"
                    >
                        <CheckCircle2 class="h-3.5 w-3.5" />
                        Role Aktif
                    </div>

                    <div class="space-y-4">
                        <!-- Icon -->
                        <div
                            class="inline-flex h-12 w-12 items-center justify-center rounded-lg transition-colors"
                            :class="
                                activeRole && activeRole.id === role.id
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground group-hover:bg-primary/10 group-hover:text-primary'
                            "
                        >
                            <component :is="getRoleIcon(role.name)" class="h-6 w-6" />
                        </div>

                        <!-- Title & Description -->
                        <div>
                            <h3 class="text-lg font-semibold text-foreground group-hover:text-primary transition-colors">
                                {{ role.name }}
                            </h3>
                            <p class="mt-1 text-xs text-muted-foreground leading-relaxed">
                                {{ getRoleDescription(role.name) }}
                            </p>
                        </div>
                    </div>

                    <!-- Action Link -->
                    <div class="mt-6 flex items-center justify-between border-t pt-4 text-xs font-medium" :class="activeRole && activeRole.id === role.id ? 'text-primary' : 'text-muted-foreground group-hover:text-primary'">
                        <span>{{ activeRole && activeRole.id === role.id ? 'Sedang Digunakan' : 'Gunakan Peran Ini' }}</span>
                        <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                    </div>
                </div>
            </div>

            <!-- Empty State if user has no roles -->
            <div v-if="!roles || roles.length === 0" class="rounded-xl border bg-card p-8 text-center">
                <p class="text-muted-foreground">Anda belum memiliki peran yang ditugaskan. Silakan hubungi Administrator.</p>
            </div>
        </div>
    </div>
</template>
