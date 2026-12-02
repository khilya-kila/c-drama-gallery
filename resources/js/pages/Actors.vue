<script setup lang="ts">
import { Users } from '@lucide/vue';
import ModulePlaceholder from '@/components/ModulePlaceholder.vue';
import { index as actorsIndex } from '@/routes/actors';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Actors & Actresses',
                href: actorsIndex(),
            },
        ],
    },
});
</script>

<template>
    <ModulePlaceholder
        title="Actors & Actresses"
        subtitle="Keep a curated gallery of your favorite Chinese drama actors, actresses, and memorable characters."
        description="Browse cast profiles, spotlight favorite performers, and explore their dramas in your collection."
        :icon="Users"
        :highlights="[
            'Shared actor catalog paired with personal favorite markers.',
            'Editorial portrait cards with filmography highlights.',
            'Quick filtering by drama and character roles.',
        ]"
    />
</template>
