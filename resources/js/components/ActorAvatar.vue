<script setup lang="ts">
import { computed } from 'vue';
import { avatarImageStyle } from '@/lib/avatarPosition';
import { cn } from '@/lib/utils';
import type { AvatarPosition } from '@/types';

type Props = {
    src?: string | null;
    alt: string;
    fallback?: string;
    position?: AvatarPosition | null;
    loading?: 'lazy' | 'eager';
    class?: string;
    fallbackClass?: string;
};

const props = withDefaults(defineProps<Props>(), {
    src: null,
    fallback: undefined,
    position: null,
    loading: 'lazy',
    class: '',
    fallbackClass: 'text-sm',
});

const initials = computed(
    () => props.fallback || props.alt.slice(0, 2).toUpperCase(),
);

const imgStyle = computed(() => avatarImageStyle(props.position));
</script>

<template>
    <div
        :class="
            cn(
                'flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-secondary',
                props.class,
            )
        "
    >
        <img
            v-if="src"
            :src="src"
            :alt="alt"
            :loading="loading"
            class="size-full object-cover"
            :style="imgStyle"
        />
        <span
            v-else
            :class="
                cn(
                    'font-editorial font-semibold text-secondary-foreground',
                    props.fallbackClass,
                )
            "
        >
            {{ initials }}
        </span>
    </div>
</template>
