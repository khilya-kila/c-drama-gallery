<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import ModulePlaceholder from '@/components/ModulePlaceholder.vue';
import { index as scrapbookIndex } from '@/routes/scrapbook';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Scrapbook',
                href: scrapbookIndex(),
            },
        ],
    },
});
</script>

<template>
    <ModulePlaceholder
        title="Scrapbook"
        subtitle="Collect stills, aesthetic collages, and favorite moments into personal drama scrapbook boards."
        description="A visual canvas inspired by journal spreads for curating memorable scenes, costumes, and atmosphere."
        :icon="Sparkles"
        :highlights="[
            'Personal visual collages grouped by drama.',
            'Soft cream and deep plum framing for atmospheric stills.',
            'Private per-user storage tied to user_id.',
        ]"
    />
</template>
