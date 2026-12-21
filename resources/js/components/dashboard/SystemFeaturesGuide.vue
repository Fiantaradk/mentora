<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    Briefcase,
    Calendar,
    CheckCircle2,
    Compass,
    FileCheck,
    GraduationCap,
    HelpCircle,
    Printer,
    Sparkles,
} from '@lucide/vue';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export interface SystemFeatureItem {
    id: string;
    code: string;
    title: string;
    tag: string;
    target_role: string;
    icon: string;
    color: string;
    description: string;
    action_url: string;
    action_label: string;
    steps: string[];
    features: string[];
}

withDefaults(
    defineProps<{
        features?: SystemFeatureItem[];
    }>(),
    {
        features: () => [],
    },
);

const selectedFeature = ref<SystemFeatureItem | null>(null);
const isDialogOpen = ref<boolean>(false);

const openGuide = (feature: SystemFeatureItem) => {
    selectedFeature.value = feature;
    isDialogOpen.value = true;
};

// Map icon string to Lucide component
const getIconComponent = (iconName: string) => {
    switch (iconName) {
        case 'Briefcase': {
            return Briefcase;
        }
        case 'GraduationCap': {
            return GraduationCap;
        }
        case 'BookOpen': {
            return BookOpen;
        }
        case 'Calendar': {
            return Calendar;
        }
        case 'FileCheck': {
            return FileCheck;
        }
        case 'Printer': {
            return Printer;
        }
        default: {
            return Compass;
        }
    }
};

const getColorClasses = (color: string) => {
    switch (color) {
        case 'blue': {
            return {
                bg: 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
                borderHover: 'hover:border-blue-400/50',
                textHover: 'group-hover:text-blue-600 dark:group-hover:text-blue-400',
            };
        }
        case 'indigo': {
            return {
                bg: 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400',
                borderHover: 'hover:border-indigo-400/50',
                textHover: 'group-hover:text-indigo-600 dark:group-hover:text-indigo-400',
            };
        }
        case 'emerald': {
            return {
                bg: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                borderHover: 'hover:border-emerald-400/50',
                textHover: 'group-hover:text-emerald-600 dark:group-hover:text-emerald-400',
            };
        }
        case 'purple': {
            return {
                bg: 'bg-purple-500/10 text-purple-600 dark:text-purple-400',
                borderHover: 'hover:border-purple-400/50',
                textHover: 'group-hover:text-purple-600 dark:group-hover:text-purple-400',
            };
        }
        case 'teal': {
            return {
                bg: 'bg-teal-500/10 text-teal-600 dark:text-teal-400',
                borderHover: 'hover:border-teal-400/50',
                textHover: 'group-hover:text-teal-600 dark:group-hover:text-teal-400',
            };
        }
        case 'amber': {
            return {
                bg: 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                borderHover: 'hover:border-amber-400/50',
                textHover: 'group-hover:text-amber-600 dark:group-hover:text-amber-400',
            };
        }
        default: {
            return {
                bg: 'bg-primary/10 text-primary',
                borderHover: 'hover:border-primary/50',
                textHover: 'group-hover:text-primary',
            };
        }
    }
};
</script>

<template>
    <div class="space-y-4">
        <!-- Section Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="p-2 rounded-xl bg-primary/10 text-primary shrink-0">
                    <Compass class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                        <span>Pusat Fitur & Panduan Modul Sistem</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary/10 text-primary">
                            {{ features.length }} Modul
                        </span>
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Eksplorasi fungsionalitas, cara kerja modul, dan akses cepat ke fitur sistem KPTA v2.
                    </p>
                </div>
            </div>
        </div>

        <!-- Features Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
                v-for="feature in features"
                :key="feature.id"
                :class="[
                    'group p-4 rounded-xl border bg-card transition-all duration-200 shadow-2xs hover:shadow-xs flex flex-col justify-between space-y-4',
                    getColorClasses(feature.color).borderHover
                ]"
            >
                <div class="space-y-3">
                    <!-- Card Top Header -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div :class="['w-9 h-9 rounded-xl flex items-center justify-center font-bold text-xs shrink-0', getColorClasses(feature.color).bg]">
                                <component :is="getIconComponent(feature.icon)" class="w-5 h-5" />
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">
                                    {{ feature.code }}
                                </span>
                                <span class="text-[11px] font-semibold text-foreground">
                                    {{ feature.tag }}
                                </span>
                            </div>
                        </div>

                        <Badge variant="outline" class="text-[10px] font-medium">
                            {{ feature.target_role }}
                        </Badge>
                    </div>

                    <!-- Title & Description -->
                    <div class="space-y-1">
                        <h3 :class="['text-sm font-bold text-foreground transition-colors', getColorClasses(feature.color).textHover]">
                            {{ feature.title }}
                        </h3>
                        <p class="text-xs text-muted-foreground leading-relaxed line-clamp-3">
                            {{ feature.description }}
                        </p>
                    </div>

                    <!-- Highlight Pills -->
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <span
                            v-for="(feat, fIdx) in feature.features"
                            :key="fIdx"
                            class="px-2 py-0.5 rounded-md bg-muted/70 text-[10px] text-muted-foreground font-medium"
                        >
                            {{ feat }}
                        </span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-3 border-t flex items-center justify-between gap-2">
                    <Button
                        variant="ghost"
                        size="sm"
                        @click="openGuide(feature)"
                        class="h-8 px-2.5 text-xs text-muted-foreground hover:text-foreground cursor-pointer"
                    >
                        <HelpCircle class="w-3.5 h-3.5 mr-1" />
                        <span>Cara Pakai</span>
                    </Button>

                    <Link :href="feature.action_url">
                        <Button size="sm" class="h-8 px-3 text-xs font-semibold gap-1.5 cursor-pointer">
                            <span>{{ feature.action_label }}</span>
                            <ArrowRight class="w-3.5 h-3.5" />
                        </Button>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Detail Feature Guide Dialog -->
        <Dialog :open="isDialogOpen" @update:open="(val) => isDialogOpen = val">
            <DialogContent class="max-w-xl max-h-[85vh] overflow-y-auto p-0">
                <div v-if="selectedFeature" class="p-6 space-y-5">
                    <DialogHeader class="border-b pb-4 text-left">
                        <div class="flex items-center gap-3">
                            <div :class="['w-10 h-10 rounded-xl flex items-center justify-center font-bold text-sm shrink-0', getColorClasses(selectedFeature.color).bg]">
                                <component :is="getIconComponent(selectedFeature.icon)" class="w-5 h-5" />
                            </div>
                            <div class="space-y-0.5">
                                <Badge variant="outline" class="text-[10px] font-bold">
                                    {{ selectedFeature.tag }} • {{ selectedFeature.code }}
                                </Badge>
                                <DialogTitle class="text-lg font-bold text-foreground">
                                    Panduan {{ selectedFeature.title }}
                                </DialogTitle>
                                <DialogDescription class="text-xs text-muted-foreground">
                                    Peran Pengguna: {{ selectedFeature.target_role }}
                                </DialogDescription>
                            </div>
                        </div>
                    </DialogHeader>

                    <!-- Overview -->
                    <div class="p-3.5 rounded-lg bg-muted/40 text-xs text-muted-foreground leading-relaxed">
                        {{ selectedFeature.description }}
                    </div>

                    <!-- Steps Guide -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                            <Sparkles class="w-3.5 h-3.5 text-primary" />
                            <span>Langkah Penggunaan Fitur:</span>
                        </h4>
                        <div class="space-y-2">
                            <div
                                v-for="(step, sIdx) in selectedFeature.steps"
                                :key="sIdx"
                                class="flex items-start gap-2.5 p-2.5 rounded-lg border bg-card text-xs text-foreground"
                            >
                                <span class="w-5 h-5 rounded-full bg-primary/10 text-primary font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">
                                    {{ sIdx + 1 }}
                                </span>
                                <span class="leading-relaxed">{{ step }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Key Features Included -->
                    <div class="space-y-1.5">
                        <span class="text-xs font-bold text-foreground block">
                            Fitur Utama yang Disediakan:
                        </span>
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="(feat, fIdx) in selectedFeature.features"
                                :key="fIdx"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-muted text-xs text-foreground font-medium"
                            >
                                <CheckCircle2 class="w-3 h-3 text-emerald-500" />
                                <span>{{ feat }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="flex items-center justify-between pt-3 border-t">
                        <Button variant="outline" size="sm" @click="isDialogOpen = false" class="text-xs cursor-pointer">
                            Tutup
                        </Button>
                        <Link :href="selectedFeature.action_url" class="inline-block">
                            <Button size="sm" class="text-xs font-bold gap-1.5 cursor-pointer">
                                <span>{{ selectedFeature.action_label }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Button>
                        </Link>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
