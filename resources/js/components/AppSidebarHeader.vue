<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import { SidebarTrigger, SidebarMenuButton } from '@/components/ui/sidebar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/composables/useAppearance';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Calendar, Check, ChevronDown, Monitor, Moon, Settings2, Sun } from '@lucide/vue';
import { computed } from 'vue';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const { appearance, resolvedAppearance, updateAppearance } = useAppearance();

const page = usePage();
const koordinatorPeriode = computed(() => page.props.koordinator_periode ?? null);

function switchKoordinatorPeriode(periodeId: number | 'all') {
    router.post(
        '/koordinator/switch-periode',
        { periode_id: periodeId },
        { preserveScroll: true },
    );
}
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4">
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <div class="ml-auto flex items-center gap-3">
            <!-- Quick Switcher Periode Kerja Koordinator -->
            <DropdownMenu v-if="koordinatorPeriode">
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-9 gap-2 text-xs font-medium cursor-pointer"
                        :class="{
                            'border-amber-500/50 bg-amber-500/5 text-amber-700 dark:text-amber-300': !koordinatorPeriode.is_system_active,
                        }"
                    >
                        <Calendar class="h-3.5 w-3.5 shrink-0" />
                        <span class="hidden sm:inline text-muted-foreground">Periode:</span>
                        <span class="max-w-[165px] truncate font-semibold">{{ koordinatorPeriode.selected_label }}</span>
                        <ChevronDown class="h-3.5 w-3.5 opacity-60" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-64">
                    <DropdownMenuLabel class="text-xs font-semibold">
                        Periode Kerja Koordinator
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        class="cursor-pointer justify-between text-xs"
                        @click="switchKoordinatorPeriode('all')"
                    >
                        <span>Semua Periode</span>
                        <Check v-if="koordinatorPeriode.is_all" class="h-3.5 w-3.5 text-primary" />
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        v-for="period in koordinatorPeriode.options"
                        :key="period.id"
                        class="cursor-pointer justify-between gap-2 text-xs"
                        @click="switchKoordinatorPeriode(period.id)"
                    >
                        <span class="flex items-center gap-1.5 truncate">
                            <span class="truncate">{{ period.label }}</span>
                            <span
                                v-if="period.is_active"
                                class="rounded bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300"
                            >
                                Aktif
                            </span>
                        </span>
                        <Check
                            v-if="!koordinatorPeriode.is_all && koordinatorPeriode.selected === period.id"
                            class="h-3.5 w-3.5 shrink-0 text-primary"
                        />
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem as-child class="cursor-pointer text-xs">
                        <Link href="/settings/koordinator-periode" class="flex items-center gap-2">
                            <Settings2 class="h-3.5 w-3.5" />
                            <span>Pengaturan Periode...</span>
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <!-- Notifikasi In-App -->
            <NotificationBell />

            <!-- Atur Tema / Theme Switcher -->
            <div class="flex items-center gap-1 border border-border p-1 rounded-md bg-background w-fit">
                <!-- Tombol Light -->
                <Button variant="ghost" size="sm" class="h-8 w-8 p-0 cursor-pointer"
                    :class="{ 'bg-muted text-amber-500': appearance === 'light' }" @click="updateAppearance('light')">
                    <Sun class="h-4 w-4 text-amber-500" />
                    <span class="sr-only">Light</span>
                </Button>

                <!-- Tombol Dark -->
                <Button variant="ghost" size="sm" class="h-8 w-8 p-0 cursor-pointer"
                    :class="{ 'bg-muted text-blue-400': appearance === 'dark' }" @click="updateAppearance('dark')">
                    <Moon class="h-4 w-4 text-blue-400" />
                    <span class="sr-only">Dark</span>
                </Button>

                <!-- Tombol System -->
                <Button variant="ghost" size="sm" class="h-8 w-8 p-0 cursor-pointer"
                    :class="{ 'bg-muted text-neutral-500': appearance === 'system' }"
                    @click="updateAppearance('system')">
                    <Monitor class="h-4 w-4 text-neutral-500" />
                    <span class="sr-only">System</span>
                </Button>
            </div>



        </div>
    </header>
</template>
