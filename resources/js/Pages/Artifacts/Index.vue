<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route as ziggyRoute } from 'ziggy-js';
import GameLayout from '../../Layouts/GameLayout.vue';
import { translateUnitName, unitNameKeys } from '../../unitNames.js';

const props = defineProps({ enabled: Boolean, hasExcavator: Boolean, holding: String, heldElsewhere: Boolean, drawnToday: Boolean, result: String, effects: Array, fleets: Array, ships: Array });
const page = usePage();
const { t } = useI18n();
const route = (name) => ziggyRoute(name, undefined, true, page.props.ziggy);
const drawForm = useForm({});
const useArtifactForm = useForm({ fleet: null, ship: null });
const name = (key) => t(`extensionCatalog.items.${key}.name`);
const shipName = (key) => translateUnitName(Number(Object.keys(unitNameKeys).find((code) => unitNameKeys[code] === key)), t, page.props.factionSettings);
const error = (form) => Object.values(form.errors)[0];
</script>

<template>
    <GameLayout>
        <Head :title="t('artifacts.title')" />
        <main class="artifact-page">
            <h1>{{ t('artifacts.title') }}</h1>
            <section class="artifact-panel">
                <h2>{{ t('extensionCatalog.items.excavator.name') }}</h2>
                <p>{{ t('artifacts.drawDescription') }}</p>
                <p v-if="!enabled">{{ t('artifacts.disabled') }}</p>
                <p v-else-if="!hasExcavator">{{ t('artifactNeedsExcavator') }}</p>
                <p v-else-if="heldElsewhere">{{ t('artifacts.heldElsewhere') }}</p>
                <p v-else-if="holding">{{ t('artifacts.held') }}</p>
                <p v-else-if="drawnToday">{{ t('artifacts.drawnToday') }}</p>
                <button type="button" class="artifact-button" :disabled="!enabled || !hasExcavator || heldElsewhere || holding || drawnToday || drawForm.processing" @click="drawForm.post(route('artifacts.draw'))">{{ t('artifacts.draw') }}</button>
                <p v-if="error(drawForm)" role="alert">{{ error(drawForm) }}</p>
                <p v-if="result === 'nothing'" role="status">{{ t('artifacts.nothing') }}</p>
                <p v-else-if="result === 'used'" role="status">{{ t('artifacts.used') }}</p>
                <p v-else-if="result" role="status">{{ t('artifacts.found', { name: name(result) }) }}</p>
            </section>
            <section class="artifact-panel">
                <h2>{{ t('artifacts.inventory') }}</h2>
                <p v-if="!holding">{{ t('artifacts.empty') }}</p>
                <template v-else>
                    <h3>{{ name(holding) }}</h3>
                    <p>{{ t(`extensionCatalog.items.${holding}.effect`) }}</p>
                    <form @submit.prevent="useArtifactForm.post(route('artifacts.activate'))">
                        <label v-if="holding === 'synchronous_metaflux'">{{ t('artifacts.chooseFleet') }}
                            <select v-model="useArtifactForm.fleet" required>
                                <option :value="null" disabled>{{ t('common.select') }}</option>
                                <option v-for="fleet in fleets" :key="fleet.id" :value="fleet.id">#{{ fleet.id }} · {{ fleet.mission }} · {{ fleet.target_galaxy }}:{{ fleet.target_system }}:{{ fleet.target_position }}</option>
                            </select>
                        </label>
                        <label v-if="holding === 'pyroplasma_nova'">{{ t('artifacts.chooseShip') }}
                            <select v-model="useArtifactForm.ship" required>
                                <option :value="null" disabled>{{ t('common.select') }}</option>
                                <option v-for="ship in ships" :key="ship.key" :value="ship.key">{{ translateUnitName(ship.code, t, page.props.factionSettings) }}</option>
                            </select>
                        </label>
                        <p v-if="error(useArtifactForm)" role="alert">{{ error(useArtifactForm) }}</p>
                        <button class="artifact-button" type="submit" :disabled="!enabled || useArtifactForm.processing">{{ t('artifacts.activate') }}</button>
                    </form>
                </template>
            </section>
            <section class="artifact-panel">
                <h2>{{ t('artifacts.permanentEffects') }}</h2>
                <p v-if="!effects.length">{{ t('artifacts.noEffects') }}</p>
                <ul v-else><li v-for="effect in effects" :key="`${effect.artifact_key}-${effect.target}`">{{ name(effect.artifact_key) }}<span v-if="effect.target"> · {{ shipName(effect.target) }}</span></li></ul>
            </section>
        </main>
    </GameLayout>
</template>

<style scoped>
.artifact-page { display: grid; gap: 18px; max-width: 900px; }
.artifact-page h1, .artifact-page h2, .artifact-page h3 { margin: 0; }
.artifact-panel { display: grid; gap: 12px; padding: 20px; border: 1px solid rgba(86, 214, 194, .3); background: rgba(5, 20, 24, .65); }
.artifact-panel p, .artifact-panel ul { margin: 0; line-height: 1.6; }
.artifact-panel form, .artifact-panel label { display: grid; gap: 10px; }
.artifact-panel select { max-width: 100%; padding: 8px; color: var(--text); background: #10272a; border: 1px solid var(--accent); }
.artifact-button { justify-self: start; padding: 8px 14px; color: var(--text); background: #173c38; border: 1px solid var(--accent); cursor: pointer; }
.artifact-button:disabled { opacity: .5; cursor: not-allowed; }
</style>
