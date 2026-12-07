<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, Sparkles } from '@lucide/vue';
import type { Component } from 'vue';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { dashboard } from '@/routes';

type Props = {
    title: string;
    subtitle: string;
    description: string;
    icon: Component;
    highlights: string[];
};

defineProps<Props>();
</script>

<template>
    <Head :title="title" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <BaseCard variant="blush" padding="lg" class="relative overflow-hidden">
            <div
                class="pointer-events-none absolute -top-12 -right-12 size-48 rounded-full bg-primary/15 blur-3xl"
            />
            <div
                class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-2.5">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-primary/25 bg-card/80 px-3 py-1 text-xs font-medium text-primary"
                    >
                        <component :is="icon" class="size-3.5" />
                        <span>C-Drama Gallery Module</span>
                    </div>
                    <h1
                        class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl"
                    >
                        {{ title }}
                    </h1>
                    <p
                        class="max-w-2xl text-sm leading-relaxed text-muted-foreground"
                    >
                        {{ subtitle }}
                    </p>
                </div>

                <BaseButton :href="dashboard()" variant="secondary" size="md">
                    <ArrowLeft class="size-4" />
                    <span>Back to Home</span>
                </BaseButton>
            </div>
        </BaseCard>

        <div class="grid gap-5 md:grid-cols-2">
            <BaseCard padding="lg">
                <div
                    class="flex items-center gap-2 text-sm font-semibold text-foreground"
                >
                    <Sparkles class="size-4 text-primary" />
                    <h2 class="font-editorial text-xl">Planned Experience</h2>
                </div>
                <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                    {{ description }}
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <StatusBadge status="watching" size="sm" />
                    <StatusBadge status="completed" size="sm" />
                    <StatusBadge status="plan_to_watch" size="sm" />
                </div>
            </BaseCard>

            <BaseCard padding="lg">
                <h2
                    class="font-editorial text-xl font-semibold text-foreground"
                >
                    Design &amp; Feature Scope
                </h2>
                <ul class="mt-3 space-y-2.5 text-sm text-muted-foreground">
                    <li
                        v-for="item in highlights"
                        :key="item"
                        class="flex items-start gap-2.5"
                    >
                        <span
                            class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary"
                        />
                        <span>{{ item }}</span>
                    </li>
                </ul>
            </BaseCard>
        </div>
    </div>
</template>
