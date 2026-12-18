<script setup lang="ts">
import { ArrowRight, ChevronLeft, ChevronRight, Sparkles } from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import BaseButton from '@/components/BaseButton.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { withDetailSource } from '@/lib/detailNavigation';
import { show as showDrama } from '@/routes/dramas';
import { index as libraryIndex } from '@/routes/library';
import { index as scrapbookIndex } from '@/routes/scrapbook';
import type { HeroSpotlight } from '@/types';

type Props = {
    spotlights: HeroSpotlight[];
};

const props = defineProps<Props>();

const activeIndex = ref(0);
const synopsisDialogOpen = ref(false);
const synopsisRef = ref<HTMLElement | null>(null);
const isSynopsisTruncated = ref(false);

const currentSpotlight = computed(
    () => props.spotlights[activeIndex.value] ?? props.spotlights[0],
);

const checkSynopsisOverflow = () => {
    const el = synopsisRef.value;
    if (!el) {
        isSynopsisTruncated.value = false;
        return;
    }

    isSynopsisTruncated.value = el.scrollHeight > el.clientHeight + 1;
};

let resizeObserver: ResizeObserver | null = null;

watch(synopsisRef, (el, prevEl) => {
    if (resizeObserver && prevEl) {
        resizeObserver.unobserve(prevEl);
    }
    if (resizeObserver && el) {
        resizeObserver.observe(el);
    }
    void nextTick(checkSynopsisOverflow);
});

onMounted(() => {
    if (typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(() => {
            checkSynopsisOverflow();
        });
        if (synopsisRef.value) {
            resizeObserver.observe(synopsisRef.value);
        }
    }

    void nextTick(checkSynopsisOverflow);
});

onBeforeUnmount(() => {
    resizeObserver?.disconnect();
});

watch(
    () => [currentSpotlight.value?.id, currentSpotlight.value?.subtitle],
    async () => {
        await nextTick();
        checkSynopsisOverflow();
    },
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
        class="relative h-[480px] overflow-hidden rounded-3xl border border-primary/25 bg-[#1A0D16] text-[#FAF0EB] shadow-poster sm:h-[420px] lg:h-[414px]"
    >
        <!-- Cinematic backdrop artwork: fixed 16:9 (736x414) frame on desktop to match majority uploads without upscaling -->
        <div
            class="pointer-events-none absolute inset-0 lg:right-0 lg:left-auto lg:w-[736px]"
        >
            <img
                v-if="currentSpotlight.imageUrl"
                :src="currentSpotlight.imageUrl"
                :alt="currentSpotlight.imageAlt"
                class="size-full object-cover object-center transition-all duration-700"
            />
            <div
                class="hidden lg:absolute lg:inset-y-0 lg:left-0 lg:block lg:w-56 lg:bg-gradient-to-r lg:from-[#1A0D16] lg:via-[#1A0D16]/75 lg:to-transparent"
            />
        </div>

        <!-- Atmospheric scrims for crisp editorial contrast in both modes -->
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#1A0D16]/95 via-[#2B1523]/72 to-[#190D16]/45 lg:from-[#1A0D16] lg:via-[#1A0D16]/60 lg:via-45% lg:to-transparent"
        />
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#160A12]/75 via-transparent to-black/10"
        />

        <!-- Ambient cherry blossom glow -->
        <div
            class="pointer-events-none absolute -top-20 -left-16 size-72 rounded-full bg-[#E59BB0]/20 blur-3xl"
        />

        <div
            class="relative flex h-full flex-col justify-between gap-4 p-6 sm:gap-6 sm:p-8 lg:flex-row lg:items-end lg:px-10 lg:py-8"
        >
            <div class="max-w-xl min-w-0 space-y-2 sm:space-y-3">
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
                        class="font-editorial line-clamp-2 text-3xl leading-[1.08] font-semibold tracking-tight text-[#FFF7F3] sm:text-4xl lg:text-[44px]"
                    >
                        {{ currentSpotlight.title }}
                    </h2>
                    <p
                        v-if="currentSpotlight.chineseTitle"
                        class="font-editorial line-clamp-1 text-lg tracking-wider text-[#F4C4D3]/90 sm:text-xl"
                    >
                        {{ currentSpotlight.chineseTitle }}
                    </p>
                </div>

                <div v-if="currentSpotlight.subtitle" class="space-y-1">
                    <p
                        ref="synopsisRef"
                        class="line-clamp-3 max-w-lg text-sm leading-relaxed text-[#F1D8DF]/90"
                    >
                        {{ currentSpotlight.subtitle }}
                    </p>
                    <button
                        v-if="isSynopsisTruncated"
                        type="button"
                        @click="synopsisDialogOpen = true"
                        class="inline-flex cursor-pointer items-center gap-1 text-xs font-medium text-[#F4B8C9] underline-offset-4 transition hover:text-[#FCE5EC] hover:underline"
                    >
                        <span>Read more</span>
                    </button>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <GenreBadge
                        v-for="genre in currentSpotlight.genres"
                        :key="genre"
                        :genre="genre"
                        size="sm"
                        class="border-white/20 bg-white/14 text-white backdrop-blur-sm dark:border-white/20 dark:bg-white/14 dark:text-white"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-1 sm:gap-3">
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
                class="flex shrink-0 flex-row items-center justify-between gap-4 lg:flex-col lg:items-end"
            >
                <div class="hidden max-w-xs text-right lg:block">
                    <p
                        class="font-editorial line-clamp-4 text-xl leading-snug text-[#F9E3EA] italic lg:text-2xl"
                    >
                        {{ currentSpotlight.quote }}
                    </p>
                    <p class="mt-1 line-clamp-1 text-xs text-[#DFC2CB]/80">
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

        <!-- Full Synopsis Read More Dialog -->
        <Dialog
            :open="synopsisDialogOpen"
            @update:open="synopsisDialogOpen = $event"
        >
            <DialogContent
                class="max-h-[85vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground shadow-card-hover sm:max-w-lg"
            >
                <DialogHeader>
                    <div class="flex flex-wrap items-center gap-2 pr-6">
                        <StatusBadge
                            :status="currentSpotlight.status"
                            size="sm"
                        />
                        <span class="text-xs font-medium text-muted-foreground">
                            {{ currentSpotlight.eyebrow }}
                        </span>
                    </div>
                    <DialogTitle
                        class="font-editorial pt-1 text-2xl leading-tight font-semibold text-foreground sm:text-3xl"
                    >
                        {{ currentSpotlight.title }}
                    </DialogTitle>
                    <DialogDescription
                        v-if="currentSpotlight.chineseTitle"
                        class="font-editorial text-base text-muted-foreground"
                    >
                        {{ currentSpotlight.chineseTitle }}
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4">
                    <div
                        v-if="currentSpotlight.genres.length > 0"
                        class="flex flex-wrap gap-1.5"
                    >
                        <GenreBadge
                            v-for="genre in currentSpotlight.genres"
                            :key="genre"
                            :genre="genre"
                            size="sm"
                        />
                    </div>

                    <p
                        class="text-sm leading-relaxed whitespace-pre-line text-foreground/90"
                    >
                        {{ currentSpotlight.subtitle }}
                    </p>

                    <blockquote
                        v-if="currentSpotlight.quote"
                        class="rounded-xl border border-border/70 bg-muted/50 px-4 py-3"
                    >
                        <p
                            class="font-editorial text-lg leading-snug text-foreground italic"
                        >
                            {{ currentSpotlight.quote }}
                        </p>
                        <footer
                            v-if="currentSpotlight.quoteCaption"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            {{ currentSpotlight.quoteCaption }}
                        </footer>
                    </blockquote>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <BaseButton
                        v-if="currentSpotlight.dramaId"
                        :href="
                            withDetailSource(
                                showDrama(currentSpotlight.dramaId),
                                'home',
                            )
                        "
                        variant="primary"
                        size="sm"
                    >
                        <span>View Drama Details</span>
                        <ArrowRight class="size-3.5" />
                    </BaseButton>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="synopsisDialogOpen = false"
                    >
                        Close
                    </BaseButton>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </section>
</template>
