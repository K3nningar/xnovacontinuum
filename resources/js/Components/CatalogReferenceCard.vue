<script setup>
import IconifyIcon from './IconifyIcon.vue';
import { useI18n } from 'vue-i18n';
import ExpansionBadge from './ExpansionBadge.vue';
import RarityBadge from './RarityBadge.vue';
import { referenceElementImage } from '../elementImages.js';

defineProps({ item: { type: Object, required: true } });
const { t } = useI18n();
</script>

<template>
    <article class="card catalog-reference-card" :class="[`rarity-${item.rarity}`, 'building-pos-card', { 'is-unavailable': item.unavailable }]">
        <div class="pos-product">
            <div class="img building-pos-image catalog-reference-image">
                <img v-if="referenceElementImage(item)" :src="referenceElementImage(item)" :alt="t(`extensionCatalog.items.${item.key}.name`)" loading="lazy" @error="$event.currentTarget.hidden = true">
                <IconifyIcon :icon="item.extension ? 'bi-puzzle' : 'bi-grid'" class="building-image-fallback" aria-hidden="true" />
                <RarityBadge class="building-rarity" :rarity="item.rarity" />
                <ExpansionBadge v-if="item.extension" class="building-extension" :pack="item.extension" />
            </div>
            <div class="building-pos-body">
                <div class="building-title"><h3>{{ t(`extensionCatalog.items.${item.key}.name`) }}</h3></div>
                <div class="building-main">
                    <p v-if="item.effectKey">{{ t(`extensionCatalog.items.${item.effectKey}.effect`) }}</p>
                    <p v-if="item.unavailable" class="building-requirement catalog-unavailable">{{ t('extensionCatalog.productionUnavailable') }}</p>
                    <p v-else>{{ t(item.key === 'excavator' ? 'artifactAccessHint' : 'extensionCatalog.referenceOnly') }}</p>
                </div>
            </div>
        </div>
    </article>
</template>

<style scoped>
.catalog-reference-card.is-unavailable { filter: grayscale(1); }
.catalog-reference-card .catalog-unavailable { color: #e1b972; }
</style>
