<script setup lang="ts">
import { Music2 } from '@lucide/vue';
import ModulePlaceholder from '@/components/ModulePlaceholder.vue';
import { index as quotesOstIndex } from '@/routes/quotes-ost';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Quotes & OST',
                href: quotesOstIndex(),
            },
        ],
    },
});
</script>

<template>
    <ModulePlaceholder
        title="Quotes & OST"
        subtitle="Save unforgettable drama quotes and beloved original soundtrack songs in one cozy archive."
        description="Revisit meaningful dialogue lines and track the songs that bring every story right back."
        :icon="Music2"
        :highlights="[
            'Editorial quote cards with drama and character attribution.',
            'Personal OST tracklist organized by mood and drama.',
            'Quick search across lyrics, titles, and quotes.',
        ]"
    />
</template>
