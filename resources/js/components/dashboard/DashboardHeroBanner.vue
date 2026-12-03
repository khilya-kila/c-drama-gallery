<script setup lang="ts">
import { ArrowRight, ChevronLeft, ChevronRight, Sparkles } from '@lucide/vue';
import { computed, ref } from 'vue';
import BaseButton from '@/components/BaseButton.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { index as libraryIndex } from '@/routes/library';
import { index as scrapbookIndex } from '@/routes/scrapbook';
import type { HeroSpotlight } from '@/types';

type Props = {
    spotlights: HeroSpotlight[];
};

const props = defineProps<Props>();

const activeIndex = ref(0);

const currentSpotlight = computed(
    () => props.spotlights[activeIndex.value] ?? props.spotlights[0],
);

const prevSlide = () => {
    activeIndex.value =
        (activeIndex.value - 1 + props.spotlights.length) %
        props.spotlights.length;
};

const nextSlide = () => {
    activeIndex.value = (activeIndex.value + 1) % props.spotlights.length;
};
</script>

<template>
    <section
        aria-label="Featured C-Drama spotlight"
        class="relative overflow-hidden rounded-3xl border border-primary/25 bg-[#24131E] text-[#FAF0EB] shadow-poster"
    >
        <!-- Cinematic backdrop artwork -->
        <img
            v-if="currentSpotlight.imageUrl"
            :src="currentSpotlight.imageUrl"
            :alt="currentSpotlight.imageAlt"
            class="pointer-events-none absolute inset-0 size-full object-cover object-center transition-all duration-700"
        />

        <!-- Atmospheric scrims for crisp editorial contrast in both modes -->
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#1A0D16]/92 via-[#2B1523]/72 to-[#190D16]/55"
        />
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#160A12]/80 via-transparent to-black/15"
        />

        <!-- Ambient cherry blossom glow -->
        <div
            class="pointer-events-none absolute -top-20 -left-16 size-72 rounded-full bg-[#E59BB0]/20 blur-3xl"
        />

        <div
            class="relative flex min-h-[260px] flex-col justify-between gap-6 p-6 sm:min-h-[290px] sm:p-8 lg:flex-row lg:items-end lg:p-10"
        >
            <div class="max-w-xl space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/12 px-3.5 py-1 text-xs font-medium text-[#FCE5EC] backdrop-blur-sm"
                    >
                        <Sparkles class="size-3.5 text-[#F4B8C9]" />
                        <span>{{ currentSpotlight.eyebrow }}</span>
                    </span>
                    <StatusBadge
                        :status="currentSpotlight.status"
                        size="sm"
                        overlay
                    />
                </div>

                <div class="space-y-1">
                    <h2
                        class="font-editorial text-3xl leading-none font-semibold tracking-tight text-[#FFF7F3] sm:text-5xl"
                    >
                        {{ currentSpotlight.title }}
                    </h2>
                    <p
                        class="font-editorial text-lg tracking-wider text-[#F4C4D3]/90 sm:text-xl"
                    >
                        {{ currentSpotlight.chineseTitle }}
                    </p>
                </div>

                <p class="max-w-lg text-sm leading-relaxed text-[#F1D8DF]/90">
                    {{ currentSpotlight.subtitle }}
                </p>

                <div class="flex flex-wrap gap-1.5">
                    <GenreBadge
                        v-for="genre in currentSpotlight.genres"
                        :key="genre"
                        :genre="genre"
                        size="sm"
                        class="border-white/20 bg-white/14 text-white backdrop-blur-sm dark:border-white/20 dark:bg-white/14 dark:text-white"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <BaseButton
                        :href="libraryIndex()"
                        variant="primary"
                        size="lg"
                        class="bg-[#E8B2C2] text-[#28131D] hover:bg-[#F2C6D3]"
                    >
                        <span>Explore My Library</span>
                        <ArrowRight class="size-4" />
                    </BaseButton>
                    <BaseButton
                        :href="scrapbookIndex()"
                        variant="outline"
                        size="lg"
                        class="border-white/25 bg-white/12 text-[#FFF7F3] hover:border-white/45 hover:bg-white/22"
                    >
                        <span>Open Scrapbook</span>
                    </BaseButton>
                </div>
            </div>

            <!-- Right poetic caption & carousel controls -->
            <div
                class="flex flex-row items-center justify-between gap-4 lg:flex-col lg:items-end"
            >
                <div class="hidden max-w-xs text-right lg:block">
                    <p
                        class="font-editorial text-2xl leading-snug text-[#F9E3EA] italic"
                    >
                        {{ currentSpotlight.quote }}
                    </p>
                    <p class="mt-1 text-xs text-[#DFC2CB]/80">
                        {{ currentSpotlight.quoteCaption }}
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        @click="prevSlide"
                        aria-label="Previous spotlight"
                        class="flex size-8 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/25 text-white backdrop-blur-sm transition hover:bg-white/20"
                    >
                        <ChevronLeft class="size-4" />
                    </button>

                    <div class="flex items-center gap-1.5">
                        <button
                            v-for="(slide, index) in spotlights"
                            :key="slide.id"
                            type="button"
                            @click="activeIndex = index"
                            :aria-label="`Show spotlight ${index + 1}`"
                            :class="[
                                'h-2 cursor-pointer rounded-full transition-all',
                                activeIndex === index
                                    ? 'w-6 bg-[#F4B8C9]'
                                    : 'w-2 bg-white/40 hover:bg-white/70',
                            ]"
                        />
                    </div>

                    <button
                        type="button"
                        @click="nextSlide"
                        aria-label="Next spotlight"
                        class="flex size-8 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/25 text-white backdrop-blur-sm transition hover:bg-white/20"
                    >
                        <ChevronRight class="size-4" />
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
