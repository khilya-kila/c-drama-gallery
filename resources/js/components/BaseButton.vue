<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { Loader2 } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

type ButtonVariant =
    | 'primary'
    | 'secondary'
    | 'soft'
    | 'outline'
    | 'ghost'
    | 'destructive';

type ButtonSize = 'sm' | 'md' | 'lg' | 'icon';

type Props = {
    variant?: ButtonVariant;
    size?: ButtonSize;
    pill?: boolean;
    href?: InertiaLinkProps['href'];
    type?: 'button' | 'submit' | 'reset';
    disabled?: boolean;
    loading?: boolean;
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'primary',
    size: 'md',
    pill: true,
    type: 'button',
    disabled: false,
    loading: false,
});

const variantClasses: Record<ButtonVariant, string> = {
    primary:
        'bg-primary text-primary-foreground shadow-sm hover:bg-primary/90 hover:shadow-md',
    secondary:
        'bg-secondary text-secondary-foreground border border-border/70 hover:bg-accent',
    soft: 'bg-blush text-blush-foreground hover:bg-blush/80',
    outline:
        'border border-border bg-card/70 text-foreground hover:border-primary/40 hover:bg-secondary/60',
    ghost: 'text-foreground/85 hover:bg-secondary/70 hover:text-foreground',
    destructive:
        'bg-destructive text-destructive-foreground shadow-xs hover:bg-destructive/90',
};

const sizeClasses: Record<ButtonSize, string> = {
    sm: 'h-8 px-3.5 text-xs',
    md: 'h-9.5 px-4.5 text-sm',
    lg: 'h-11 px-6 text-sm',
    icon: 'size-9.5 p-0',
};

const buttonClass = computed(() =>
    cn(
        'inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 font-medium whitespace-nowrap transition-all duration-200 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0',
        props.pill ? 'rounded-full' : 'rounded-xl',
        variantClasses[props.variant],
        sizeClasses[props.size],
        props.class,
    ),
);
</script>

<template>
    <Link v-if="href" :href="href" :class="buttonClass">
        <Loader2 v-if="loading" class="animate-spin" />
        <slot />
    </Link>
    <button
        v-else
        :type="type"
        :disabled="disabled || loading"
        :class="buttonClass"
    >
        <Loader2 v-if="loading" class="animate-spin" />
        <slot />
    </button>
</template>
