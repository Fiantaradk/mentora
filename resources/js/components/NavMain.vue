<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

withDefaults(
    defineProps<{
        items: NavItem[];
        masters?: NavItem[];
    }>(),
    {
        masters: () => [],
    }
);

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>Menu</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span class="text-xs font-medium">{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>

        <template v-if="masters && masters.length > 0">
            <SidebarGroupLabel>Master Data</SidebarGroupLabel>
            <SidebarMenu>
                <SidebarMenuItem v-for="master in masters" :key="master.title">
                    <SidebarMenuButton
                        as-child
                        :is-active="isCurrentUrl(master.href)"
                        :tooltip="master.title"
                    >
                        <Link :href="master.href">
                            <component :is="master.icon" />
                            <span class="text-xs font-medium">{{ master.title }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </template>
    </SidebarGroup>
</template>
