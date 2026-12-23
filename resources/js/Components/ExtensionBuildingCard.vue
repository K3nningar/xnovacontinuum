<script setup>
import IconifyIcon from './IconifyIcon.vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import ExpansionBadge from './ExpansionBadge.vue';
import RarityBadge from './RarityBadge.vue';

const props = defineProps({ item: Object, planet: Object, busy: Boolean, faction: { type: Object, default: () => ({}) } });
defineEmits(['build']);
const { t, n } = useI18n();
const level = computed(() => Number(props.planet[`${props.item.key}_level`] ?? 0));
const queued = computed(() => props.planet.queue.some((entry) => entry.building_key === props.item.key));
const cost = computed(() => props.planet.nextCosts[props.item.key]);
const name = computed(() => props.faction.name ?? t(`extensionCatalog.items.${props.item.key}.name`));
</script>

<template>
    <article class="card building-pos-card" :class="`rarity-${item.rarity}`">
        <div class="pos-product">
            <div class="img building-pos-image">
                <img :src="faction.image ?? `/images/buildings/${item.key}.webp`" :alt="name" loading="lazy" @error="$event.currentTarget.hidden = true">
                <IconifyIcon :icon="'bi:puzzle'" class="building-image-fallback" aria-hidden="true" />
                <RarityBadge class="building-rarity" :rarity="item.rarity" />
                <ExpansionBadge class="building-extension" :pack="item.extension" />
                <span class="building-level">{{ t('common.level') }} {{ level }}</span>
            </div>
            <div class="building-pos-body">
                <div class="building-title"><h3>{{ name }}</h3></div>
                <div class="building-main"><p>{{ t(`extensionCatalog.items.${item.key}.effect`) }}</p></div>
                <div class="building-action">
                    <div class="building-cost"><span>{{ t('common.nextLevel') }}</span><strong><i class="metal-symbol">▰</i>{{ n(cost.metal, 'game') }}</strong><strong><i class="crystal-symbol">◇</i>{{ n(cost.crystal, 'game') }}</strong><strong><i class="deut-symbol">⬡</i>{{ n(cost.deuterium, 'game') }}</strong></div>
                    <button class="button button-primary building-upgrade" type="button" :disabled="!planet.canUpgrade[item.key] || busy || queued" @click="$emit('build', item.key)">{{ queued ? t('buildings.inConstruction') : busy ? t('buildings.constructing') : level >= 1 ? t('common.maxLevel') : planet.canUpgrade[item.key] ? t('buildings.build') : t('common.resourcesMissing') }}</button>
                </div>
            </div>
        </div>
    </article>
</template>
