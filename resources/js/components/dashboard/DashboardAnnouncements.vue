<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Bell,
    Calendar,
    ChevronRight,
    Info,
    User,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export interface AnnouncementItem {
    id: number;
    category: string;
    category_label: string;
    badge_variant?: 'default' | 'secondary' | 'destructive' | 'outline';
    title: string;
    date: string;
    author: string;
    excerpt: string;
    content: string;
    action_url?: string;
    action_label?: string;
}

const props = withDefaults(
    defineProps<{
        announcements?: AnnouncementItem[];
    }>(),
    {
        announcements: () => [],
    },
);

const activeCategory = ref<string>('semua');
const selectedAnnouncement = ref<AnnouncementItem | null>(null);
const isDialogOpen = ref<boolean>(false);

const openDetail = (item: AnnouncementItem) => {
    selectedAnnouncement.value = item;
    isDialogOpen.value = true;
};

const filteredAnnouncements = computed(() => {
    if (activeCategory.value === 'semua') {
        return props.announcements;
    }

    return props.announcements.filter((a) => a.category === activeCategory.value);
});

const categories = [
    { key: 'semua', label: 'Semua' },
    { key: 'penting', label: 'Penting' },
    { key: 'jadwal', label: 'Jadwal & Deadline' },
    { key: 'panduan', label: 'Panduan Sistem' },
    { key: 'informasi', label: 'Informasi' },
];
</script>

<template>
    <div class="space-y-4">
        <!-- Section Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="p-2 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 shrink-0">
                    <Bell class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                        <span>Papan Pengumuman & Informasi</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                            {{ announcements.length }} Info
                        </span>
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Pengumuman resmi, jadwal penting, dan ketentuan pelaksanaan akademik.
                    </p>
                </div>
            </div>

            <!-- Category Filter Pills -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0">
                <button
                    v-for="cat in categories"
                    :key="cat.key"
                    type="button"
                    @click="activeCategory = cat.key"
                    :class="[
                        'px-2.5 py-1 text-[11px] font-semibold rounded-lg transition-all shrink-0 cursor-pointer',
                        activeCategory === cat.key
                            ? 'bg-primary text-primary-foreground shadow-2xs'
                            : 'bg-muted/70 text-muted-foreground hover:bg-muted hover:text-foreground'
                    ]"
                >
                    {{ cat.label }}
                </button>
            </div>
        </div>

        <!-- Announcement Cards Grid -->
        <div v-if="filteredAnnouncements.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            <div
                v-for="item in filteredAnnouncements"
                :key="item.id"
                @click="openDetail(item)"
                class="group p-4 rounded-xl border bg-card hover:border-primary/50 transition-all duration-200 shadow-2xs hover:shadow-xs cursor-pointer flex flex-col justify-between space-y-3"
            >
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Badge
                                :variant="item.badge_variant || 'default'"
                                class="text-[10px] uppercase font-bold tracking-wider"
                            >
                                {{ item.category_label }}
                            </Badge>
                            <span class="text-[11px] text-muted-foreground flex items-center gap-1">
                                <Calendar class="w-3 h-3" />
                                {{ item.date }}
                            </span>
                        </div>

                        <span class="text-[11px] text-muted-foreground flex items-center gap-1">
                            <User class="w-3 h-3" />
                            {{ item.author }}
                        </span>
                    </div>

                    <h3 class="text-sm font-bold text-foreground group-hover:text-primary transition-colors leading-snug">
                        {{ item.title }}
                    </h3>

                    <p class="text-xs text-muted-foreground line-clamp-2 leading-relaxed">
                        {{ item.excerpt }}
                    </p>
                </div>

                <div class="pt-2 border-t flex items-center justify-between text-xs font-semibold text-primary">
                    <span class="text-[11px] text-muted-foreground group-hover:text-foreground">Baca Rincian Lengkap</span>
                    <ChevronRight class="w-4 h-4 group-hover:translate-x-1 transition-transform" />
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-else class="p-8 rounded-xl border border-dashed bg-card/50 text-center space-y-2">
            <Info class="w-6 h-6 text-muted-foreground mx-auto" />
            <p class="text-xs text-muted-foreground">Tidak ada pengumuman dalam kategori ini.</p>
        </div>

        <!-- Detail Announcement Dialog -->
        <Dialog :open="isDialogOpen" @update:open="(val) => isDialogOpen = val">
            <DialogContent class="max-w-xl max-h-[85vh] overflow-y-auto p-0">
                <div v-if="selectedAnnouncement" class="p-6 space-y-5">
                    <DialogHeader class="border-b pb-4 text-left">
                        <div class="flex items-center gap-2 mb-2">
                            <Badge :variant="selectedAnnouncement.badge_variant || 'default'" class="text-[10px] uppercase font-bold">
                                {{ selectedAnnouncement.category_label }}
                            </Badge>
                            <span class="text-xs text-muted-foreground flex items-center gap-1">
                                <Calendar class="w-3.5 h-3.5" />
                                {{ selectedAnnouncement.date }}
                            </span>
                        </div>
                        <DialogTitle class="text-lg font-bold text-foreground leading-snug">
                            {{ selectedAnnouncement.title }}
                        </DialogTitle>
                        <DialogDescription class="text-xs text-muted-foreground flex items-center gap-1.5 mt-1">
                            <User class="w-3.5 h-3.5" />
                            Diterbitkan oleh: <span class="font-semibold text-foreground">{{ selectedAnnouncement.author }}</span>
                        </DialogDescription>
                    </DialogHeader>

                    <!-- Content Body -->
                    <div class="text-xs text-muted-foreground space-y-3 leading-relaxed whitespace-pre-line">
                        {{ selectedAnnouncement.content }}
                    </div>

                    <!-- Footer Action -->
                    <div class="flex items-center justify-between pt-3 border-t">
                        <Button variant="outline" size="sm" @click="isDialogOpen = false" class="text-xs cursor-pointer">
                            Tutup
                        </Button>
                        <Link
                            v-if="selectedAnnouncement.action_url"
                            :href="selectedAnnouncement.action_url"
                            class="inline-block"
                        >
                            <Button size="sm" class="text-xs font-bold gap-1.5 cursor-pointer">
                                <span>{{ selectedAnnouncement.action_label || 'Buka Halaman Terkait' }}</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Button>
                        </Link>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
