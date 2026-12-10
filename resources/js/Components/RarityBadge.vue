<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.4.0-alpha
Revision : 34ddc84
Description : Renders the RarityBadge Vue component.
-->

<script setup>
import { useI18n } from 'vue-i18n';

defineProps({
    rarity: { type: String, required: true },
});

const { t } = useI18n();
</script>

<template>
    <span class="rarity-badge" :class="`rarity-${rarity}`"><span>{{ t(`rarities.${rarity}`) }}</span></span>
</template>
