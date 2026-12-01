<!--
Author / Contributor : K3nningar
Code Version : 0.2.0-alpha
Revision : 34ddc84
Description : Explains rarity and extension labels used by catalogs.
-->

<script setup>
import { useI18n } from 'vue-i18n';
import RarityBadge from './RarityBadge.vue';
import ExtensionBadge from './ExtensionBadge.vue';
import { extensionPacks } from '../extensionCatalog.js';

const rarityKeys = ['ordinary', 'remarkable', 'exceptional', 'epic', 'legendary', 'mythic', 'signature', 'unique'];
const { t } = useI18n();
</script>

<template>
    <aside class="catalog-legend" :aria-label="t('extensionCatalog.legendTitle')">
        <span class="panel-kicker">{{ t('extensionCatalog.legendTitle') }}</span>
        <div class="catalog-legend-row">
            <strong>{{ t('extensionCatalog.qualityLabel') }}</strong>
            <RarityBadge v-for="rarity in rarityKeys" :key="rarity" :rarity="rarity" />
        </div>
        <div class="catalog-legend-row">
            <strong>{{ t('extensionCatalog.extensionLabel') }}</strong>
            <ExtensionBadge v-for="pack in extensionPacks" :key="pack" :pack="pack" />
        </div>
    </aside>
</template>

<style scoped>
.catalog-legend { display: grid; gap: 9px; margin: 14px 0; padding: 12px; border: 1px solid var(--line); background: rgba(5, 20, 24, .45); }
.catalog-legend-row { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }
.catalog-legend-row strong { margin-right: 5px; color: var(--text); font-size: 11px; }
</style>
