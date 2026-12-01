<!--
Author / Contributor : K3nningar
Code Version : 0.2.0-alpha
Revision : 34ddc84
Description : Displays non-operational extension records from the design spreadsheet.
-->

<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CatalogGrid from './CatalogGrid.vue';
import ExtensionBadge from './ExtensionBadge.vue';
import RarityBadge from './RarityBadge.vue';
import { catalogCategories, matchesCatalogCategory } from '../catalogFilters.js';

const props = defineProps({
    items: { type: Array, required: true },
    groups: { type: Array, required: true },
    title: { type: String, required: true },
    filterNamespace: { type: String, default: 'catalogFilters' },
});

const selectedCategory = ref('all');
const { t } = useI18n();
const categories = computed(() => catalogCategories(props.items, props.groups));
</script>

<template>
    <section class="data-panel extension-reference">
        <div class="panel-heading">
            <div><span class="panel-kicker">{{ t('extensionCatalog.extensionLabel') }}</span><h2>{{ title }}</h2></div>
            <span class="panel-count">{{ items.length }}</span>
        </div>
        <CatalogGrid v-model="selectedCategory" :items="items" :groups="groups" :filter-namespace="filterNamespace" class="catalog-pos-wrap">
            <article
                v-for="item in items"
                v-show="matchesCatalogCategory(item, selectedCategory, categories)"
                :key="item.code"
                class="card extension-reference-card"
                :class="`rarity-${item.rarity}`"
            >
                <div class="extension-reference-heading">
                    <i class="bi bi-puzzle" aria-hidden="true"></i>
                    <div><h3>{{ t(`extensionCatalog.items.${item.key}.name`) }}</h3><div class="extension-reference-tags"><ExtensionBadge :pack="item.extension" /><RarityBadge :rarity="item.rarity" /></div></div>
                </div>
                <p v-if="item.effectKey">{{ t(`extensionCatalog.items.${item.effectKey}.effect`) }}</p>
                <small>{{ t('extensionCatalog.referenceOnly') }}</small>
            </article>
        </CatalogGrid>
    </section>
</template>

<style scoped>
.extension-reference { margin-top: 16px; }
.extension-reference-card { display: grid; align-content: start; gap: 12px; min-width: 0; padding: 14px; border: 1px solid color-mix(in srgb, currentColor 35%, transparent); background: rgba(5, 20, 24, .65); }
.extension-reference-heading { display: flex; align-items: flex-start; gap: 10px; }
.extension-reference-heading > i { color: var(--accent); font-size: 19px; }
.extension-reference-heading h3 { margin: 0 0 8px; color: var(--text); font-size: 14px; }
.extension-reference-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.extension-reference-card p, .extension-reference-card small { margin: 0; color: #aab8c7; font-size: 11px; line-height: 1.6; }
.extension-reference-card small { color: #8291a2; }
</style>
