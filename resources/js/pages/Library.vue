<script setup lang="ts">
import { LibraryBig } from '@lucide/vue';
import ModulePlaceholder from '@/components/ModulePlaceholder.vue';
import { index as libraryIndex } from '@/routes/library';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'My Library',
                href: libraryIndex(),
            },
        ],
    },
});
</script>

<template>
    <ModulePlaceholder
        title="My Library"
        subtitle="Organize your personal Chinese drama collection cleanly across Watching, Completed, and Plan to Watch."
        description="This space will hold your complete drama shelves with episode progress tracking, genre filters, and quick status updates."
        :icon="LibraryBig"
        :highlights="[
            'Only three drama statuses: Watching, Completed, and Plan to Watch.',
            'Episode progress counter without star or numerical ratings.',
            'Cinematic poster cards with genre tags and favorite bookmarks.',
        ]"
    />
</template>
