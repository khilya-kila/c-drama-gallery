<script setup lang="ts">
import { BarChart3 } from '@lucide/vue';
import ModulePlaceholder from '@/components/ModulePlaceholder.vue';
import { index as statisticsIndex } from '@/routes/statistics';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Statistics',
                href: statisticsIndex(),
            },
        ],
    },
});
</script>

<template>
    <ModulePlaceholder
        title="Statistics"
        subtitle="Explore gentle, meaningful insights about your watching habits, favorite genres, and completed episodes."
        description="View your personal drama journey over time—focused on stories watched and genres loved, never numerical ratings."
        :icon="BarChart3"
        :highlights="[
            'Breakdown across Watching, Completed, and Plan to Watch.',
            'Favorite genres and most-watched actors overview.',
            'Personal episode and review milestones.',
        ]"
    />
</template>
