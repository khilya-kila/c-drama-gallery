<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

type CardVariant = 'default' | 'elevated' | 'blush' | 'poster';
type CardPadding = 'none' | 'sm' | 'md' | 'lg';

type Props = {
    variant?: CardVariant;
    padding?: CardPadding;
    interactive?: boolean;
    as?: 'div' | 'article' | 'section';
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'default',
    padding: 'md',
    interactive: false,
    as: 'div',
});

const variantClasses: Record<CardVariant, string> = {
    default: 'border border-border/80 bg-card text-card-foreground shadow-card',
    elevated:
        'border border-border/70 bg-card text-card-foreground shadow-card-hover',
    blush: 'border border-primary/20 bg-gradient-to-br from-blush/90 via-card to-secondary/70 text-card-foreground shadow-card',
    poster: 'overflow-hidden border border-border/70 bg-card text-card-foreground shadow-poster',
};

const paddingClasses: Record<CardPadding, string> = {
    none: 'p-0',
    sm: 'p-3.5',
    md: 'p-5',
    lg: 'p-6 sm:p-7',
};

const cardClass = computed(() =>
    cn(
        'rounded-2xl transition-all duration-250',
        variantClasses[props.variant],
        paddingClasses[props.padding],
        props.interactive &&
            'hover:-translate-y-0.5 hover:border-primary/35 hover:shadow-card-hover',
        props.class,
    ),
);
</script>

<template>
    <component :is="as" :class="cardClass">
        <div v-if="$slots.media" class="overflow-hidden">
            <slot name="media" />
        </div>
        <div v-if="$slots.header" class="mb-3">
            <slot name="header" />
        </div>
        <slot />
        <div v-if="$slots.footer" class="mt-4">
            <slot name="footer" />
        </div>
    </component>
</template>
