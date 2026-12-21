<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type NotificationItem = {
    id: string;
    category: string;
    title: string;
    message: string;
    nomor_surat: string | null;
    url: string | null;
    is_read: boolean;
    created_at_human: string;
};

const page = usePage();

const unreadCount = computed(() => page.props.notifications?.unread_count ?? 0);
const items = computed<NotificationItem[]>(() => page.props.notifications?.items ?? []);

function openNotification(item: NotificationItem) {
    router.post(
        `/notifications/${item.id}/read`,
        {},
        {
            preserveScroll: true,
        },
    );
}

function markAllAsRead() {
    router.post(
        '/notifications/read-all',
        {},
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                class="relative h-9 w-9 p-0 cursor-pointer"
                aria-label="Notifikasi"
            >
                <Bell class="h-4 w-4" />
                <span
                    v-if="unreadCount > 0"
                    class="absolute -right-1 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold leading-none text-primary-foreground"
                >
                    {{ unreadCount > 9 ? '9+' : unreadCount }}
                </span>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" class="w-80 p-0 sm:w-96">
            <div class="flex items-center justify-between border-b border-border px-3.5 py-2.5">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-foreground">Notifikasi</span>
                    <span
                        v-if="unreadCount > 0"
                        class="rounded bg-muted px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground"
                    >
                        {{ unreadCount }} baru
                    </span>
                </div>

                <button
                    v-if="unreadCount > 0"
                    type="button"
                    class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground cursor-pointer"
                    @click="markAllAsRead"
                >
                    <CheckCheck class="h-3.5 w-3.5" />
                    <span>Tandai semua dibaca</span>
                </button>
            </div>

            <div class="max-h-80 overflow-y-auto divide-y divide-border">
                <div
                    v-if="items.length === 0"
                    class="flex flex-col items-center justify-center gap-1.5 px-4 py-8 text-center text-muted-foreground"
                >
                    <Bell class="h-5 w-5 opacity-40" />
                    <p class="text-xs">Belum ada notifikasi.</p>
                </div>

                <button
                    v-for="item in items"
                    :key="item.id"
                    type="button"
                    class="block w-full px-3.5 py-3 text-left transition-colors hover:bg-muted/60 cursor-pointer"
                    :class="{ 'bg-muted/35': !item.is_read }"
                    @click="openNotification(item)"
                >
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-xs font-semibold text-foreground">
                            {{ item.title }}
                        </span>
                        <span
                            v-if="!item.is_read"
                            class="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary"
                        />
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                        {{ item.message }}
                    </p>
                    <p class="mt-1.5 text-[11px] text-muted-foreground/80">
                        {{ item.created_at_human }}
                    </p>
                </button>
            </div>
        </DropdownMenuContent>
    </DropdownMenu>
</template>

