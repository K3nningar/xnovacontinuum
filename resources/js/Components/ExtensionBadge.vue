<!--
Author / Contributor : K3nningar
Code Version : 0.2.0-alpha
Revision : 34ddc84
Description : Renders the extension associated with a catalog item.
-->

<script setup>
import { useI18n } from 'vue-i18n';

defineProps({
    pack: { type: String, required: true },
});

const { t } = useI18n();
</script>

<template>
    <span class="extension-badge">{{ t(`extensionCatalog.packs.${pack}`) }}</span>
</template>

<style scoped>
.extension-badge { display: inline-flex; align-items: center; padding: 3px 7px; border: 1px solid rgba(68, 217, 173, .35); color: #9cebd4; background: rgba(68, 217, 173, .08); font-size: 10px; line-height: 1.4; }
</style>
