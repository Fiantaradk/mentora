<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Monitor, Moon, Sun } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useAppearance } from '@/composables/useAppearance';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

// Halaman full-bleed (split screen) — lepas dari AuthLayout bawaan agar
// proporsi panel kiri/kanan bisa dikontrol penuh di sini.
defineOptions({
    layout: () => null,
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const { resolvedAppearance, updateAppearance } = useAppearance();

// Lifecycle KP & TA yang ditangani MENTORA 2.0 — ditampilkan sebagai
// journey timeline yang tenang, bukan progress bar aplikasi.
const journey = [
    { step: '01', label: 'Pengajuan' },
    { step: '02', label: 'Bimbingan' },
    { step: '03', label: 'Ujian' },
    { step: '04', label: 'Penilaian' },
];
</script>

<template>
    <Head title="Masuk — MENTORA 2.0">
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="" />
        <link
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap"
            rel="stylesheet"
        />
    </Head>

    <div class="relative grid min-h-svh bg-background text-foreground transition-colors duration-300 lg:grid-cols-[45fr_55fr]">
        <!-- Theme Switcher Floating Dropdown -->
        <div class="absolute top-4 right-4 z-20 sm:top-6 sm:right-6">
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="h-9 w-9 rounded-full border border-border/60 bg-background/80 shadow-xs backdrop-blur-md transition-all hover:bg-accent hover:text-accent-foreground cursor-pointer"
                    >
                        <Sun v-if="resolvedAppearance === 'light'" class="h-4 w-4 text-amber-500" />
                        <Moon v-else-if="resolvedAppearance === 'dark'" class="h-4 w-4 text-blue-400" />
                        <Monitor v-else class="h-4 w-4 text-muted-foreground" />
                        <span class="sr-only">Atur Tema</span>
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-36">
                    <DropdownMenuItem @click="updateAppearance('light')" class="cursor-pointer">
                        <Sun class="mr-2 h-4 w-4 text-amber-500" />
                        <span>Light</span>
                    </DropdownMenuItem>
                    <DropdownMenuItem @click="updateAppearance('dark')" class="cursor-pointer">
                        <Moon class="mr-2 h-4 w-4 text-blue-400" />
                        <span>Dark</span>
                    </DropdownMenuItem>
                    <DropdownMenuItem @click="updateAppearance('system')" class="cursor-pointer">
                        <Monitor class="mr-2 h-4 w-4 text-muted-foreground" />
                        <span>System</span>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <!-- Panel brand -->
        <div
            class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-b from-primary to-primary-dark dark:from-[#081325] dark:to-[#040914] dark:border-r dark:border-border/30 px-10 py-10 text-white lg:flex xl:px-14 transition-colors duration-300"
        >
            <!-- Ambient glow effect for dark mode -->
            <div class="pointer-events-none absolute -top-32 -left-32 size-96 rounded-full bg-blue-600/10 blur-3xl dark:bg-blue-500/15" />
            <div class="pointer-events-none absolute -bottom-32 -right-32 size-96 rounded-full bg-amber-500/10 blur-3xl dark:bg-amber-500/10" />

            <!-- aksen emas UDINUS — sangat tipis, hanya sebagai garis identitas -->
            <div class="absolute inset-x-0 top-0 h-[3px] bg-accent/80 dark:bg-amber-500/90" />

            <!-- Brand lockup -->
            <div class="relative z-10 flex items-center gap-3">
                <img
                    src="/image/logo.png"
                    alt="Logo Universitas Dian Nuswantoro"
                    class="h-9 w-9 shrink-0 object-contain drop-shadow-sm"
                />
                <div class="leading-tight">
                    <p class="font-display text-[17px] font-semibold tracking-tight text-white">
                        MENTORA 2.0
                    </p>
                    <p class="text-[11px] w-70 font-medium tracking-wide text-white/70 dark:text-slate-300/80">
                        Sistem Monitoring dan Evaluasi Bimbingan Akademik
                    </p>
                </div>
            </div>

            <!-- Positioning -->
            <div class="relative z-10 max-w-md">
                <p
                    class="text-[11px] font-medium tracking-[0.12em] text-white/60 dark:text-slate-400 uppercase"
                >
                    MENTORA 2.0 &bull; KP &amp; Tugas Akhir
                </p>
                <h1
                    class="font-display mt-4 text-[34px] leading-[1.2] font-semibold tracking-tight xl:text-[40px] text-white"
                >
                    Kerja Praktik dan Tugas Akhir, lebih terarah dalam satu sistem.
                </h1>
                <p class="mt-4 text-sm leading-relaxed text-white/75 dark:text-slate-300">
                    MENTORA 2.0 membantu mahasiswa, dosen, dan pengelola akademik
                    mengelola proses KP dan TA — mulai dari pengajuan, bimbingan,
                    penjadwalan ujian, hingga penilaian.
                </p>

                <!-- Journey timeline -->
                <div class="relative mt-14 flex items-start justify-between">
                    <div
                        class="absolute top-[15px] right-3 left-3 h-px bg-white/20 dark:bg-slate-700/60"
                    />
                    <div
                        v-for="node in journey"
                        :key="node.step"
                        class="relative z-10 flex flex-col items-center gap-2.5"
                    >
                        <span
                            class="flex h-[30px] w-[30px] items-center justify-center rounded-full border border-white/30 bg-primary/80 dark:bg-slate-800/90 dark:border-blue-400/40 dark:text-blue-200 text-[11px] font-semibold tracking-tight tabular-nums text-white shadow-xs backdrop-blur-xs"
                        >
                            {{ node.step }}
                        </span>
                        <span class="text-[11px] font-medium text-white/70 dark:text-slate-300">{{
                            node.label
                        }}</span>
                    </div>
                </div>
            </div>

            <p class="relative z-10 text-[11px] text-white/50 dark:text-slate-400">
                Fakultas Teknologi Cerdas &bull; Universitas Dian Nuswantoro
            </p>
        </div>

        <!-- Panel form -->
        <div class="relative flex min-h-svh items-center justify-center px-6 py-12 sm:px-10">
            <div class="login-enter w-full max-w-[400px]">
                <!-- Brand lockup ringkas — tampil hanya saat panel kiri disembunyikan -->
                <div class="mb-10 flex items-center gap-3 lg:hidden">
                    <img
                        src="/image/logo.png"
                        alt="Logo Universitas Dian Nuswantoro"
                        class="h-8 w-8 shrink-0 object-contain"
                    />
                    <div class="leading-tight">
                        <p class="font-display text-[15px] font-semibold tracking-tight text-foreground">
                            MENTORA 2.0
                        </p>
                        <p class="text-[11px] font-medium tracking-wide text-muted-foreground">
                            Smart Academic Tracking for Research, Internship, and Assessment
                        </p>
                    </div>
                </div>

                <div class="mb-8">
                    <h2 class="font-display text-2xl font-semibold tracking-tight text-foreground">
                        Masuk ke MENTORA 2.0
                    </h2>
                    <p class="mt-1.5 text-sm text-muted-foreground">
                        Masuk menggunakan NPP atau NIM untuk melanjutkan.
                    </p>
                </div>

                <div
                    v-if="status"
                    role="status"
                    aria-live="polite"
                    class="mb-6 rounded-md border border-green-600/20 bg-green-600/10 px-3 py-2 text-center text-sm font-medium text-green-700 dark:border-green-500/30 dark:bg-green-500/15 dark:text-green-400"
                >
                    {{ status }}
                </div>

                <div class="mb-6">
                    <PasskeyVerify />
                </div>

                <Form
                    v-bind="store.form()"
                    :reset-on-success="['password']"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-6"
                >
                    <div class="grid gap-5">
                        <div class="grid gap-2">
                            <Label for="npp_nim" class="text-[13px] font-medium text-foreground">
                                NPP / NIM
                            </Label>
                            <Input
                                id="npp_nim"
                                type="text"
                                name="npp_nim"
                                required
                                autofocus
                                :tabindex="1"
                                autocomplete="username"
                                placeholder="Masukkan NPP atau NIM"
                                class="h-11 border-border/80 dark:bg-neutral-900/50 dark:border-neutral-800 dark:focus-visible:ring-primary/40 dark:placeholder:text-neutral-500"
                            />
                            <InputError :message="errors.npp_nim || errors.email" />
                        </div>

                        <div class="grid gap-2">
                            <div class="flex items-center justify-between">
                                <Label for="password" class="text-[13px] font-medium text-foreground">
                                    Password
                                </Label>
                                <TextLink
                                    v-if="canResetPassword"
                                    :href="request()"
                                    class="text-sm font-medium"
                                    :tabindex="5"
                                >
                                    Lupa password?
                                </TextLink>
                            </div>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                :tabindex="2"
                                autocomplete="current-password"
                                placeholder="Masukkan password"
                                class="h-11 border-border/80 dark:bg-neutral-900/50 dark:border-neutral-800 dark:focus-visible:ring-primary/40 dark:placeholder:text-neutral-500"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <div class="flex items-center justify-between">
                            <Label for="remember" class="flex items-center space-x-3 cursor-pointer select-none">
                                <Checkbox id="remember" name="remember" :tabindex="3" />
                                <span class="text-sm font-medium text-foreground/90">Ingat Saya</span>
                            </Label>
                        </div>

                        <Button
                            type="submit"
                            class="mt-1 h-11 w-full text-[15px] font-semibold shadow-xs transition-all duration-200 hover:shadow-md dark:shadow-primary/20 cursor-pointer"
                            :tabindex="4"
                            :disabled="processing"
                            data-test="login-button"
                        >
                            <Spinner v-if="processing" />
                            Masuk
                        </Button>
                    </div>
                </Form>

                <p class="mt-8 text-center text-xs text-muted-foreground">
                    Kesulitan masuk? Hubungi admin akademik Fakultas Teknologi Cerdas.
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.font-display {
    font-family: var(--font-display);
}

.login-enter {
    animation: satria-fade-in 220ms ease-out both;
}

@keyframes satria-fade-in {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .login-enter {
        animation: none;
    }
}
</style>