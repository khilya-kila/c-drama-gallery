<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import BaseCard from '@/components/BaseCard.vue';
import { index as actorsIndex } from '@/routes/actors';
import type { FavoriteActorPreview } from '@/types';

type Props = {
    actors: FavoriteActorPreview[];
};

defineProps<Props>();
</script>

<template>
    <BaseCard padding="md">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-editorial text-xl font-semibold text-foreground">
                Favorite Actors ♡
            </h2>
            <Link
                :href="actorsIndex()"
                class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
            >
                <span>See all</span>
                <ArrowRight class="size-3.5" />
            </Link>
        </div>

        <div class="mt-3.5 grid grid-cols-3 gap-3 text-center">
            <Link
                v-for="actor in actors"
                :key="actor.id"
                :href="actorsIndex()"
                class="group flex flex-col items-center gap-1.5 rounded-xl p-1 transition hover:bg-secondary/60"
            >
                <div
                    class="relative size-14 overflow-hidden rounded-full border-2 border-primary/25 bg-secondary shadow-xs transition duration-300 group-hover:scale-105 group-hover:border-primary/60"
                >
                    <img
                        v-if="actor.avatarUrl"
                        :src="actor.avatarUrl"
                        :alt="actor.name"
                        class="size-full object-cover"
                        loading="lazy"
                    />
                    <span
                        v-else
                        class="font-editorial flex size-full items-center justify-center text-sm font-semibold text-secondary-foreground"
                    >
                        {{ actor.initials }}
                    </span>
                </div>
                <div class="min-w-0">
                    <p
                        class="line-clamp-1 text-xs font-medium text-foreground group-hover:text-primary"
                    >
                        {{ actor.name }}
                    </p>
                    <p class="line-clamp-1 text-[10px] text-muted-foreground">
                        {{ actor.chineseName }}
                    </p>
                </div>
            </Link>
        </div>
    </BaseCard>
</template>
