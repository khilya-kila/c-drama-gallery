<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

type Props = {
    genre: string;
    active?: boolean;
    clickable?: boolean;
    showIcon?: boolean;
    size?: 'sm' | 'md';
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    active: false,
    clickable: false,
    showIcon: false,
    size: 'md',
});

const toneByGenre: Record<string, string> = {
    romance:
        'bg-[#F8E2E9] text-[#8E3F57] border-[#E7BDCB] dark:bg-[#3D222E] dark:text-[#F4C2D1] dark:border-[#DF9FB2]/30',
    historical:
        'bg-[#F4EAD8] text-[#7A5930] border-[#DFCCA8] dark:bg-[#352A1D] dark:text-[#EAD2A8] dark:border-[#D4B07A]/30',
    fantasy:
        'bg-[#ECE4F6] text-[#5C4487] border-[#D3C3EB] dark:bg-[#2C223D] dark:text-[#D9CAFA] dark:border-[#A98FE0]/30',
    modern: 'bg-[#E4EEF5] text-[#355E7A] border-[#C1D8E8] dark:bg-[#1E2E3B] dark:text-[#BDD9EE] dark:border-[#8BB9D9]/30',
    xianxia:
        'bg-[#EFE3F3] text-[#6E3D7E] border-[#DAC1E3] dark:bg-[#34203B] dark:text-[#E5C6F0] dark:border-[#C290D4]/30',
    wuxia: 'bg-[#E4EFEA] text-[#33614E] border-[#C1DBD0] dark:bg-[#1E332B] dark:text-[#BCE0D0] dark:border-[#8BC4AD]/30',
    suspense:
        'bg-[#ECE8EE] text-[#4F4359] border-[#D0C7D6] dark:bg-[#2B2433] dark:text-[#D8CFE3] dark:border-[#A798BA]/30',
    comedy: 'bg-[#FAF0DB] text-[#805C22] border-[#EAD7AD] dark:bg-[#382E1B] dark:text-[#F0D9A3] dark:border-[#D6B872]/30',
    drama: 'bg-secondary text-secondary-foreground border-border dark:bg-secondary dark:text-secondary-foreground',
};

const badgeTone = computed(() => {
    if (props.active) {
        return 'bg-primary text-primary-foreground border-primary shadow-xs';
    }

    const key = props.genre.trim().toLowerCase();

    return (
        toneByGenre[key] ??
        'bg-secondary/85 text-secondary-foreground border-border'
    );
});
</script>

<template>
    <component
        :is="clickable ? 'button' : 'span'"
        :type="clickable ? 'button' : undefined"
        :class="
            cn(
                'inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full border font-medium whitespace-nowrap transition-all duration-200',
                size === 'sm'
                    ? 'px-2.5 py-0.5 text-[11px]'
                    : 'px-3 py-1 text-xs',
                clickable &&
                    'cursor-pointer hover:-translate-y-0.5 hover:shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-95',
                badgeTone,
                props.class,
            )
        "
    >
        <Sparkles v-if="showIcon" class="size-3 opacity-75" />
        <span>{{ genre }}</span>
    </component>
</template>
