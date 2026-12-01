<script setup>
import { useI18n } from 'vue-i18n';
import ExpansionBadge from './ExpansionBadge.vue';
import RarityBadge from './RarityBadge.vue';

defineProps({ item: { type: Object, required: true } });
const { t } = useI18n();
</script>

<template>
    <article class="card catalog-reference-card" :class="`rarity-${item.rarity}`">
        <div class="catalog-reference-heading">
            <i class="bi" :class="item.extension ? 'bi-puzzle' : 'bi-grid'" aria-hidden="true"></i>
            <div><h3>{{ t(`extensionCatalog.items.${item.key}.name`) }}</h3><div class="catalog-reference-tags"><ExpansionBadge v-if="item.extension" :pack="item.extension" /><RarityBadge :rarity="item.rarity" /></div></div>
        </div>
        <p v-if="item.effectKey">{{ t(`extensionCatalog.items.${item.effectKey}.effect`) }}</p>
        <small>{{ t('extensionCatalog.referenceOnly') }}</small>
    </article>
</template>

<style scoped>
.catalog-reference-card { display: grid; align-content: start; gap: 12px; min-width: 0; padding: 14px; border: 1px solid color-mix(in srgb, currentColor 35%, transparent); background: rgba(5, 20, 24, .65); }
.catalog-reference-heading { display: flex; align-items: flex-start; gap: 10px; }
.catalog-reference-heading > i { color: var(--accent); font-size: 19px; }
.catalog-reference-heading h3 { margin: 0 0 8px; color: var(--text); font-size: 14px; }
.catalog-reference-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.catalog-reference-card p, .catalog-reference-card small { margin: 0; color: #aab8c7; font-size: 11px; line-height: 1.6; }
.catalog-reference-card small { color: #8291a2; }
</style>
