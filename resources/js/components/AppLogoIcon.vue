<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <img
        src="/images/cdrama-gallery-icon.png"
        alt="C-Drama Gallery"
        :class="['rounded-xl object-cover', className]"
        v-bind="$attrs"
    />
</template>
