<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { mainNavConfig, masterNavConfig } from '@/config/navigation';
import type { NavItem } from '@/types';

const page = usePage();

const activeRoleName = computed(() =>
    ((page.props.auth as any)?.active_role?.name || '').toLowerCase()
);

const capabilities = computed<Record<string, boolean>>(() =>
    ((page.props.auth as any)?.capabilities || {})
);

const filterByRoleAndCapability = (items: typeof mainNavConfig) => {
    return items.filter((item) => {
        if (item.roles && item.roles.length > 0 && !item.roles.includes(activeRoleName.value)) {
            return false;
        }
        if (item.capability && !capabilities.value[item.capability]) {
            return false;
        }
        return true;
    }) as NavItem[];
};

const mainNavItems = computed<NavItem[]>(() => filterByRoleAndCapability(mainNavConfig));

const masterNavItems = computed<NavItem[]>(() => filterByRoleAndCapability(masterNavConfig));

const footerNavItems: NavItem[] = [];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child size="lg">
                        <Link :href="dashboard()">
                            <div class="flex items-center gap-3">
                                <img src="/image/logo.png" alt="Logo" class="h-8 w-auto" />
                                <div class="flex flex-col">
                                    <b>MENTORA V2</b>
                                    <span class="font-italic text-xs">KP & TA</span>
                                </div>
                            </div>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" :masters="masterNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
