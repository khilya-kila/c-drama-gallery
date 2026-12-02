<script setup lang="ts">
import { Bookmark, CheckCircle2, Play } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import type { DramaStatus } from '@/types';

type Props = {
    status: DramaStatus;
    size?: 'sm' | 'md';
    overlay?: boolean;
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    overlay: false,
});

const statusConfig: Record<
    DramaStatus,
    {
        label: string;
        classes: string;
        overlayClasses: string;
        icon: typeof Play;
    }
> = {
    watching: {
        label: 'Watching',
        classes:
            'bg-status-watching text-status-watching-foreground border-primary/25',
        overlayClasses:
            'bg-[#3A2229]/80 text-[#FCE5EC] border-[#E8B2C2]/40 backdrop-blur-md',
        icon: Play,
    },
    completed: {
        label: 'Completed',
        classes:
            'bg-status-completed text-status-completed-foreground border-[#5B8F6F]/25',
        overlayClasses:
            'bg-[#1F3A2B]/85 text-[#DDF3E4] border-[#8EC3A2]/35 backdrop-blur-md',
        icon: CheckCircle2,
    },
    plan_to_watch: {
        label: 'Plan to Watch',
        classes:
            'bg-status-plan text-status-plan-foreground border-[#7B66A4]/25',
        overlayClasses:
            'bg-[#2C213E]/82 text-[#EAE3FA] border-[#B4A0DD]/35 backdrop-blur-md',
        icon: Bookmark,
    },
};

const currentStatus = computed(() => statusConfig[props.status]);
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full border font-medium whitespace-nowrap transition-colors',
                size === 'sm'
                    ? 'px-2.5 py-0.5 text-[11px]'
                    : 'px-3 py-1 text-xs',
                overlay ? currentStatus.overlayClasses : currentStatus.classes,
                props.class,
            )
        "
    >
        <component
            :is="currentStatus.icon"
            :class="size === 'sm' ? 'size-3' : 'size-3.5'"
        />
        <span>{{ currentStatus.label }}</span>
    </span>
</template>
