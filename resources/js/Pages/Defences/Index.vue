<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.6.0-alpha
Revision : 34ddc84
Description : Renders the Index Inertia page.
-->

<script setup>
import { elementImage } from '../../elementImages.js';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GameLayout from '../../Layouts/GameLayout.vue';
import UnitCatalog from '../../Components/UnitCatalog.vue';
const props = defineProps({ user: Object, universe: Object, planets: Array, selectedPlanetId: Number, units: Array, queue: Array });
const { t } = useI18n();
const planet = props.planets.find((item) => Number(item.id) === Number(props.selectedPlanetId)) ?? props.planets[0];
</script>
<template><div><Head :title="t('production.defenceTitle')"/><GameLayout><main class="command-layout"><section class="command-content"><UnitCatalog :units="units" :queue="queue" :planet="planet" unit-type="defences" :title="t('production.defencesAndMissiles')" :eyebrow="t('production.defenceShield')" :heading="t('production.defenceHeading')" :subtitle="t('production.planetDefence', { planet: planet?.name })" icon="ph:castle-turret-fill"><template #image="{ unit, label }"><img :src="unit.factionImage ?? elementImage('defence', unit.key)" :alt="label" loading="lazy" @error="$event.currentTarget.hidden = true" /></template></UnitCatalog></section></main></GameLayout></div></template>
