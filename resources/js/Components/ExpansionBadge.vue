<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.4.0-alpha
Revision : 34ddc84
Description : Renders the expansion associated with a catalog item.
-->

<script setup>
import { useI18n } from 'vue-i18n';

defineProps({
    pack: { type: String, required: true },
});

const { t } = useI18n();
</script>

<template>
    <span class="extension-badge" :class="`extension-${pack}`">{{ t(`extensionCatalog.packs.${pack}`) }}</span>
</template>

<style scoped>
.extension-badge { display: inline-flex; align-items: center; padding: 3px 7px; border: 1px solid color-mix(in srgb, currentColor 35%, transparent); color: #b8cbd3; background: rgba(4, 12, 16, .9); font-size: 10px; line-height: 1.4; }
.extension-ground_command { color: #00791a; }
.extension-trading_aces { color: #e8be68; }
.extension-world_of_wonders { color: #f27b78; }
.extension-imperial_fleet { color: #ff0000; }
</style>
