<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.6.0-alpha
Revision : 34ddc84
Description : Renders the Index Inertia page.
-->

<script setup>
import ShipVisual from '../../Components/ShipVisual.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GameLayout from '../../Layouts/GameLayout.vue';
import UnitCatalog from '../../Components/UnitCatalog.vue';
const props = defineProps({ user: Object, universe: Object, planets: Array, selectedPlanetId: Number, units: Array, queue: Array });
const { t } = useI18n();
const planet = props.planets.find((item) => Number(item.id) === Number(props.selectedPlanetId)) ?? props.planets[0];
</script>
<template>
    <div>
        <Head :title="t('production.shipyardTitle')" />
        <GameLayout>
            <main class="command-layout">
                <section class="command-content">
                    <UnitCatalog :units="units" :queue="queue" :planet="planet" unit-type="ships" :title="t('production.shipsAndSatellites')" :eyebrow="t('production.navalYard')" :heading="t('production.shipyardHeading')" :subtitle="t('production.planetShipyard', { planet: planet?.name })" icon="simple-icons:starship">
                        <template #image="{ unit, label }">
                            <ShipVisual :unit="unit" :label="label" />
                        </template>
                    </UnitCatalog>
                </section>
            </main>
        </GameLayout>
    </div>
</template>
