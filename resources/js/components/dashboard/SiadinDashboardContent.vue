<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Award,
    BookOpen,
    Briefcase,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    GraduationCap,
    Mail,
    Newspaper,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

interface AcademicStats {
    matakuliah: number;
    sks: number;
    ipk: string;
}

interface ClassAnnouncement {
    id: number;
    title: string;
    badge: string;
    link: string;
}

interface AcademicGuideAccordion {
    id: number;
    title: string;
    category: string;
    summary: string;
    requirements: string[];
    steps: string[];
    action_url: string;
    action_label: string;
}

const props = withDefaults(
    defineProps<{
        user?: {
            id?: number;
            name?: string;
            email?: string;
            npp_nim?: string;
        } | null;
        stats?: AcademicStats | null;
        classAnnouncements?: ClassAnnouncement[];
        guides?: AcademicGuideAccordion[];
    }>(),
    {
        user: null,
        stats: () => ({
            matakuliah: 6,
            sks: 18,
            ipk: '3.82',
        }),
        classAnnouncements: () => [],
        guides: () => [],
    },
);

// Dynamic greeting based on current local hour
const greetingText = computed(() => {
    const hour = new Date().getHours();

    if (hour >= 4 && hour < 11) {
        return 'Selamat Pagi';
    }

    if (hour >= 11 && hour < 15) {
        return 'Selamat Siang';
    }

    if (hour >= 15 && hour < 18) {
        return 'Selamat Sore';
    }

    return 'Selamat Malam';
});

// Accordion toggle state (open item ID, default 1 open)
const openAccordionId = ref<number | null>(1);

const toggleAccordion = (id: number) => {
    if (openAccordionId.value === id) {
        openAccordionId.value = null;
    } else {
        openAccordionId.value = id;
    }
};

// Pagination for accordion items (5 per page)
const currentPage = ref<number>(1);
const itemsPerPage = 5;

const totalPages = computed(() => {
    return Math.ceil(props.guides.length / itemsPerPage) || 1;
});

const paginatedGuides = computed(() => {
    const start = (currentPage.value - 1) * itemsPerPage;

    return props.guides.slice(start, start + itemsPerPage);
});

const changePage = (page: number) => {
    if (page >= 1 && page <= totalPages.value) {
        currentPage.value = page;
    }
};
</script>

<template>
    <div class="space-y-5 w-full max-w-6xl mx-auto">
        <!-- 1. SiAdin Style Hero Welcome Banner -->
        <div
            class="relative overflow-hidden rounded-xl bg-gradient-to-r from-[#0C3875] via-[#104C9E] to-[#1E60BE] p-6 text-white shadow-xs">
            <!-- Subtle wave background aesthetic -->
            <div class="absolute -right-8 -top-8 w-60 h-60 rounded-full bg-white/5 blur-2xl pointer-events-none" />
            <div class="absolute -right-16 -bottom-16 w-80 h-80 rounded-full bg-white/5 blur-3xl pointer-events-none" />

            <div class="relative space-y-1.5">
                <div class="flex items-center gap-2 text-xs font-semibold text-white/90">
                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
                    <span>{{ greetingText }}</span>
                </div>

                <h1 class="text-xl md:text-2xl font-black tracking-wide uppercase text-white drop-shadow-2xs">
                    {{ user?.name || 'Mahasiswa' }}
                </h1>

                <div class="flex items-center gap-1.5 text-xs text-white/80 font-medium pt-0.5">
                    <Briefcase class="w-3.5 h-3.5" />
                    <span>Dashboard Akademik</span>
                </div>
            </div>
        </div>



        <!-- Right Column: Statistik Akademik (3 Colorful Cards) -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <BookOpen class="w-4 h-4" />
                    </div>
                    <h2 class="text-sm font-bold text-foreground">
                        Statistik Akademik
                    </h2>
                </div>

                <span
                    class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground px-2 py-0.5 rounded-full bg-muted border">
                    Semester Aktif
                </span>
            </div>

            <!-- 3 Colorful Cards Grid -->
            <div class="grid grid-cols-3 gap-3 sm:gap-4">
                <!-- 1. Mata Kuliah (Vibrant Blue Card) -->
                <div
                    class="relative overflow-hidden rounded-xl bg-[#1877F2] px-4 py-6 text-white shadow-2xs hover:shadow-xs transition-shadow flex flex-col justify-between min-h-[96px]">
                    <BookOpen class="absolute -right-3 -bottom-3 w-16 h-16 text-white/15 pointer-events-none" />
                    <div>
                        <span class="text-2xl sm:text-3xl font-black leading-none block">
                            {{ stats?.matakuliah ?? 6 }}
                        </span>
                        <span class="text-xs font-bold text-white/95 mt-1 block">
                            Mata Kuliah
                        </span>
                    </div>
                    <span class="text-[10px] font-medium text-white/80 flex items-center gap-1 pt-2">
                        <Check class="w-3 h-3 text-white" />
                        Terdaftar
                    </span>
                </div>

                <!-- 2. Total SKS (Emerald Green Card) -->
                <div
                    class="relative overflow-hidden rounded-xl bg-[#00B894] px-4 py-6 text-white shadow-2xs hover:shadow-xs transition-shadow flex flex-col justify-between min-h-[96px]">
                    <GraduationCap class="absolute -right-3 -bottom-3 w-16 h-16 text-white/15 pointer-events-none" />
                    <div>
                        <span class="text-2xl sm:text-3xl font-black leading-none block">
                            {{ stats?.sks ?? 18 }}
                        </span>
                        <span class="text-xs font-bold text-white/95 mt-1 block">
                            Total SKS
                        </span>
                    </div>
                    <span class="text-[10px] font-medium text-white/80 flex items-center gap-1 pt-2">
                        <Check class="w-3 h-3 text-white" />
                        Kredit
                    </span>
                </div>

                <!-- 3. IPK (Golden Amber Gradient Card) -->
                <div
                    class="relative overflow-hidden rounded-xl bg-gradient-to-r from-[#FFA000] to-[#FFB300] px-4 py-6 text-white shadow-2xs hover:shadow-xs transition-shadow flex flex-col justify-between min-h-[96px]">
                    <Award class="absolute -right-3 -bottom-3 w-16 h-16 text-white/15 pointer-events-none" />
                    <div>
                        <span class="text-2xl sm:text-3xl font-black leading-none block">
                            {{ stats?.ipk ?? '3.82' }}
                        </span>
                        <span class="text-xs font-bold text-white/95 mt-1 block">
                            IPK
                        </span>
                    </div>
                    <span class="text-[10px] font-medium text-white/90 flex items-center gap-1 pt-2">
                        ★ Prestasi
                    </span>
                </div>
            </div>
        </div>

        <!-- 3. Bottom Row: Pengumuman Akademik Accordion (5 Guides) -->
        <div class="space-y-3 pt-2">
            <div class="flex items-center gap-2.5">
                <div class="p-1.5 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                    <Newspaper class="w-4 h-4" />
                </div>
                <div>
                    <h2 class="text-sm md:text-base font-bold text-foreground">
                        Pengumuman Akademik
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Informasi penting dari akademik untuk mahasiswa
                    </p>
                </div>
            </div>

            <!-- Accordion Container -->
            <div
                class="rounded-xl border border-blue-200/80 dark:border-blue-900/50 bg-card p-3 sm:p-4 shadow-2xs space-y-2.5">
                <div v-for="guide in paginatedGuides" :key="guide.id"
                    class="rounded-lg border bg-background overflow-hidden transition-all duration-200">
                    <!-- Accordion Header Button -->
                    <button type="button" @click="toggleAccordion(guide.id)"
                        class="w-full p-3.5 sm:p-4 flex items-center justify-between gap-3 text-left hover:bg-muted/40 transition-colors cursor-pointer">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="text-xs sm:text-sm font-bold text-foreground">
                                {{ guide.title }}
                            </span>
                            <Badge variant="outline" class="text-[10px] font-medium border-blue-200 text-primary">
                                {{ guide.category }}
                            </Badge>
                        </div>

                        <ChevronDown :class="[
                            'w-4 h-4 text-muted-foreground shrink-0 transition-transform duration-200',
                            openAccordionId === guide.id ? 'rotate-180 text-primary' : ''
                        ]" />
                    </button>

                    <!-- Accordion Expanded Body -->
                    <div v-if="openAccordionId === guide.id"
                        class="px-4 pb-4 pt-1 border-t bg-muted/20 dark:bg-slate-900/20 text-xs space-y-3">
                        <p class="text-muted-foreground leading-relaxed">
                            {{ guide.summary }}
                        </p>

                        <!-- Persyaratan Checklist -->
                        <div class="p-3 rounded-lg bg-background border space-y-1.5">
                            <span class="font-bold text-foreground text-[11px] block">
                                Persyaratan:
                            </span>
                            <ul class="space-y-1 text-muted-foreground text-[11px]">
                                <li v-for="(req, rIdx) in guide.requirements" :key="rIdx"
                                    class="flex items-start gap-1.5">
                                    <CheckCircle2 class="w-3.5 h-3.5 text-emerald-500 shrink-0 mt-0.5" />
                                    <span>{{ req }}</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Langkah Pelaksanaan -->
                        <div class="space-y-1.5">
                            <span class="font-bold text-foreground text-[11px] block">
                                Langkah Pelaksanaan:
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-muted-foreground">
                                <div v-for="(step, sIdx) in guide.steps" :key="sIdx"
                                    class="flex items-start gap-2 p-2 rounded-md bg-background border">
                                    <span
                                        class="w-4 h-4 rounded-full bg-primary/10 text-primary font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">
                                        {{ sIdx + 1 }}
                                    </span>
                                    <span>{{ step }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Direct CTA Button -->
                        <div class="pt-2 flex justify-end">
                            <Link :href="guide.action_url">
                                <Button size="sm" class="h-8 text-xs font-semibold gap-1.5 cursor-pointer">
                                    <span>{{ guide.action_label }}</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Button>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Pagination Bar (SiAdin Style: < 1 2 >) -->
                <div class="pt-2 flex items-center justify-center gap-1.5 text-xs text-muted-foreground">
                    <button type="button" @click="changePage(currentPage - 1)" :disabled="currentPage === 1"
                        class="w-7 h-7 rounded-full flex items-center justify-center hover:bg-muted disabled:opacity-30 disabled:pointer-events-none transition-colors cursor-pointer">
                        <ChevronLeft class="w-3.5 h-3.5" />
                    </button>

                    <button v-for="p in totalPages" :key="p" type="button" @click="changePage(p)" :class="[
                        'w-7 h-7 rounded-full font-bold text-xs flex items-center justify-center transition-all cursor-pointer',
                        currentPage === p
                            ? 'bg-primary text-primary-foreground shadow-2xs'
                            : 'text-muted-foreground hover:bg-muted'
                    ]">
                        {{ p }}
                    </button>

                    <button type="button" @click="changePage(currentPage + 1)" :disabled="currentPage === totalPages"
                        class="w-7 h-7 rounded-full flex items-center justify-center hover:bg-muted disabled:opacity-30 disabled:pointer-events-none transition-colors cursor-pointer">
                        <ChevronRight class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
