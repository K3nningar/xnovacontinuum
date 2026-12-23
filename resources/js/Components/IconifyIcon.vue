<script setup>
import { computed } from 'vue';
import { Icon } from '@iconify/vue';

const props = defineProps({
    icon: { type: String, required: true },
});

const normalizedIcon = computed(() => {
    const value = props.icon.trim();
    if (value.includes(':')) {
        return value;
    }

    const bootstrapIcon = value.split(/\s+/).find((className) => className.startsWith('bi-'));
    return bootstrapIcon ? `bi:${bootstrapIcon.slice(3)}` : value;
});
</script>

<template>
    <Icon :icon="normalizedIcon" v-bind="$attrs" />
</template>
