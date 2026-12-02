<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { cn } from '@/lib/utils';

type Props = {
    size?: 'sm' | 'md';
    showLabel?: boolean;
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    showLabel: false,
});

const { resolvedAppearance, updateAppearance } = useAppearance();

const isDark = computed(() => resolvedAppearance.value === 'dark');

const toggleTheme = () => {
    updateAppearance(isDark.value ? 'light' : 'dark');
};
</script>

<template>
    <button
        type="button"
        @click="toggleTheme"
        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
        :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
        :class="
            cn(
                'inline-flex cursor-pointer items-center justify-center gap-2 rounded-full border border-border bg-card/90 text-foreground shadow-xs transition-all duration-200 hover:border-primary/40 hover:bg-secondary/80 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-95',
                size === 'sm' ? 'h-8 px-2.5 text-xs' : 'h-9.5 px-3 text-sm',
                !showLabel && (size === 'sm' ? 'w-8 px-0' : 'w-9.5 px-0'),
                props.class,
            )
        "
    >
        <Sun v-if="isDark" class="size-4 text-primary transition-transform" />
        <Moon v-else class="size-4 text-primary transition-transform" />
        <span v-if="showLabel" class="font-medium">
            {{ isDark ? 'Light' : 'Dark' }}
        </span>
    </button>
</template>
