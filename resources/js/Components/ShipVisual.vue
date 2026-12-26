<script setup>
import { ref, watch } from 'vue';
import { elementImage } from '../elementImages.js';

const props = defineProps({ unit: Object, label: String });
const videoFailed = ref(false);

watch(() => props.unit.shipVideo, () => {
    videoFailed.value = false;
});
</script>

<template>
    <video v-if="unit.shipVideo && !videoFailed" :src="unit.shipVideo" :aria-label="label" autoplay muted loop playsinline @error="videoFailed = true"></video>
    <img v-else :src="unit.factionImage ?? elementImage('ship', unit.key)" :alt="label" loading="lazy" @error="$event.currentTarget.hidden = true" />
</template>
