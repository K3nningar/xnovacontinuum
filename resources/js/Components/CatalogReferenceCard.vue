<script setup>
import { useI18n } from 'vue-i18n';
import ExpansionBadge from './ExpansionBadge.vue';
import RarityBadge from './RarityBadge.vue';
import { referenceElementImage } from '../elementImages.js';

defineProps({ item: { type: Object, required: true } });
const { t } = useI18n();
</script>

<template>
    <article class="card catalog-reference-card" :class="[`rarity-${item.rarity}`, { 'is-unavailable': item.unavailable }]">
        <div class="img building-pos-image catalog-reference-image">
            <img v-if="referenceElementImage(item)" :src="referenceElementImage(item)" :alt="t(`extensionCatalog.items.${item.key}.name`)" loading="lazy" @error="$event.currentTarget.hidden = true">
            <i class="bi building-image-fallback" :class="item.extension ? 'bi-puzzle' : 'bi-grid'" aria-hidden="true"></i>
            <RarityBadge class="building-rarity" :rarity="item.rarity" />
            <ExpansionBadge v-if="item.extension" class="building-extension" :pack="item.extension" />
        </div>
        <div class="catalog-reference-heading">
            <h3>{{ t(`extensionCatalog.items.${item.key}.name`) }}</h3>
        </div>
        <p v-if="item.effectKey">{{ t(`extensionCatalog.items.${item.effectKey}.effect`) }}</p>
        <small v-if="item.unavailable" class="catalog-unavailable">{{ t('extensionCatalog.productionUnavailable') }}</small>
        <small v-else>{{ t(item.key === 'excavator' ? 'artifactAccessHint' : 'extensionCatalog.referenceOnly') }}</small>
    </article>
</template>

<style scoped>
.catalog-reference-card { display: grid; align-content: start; gap: 12px; min-width: 0; padding: 14px; border: 1px solid color-mix(in srgb, currentColor 35%, transparent); background: rgba(5, 20, 24, .65); }
.catalog-reference-image { position: relative; display: grid; place-items: center; width: 100%; aspect-ratio: 16 / 9; overflow: hidden; color: var(--accent); background: radial-gradient(circle, rgba(86, 214, 194, .18), #071418); font-size: 40px; }
.catalog-reference-heading { display: flex; align-items: flex-start; gap: 10px; }
.catalog-reference-heading h3 { margin: 0; color: var(--text); font-size: 14px; }
.catalog-reference-card p, .catalog-reference-card small { margin: 0; color: #aab8c7; font-size: 11px; line-height: 1.6; }
.catalog-reference-card small { color: #8291a2; }
.catalog-reference-card.is-unavailable { filter: grayscale(1); }
.catalog-reference-card.is-unavailable .catalog-reference-image { opacity: .6; }
.catalog-reference-card .catalog-unavailable { color: #d3dae0; font-weight: 600; }
</style>
