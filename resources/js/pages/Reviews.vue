<script setup lang="ts">
import { BookOpenText } from '@lucide/vue';
import ModulePlaceholder from '@/components/ModulePlaceholder.vue';
import { index as reviewsIndex } from '@/routes/reviews';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'My Reviews',
                href: reviewsIndex(),
            },
        ],
    },
});
</script>

<template>
    <ModulePlaceholder
        title="My Reviews"
        subtitle="Write thoughtful, visual reflections about the dramas that stayed with you—no scores or star ratings needed."
        description="Capture emotions, favorite episodes, character chemistry, and scene snapshots in an editorial journal format."
        :icon="BookOpenText"
        :highlights="[
            'Story-driven reflections without star or numerical rating systems.',
            'Visual scene moodboards alongside personal thoughts.',
            'Linked directly to your personal drama entries.',
        ]"
    />
</template>
