<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, BookOpenText } from '@lucide/vue';
import BaseCard from '@/components/BaseCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { withDetailSource, type DetailSource } from '@/lib/detailNavigation';
import { index as reviewsIndex, show as showReview } from '@/routes/reviews';
import type { DramaReviewPreview } from '@/types';

type Props = {
    reviews: DramaReviewPreview[];
    source: DetailSource;
};

defineProps<Props>();
</script>

<template>
    <section class="space-y-4" aria-labelledby="latest-reviews-heading">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span
                    class="flex size-7 items-center justify-center rounded-full bg-blush text-blush-foreground"
                >
                    <BookOpenText class="size-3.5 text-primary" />
                </span>
                <h2
                    id="latest-reviews-heading"
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    Latest Reviews
                </h2>
            </div>

            <Link
                :href="reviewsIndex()"
                class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
            >
                <span>See all</span>
                <ArrowRight class="size-3.5" />
            </Link>
        </div>

        <div v-if="reviews.length > 0" class="space-y-4">
            <Link
                v-for="review in reviews"
                :key="review.id"
                :href="withDetailSource(showReview(review.id), source)"
                class="group block rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <BaseCard interactive padding="md" class="cursor-pointer">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-[104px_minmax(0,1fr)_172px]"
                    >
                        <!-- Distinct Drama Poster -->
                        <div
                            class="relative h-36 w-full overflow-hidden rounded-xl bg-secondary shadow-xs md:h-full md:min-h-[136px]"
                        >
                            <img
                                v-if="review.posterUrl"
                                :src="review.posterUrl"
                                :alt="`${review.dramaTitle} poster`"
                                class="size-full object-cover"
                                loading="lazy"
                            />
                            <div
                                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"
                            />
                            <div class="absolute bottom-2 left-2">
                                <StatusBadge
                                    :status="review.status"
                                    size="sm"
                                    overlay
                                />
                            </div>
                        </div>

                        <!-- Editorial Review Body (zero numerical ratings) -->
                        <div
                            class="flex min-w-0 flex-col justify-between gap-3"
                        >
                            <div class="space-y-1.5">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <div class="flex items-baseline gap-2">
                                        <h3
                                            class="font-editorial text-2xl leading-tight font-semibold text-foreground"
                                        >
                                            {{ review.dramaTitle }}
                                        </h3>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ review.chineseTitle }}
                                        </span>
                                    </div>
                                    <span
                                        class="rounded-full bg-blush px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground"
                                    >
                                        {{ review.moodTag }}
                                    </span>
                                </div>

                                <p
                                    class="font-editorial text-base font-medium text-primary italic"
                                >
                                    {{ review.headline }}
                                </p>

                                <p
                                    class="line-clamp-3 text-sm leading-relaxed text-muted-foreground"
                                >
                                    {{ review.excerpt }}
                                </p>
                            </div>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 pt-1"
                            >
                                <div class="flex flex-wrap gap-1.5">
                                    <GenreBadge
                                        v-for="genre in review.genres"
                                        :key="genre"
                                        :genre="genre"
                                        size="sm"
                                    />
                                </div>
                                <span class="text-[11px] text-muted-foreground">
                                    {{ review.entryDate }}
                                </span>
                            </div>
                        </div>

                        <!-- Scene Stills Collage -->
                        <div class="grid grid-cols-2 gap-2 md:grid-cols-1">
                            <div
                                v-for="(still, index) in review.stills"
                                :key="still"
                                class="relative h-20 overflow-hidden rounded-xl border border-border/60 md:h-[66px]"
                            >
                                <img
                                    :src="still"
                                    :alt="`${review.dramaTitle} scene still ${index + 1}`"
                                    class="size-full object-cover"
                                    loading="lazy"
                                />
                                <div
                                    v-if="
                                        index === review.stills.length - 1 &&
                                        review.extraStillCount
                                    "
                                    class="absolute inset-0 flex items-center justify-center bg-[#180C14]/55 text-xs font-semibold text-white backdrop-blur-[1px]"
                                >
                                    +{{ review.extraStillCount }} stills
                                </div>
                            </div>
                        </div>
                    </div>
                </BaseCard>
            </Link>
        </div>

        <BaseCard v-else padding="md" class="text-center">
            <p class="font-editorial text-xl font-semibold text-foreground">
                No journal reviews yet ♡
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                Visit My Reviews to write your first story reflection.
            </p>
        </BaseCard>
    </section>
</template>
