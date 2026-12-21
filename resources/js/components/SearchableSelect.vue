<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import { ChevronDown, Check, Search, X } from '@lucide/vue';

export interface OptionItem {
    value: string | number;
    label: string;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue: string | number | null | undefined;
        options?: OptionItem[];
        placeholder?: string;
        disabled?: boolean;
        error?: string | boolean;
        triggerClass?: string;
    }>(),
    {
        options: () => [],
        placeholder: 'Pilih...',
        disabled: false,
    }
);

const emit = defineEmits(['update:modelValue']);

const isOpen = ref(false);
const searchQuery = ref('');
const containerRef = ref<HTMLElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);

const selectedOption = computed(() => {
    if (props.modelValue === null || props.modelValue === undefined || props.modelValue === '') {
        return undefined;
    }
    return props.options.find((opt) => String(opt.value) === String(props.modelValue));
});

const filteredOptions = computed(() => {
    if (!searchQuery.value.trim()) return props.options;
    const query = searchQuery.value.toLowerCase();
    return props.options.filter((opt) =>
        opt.label.toLowerCase().includes(query)
    );
});

function toggleDropdown() {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        searchQuery.value = '';
        nextTick(() => {
            searchInputRef.value?.focus();
        });
    }
}

function selectOption(opt: OptionItem) {
    if (opt.disabled) return;
    emit('update:modelValue', opt.value);
    isOpen.value = false;
    searchQuery.value = '';
}

function clearSelection(e: MouseEvent) {
    e.stopPropagation();
    emit('update:modelValue', '');
    isOpen.value = false;
}

function handleClickOutside(event: MouseEvent) {
    if (containerRef.value && !containerRef.value.contains(event.target as Node)) {
        isOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div ref="containerRef" class="relative w-full min-w-0" @keydown.esc="isOpen = false">
        <button
            type="button"
            @click="toggleDropdown"
            :disabled="disabled"
            :title="selectedOption?.label || placeholder"
            class="grid w-full min-w-0 grid-cols-[1fr_auto] items-center rounded-md border px-3 py-2 text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary bg-background text-foreground cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed overflow-hidden"
            :class="[
                error ? 'border-red-500' : 'border-input',
                isOpen ? 'ring-2 ring-primary border-primary' : '',
                triggerClass || ''
            ]"
        >
            <span v-if="selectedOption" class="truncate min-w-0 text-left font-medium text-foreground block">
                {{ selectedOption.label }}
            </span>
            <span v-else class="truncate min-w-0 text-left text-muted-foreground block">
                {{ placeholder }}
            </span>

            <div class="flex items-center gap-1 ml-2 shrink-0 justify-end">
                <span
                    v-if="selectedOption && !disabled"
                    role="button"
                    tabindex="0"
                    @click.stop="clearSelection"
                    class="text-muted-foreground hover:text-foreground rounded p-0.5 cursor-pointer inline-flex items-center"
                    title="Hapus pilihan"
                >
                    <X class="h-3.5 w-3.5" />
                </span>
                <ChevronDown class="h-4 w-4 text-muted-foreground transition-transform duration-200 shrink-0" :class="{ 'rotate-180': isOpen }" />
            </div>
        </button>

        <!-- Dropdown Popover -->
        <div
            v-if="isOpen"
            class="absolute z-50 mt-1 w-full max-w-full rounded-md border bg-popover text-popover-foreground shadow-md outline-none animate-in fade-in-80 overflow-hidden"
        >
            <div class="p-2 border-b flex items-center gap-2 min-w-0">
                <Search class="h-4 w-4 text-muted-foreground shrink-0" />
                <input
                    ref="searchInputRef"
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari..."
                    class="w-full text-sm bg-transparent outline-none placeholder:text-muted-foreground text-foreground min-w-0"
                />
            </div>

            <ul class="max-h-60 overflow-y-auto overflow-x-hidden py-1 text-sm">
                <li
                    v-for="opt in filteredOptions"
                    :key="opt.value"
                    @click="!opt.disabled && selectOption(opt)"
                    :title="opt.label"
                    class="grid grid-cols-[1fr_auto] items-center px-3 py-2 transition-colors min-w-0"
                    :class="[
                        opt.disabled
                            ? 'opacity-40 cursor-not-allowed bg-muted/40 text-muted-foreground select-none'
                            : 'cursor-pointer hover:bg-accent hover:text-accent-foreground',
                        String(opt.value) === String(modelValue) ? 'bg-accent/60 font-medium' : ''
                    ]"
                >
                    <span class="truncate min-w-0 pr-2 text-left block">{{ opt.label }}</span>
                    <Check v-if="String(opt.value) === String(modelValue)" class="h-4 w-4 text-primary shrink-0 ml-auto" />
                </li>
                <li v-if="filteredOptions.length === 0" class="px-3 py-2 text-xs text-center text-muted-foreground">
                    Tidak ada pilihan ditemukan.
                </li>
            </ul>
        </div>
    </div>
</template>
