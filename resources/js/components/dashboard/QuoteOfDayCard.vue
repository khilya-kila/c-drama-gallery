<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Quote, RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';
import BaseCard from '@/components/BaseCard.vue';
import { index as quotesOstIndex } from '@/routes/quotes-ost';
import type { DailyQuote } from '@/types';

type Props = {
    quotes: DailyQuote[];
};

const props = defineProps<Props>();
const currentIndex = ref(0);

const activeQuote = computed(
    () => props.quotes[currentIndex.value] ?? props.quotes[0],
);

const nextQuote = () => {
    currentIndex.value = (currentIndex.value + 1) % props.quotes.length;
};
</script>

<template>
    <BaseCard
        padding="none"
        class="relative overflow-hidden border-primary/25 bg-[#1D111A] text-[#FBF2EE]"
    >
        <img
            src="/images/quote-lantern.svg"
            alt="Night lantern rooftops"
            class="pointer-events-none absolute inset-0 size-full object-cover opacity-80"
        />
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#160B13]/95 via-[#24131E]/65 to-[#1E1019]/50"
        />

        <div class="relative space-y-3 p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <Quote class="size-4 text-[#E8B2C2]" />
                    <span
                        class="text-xs font-medium tracking-wide text-[#F4C4D3] uppercase"
                    >
                        Quote of the Day
                    </span>
                </div>

                <button
                    type="button"
                    @click="nextQuote"
                    aria-label="Next quote"
                    title="Show another quote"
                    class="flex size-7 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-white/10 text-[#FCE5EC] transition hover:bg-white/20"
                >
                    <RefreshCw class="size-3.5" />
                </button>
            </div>

            <div class="space-y-1.5">
                <p class="font-editorial text-lg leading-snug text-[#F9E3EA]">
                    {{ activeQuote.chineseLine }}
                </p>
                <p
                    class="font-editorial text-2xl leading-snug font-medium text-[#FFF7F3] italic"
                >
                    “{{ activeQuote.englishLine }}”
                </p>
            </div>

            <div
                class="flex items-center justify-between gap-2 border-t border-white/15 pt-3 text-xs text-[#DFC2CB]/85"
            >
                <span class="truncate">
                    {{ activeQuote.speaker }} • {{ activeQuote.dramaTitle }}
                </span>
                <Link
                    :href="quotesOstIndex()"
                    class="inline-flex shrink-0 items-center gap-1 font-medium text-[#F4B8C9] hover:underline"
                >
                    <span>Quotes</span>
                    <ArrowRight class="size-3" />
                </Link>
            </div>
        </div>
    </BaseCard>
</template>
