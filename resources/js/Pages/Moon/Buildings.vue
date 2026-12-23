<script setup>
import IconifyIcon from '../../Components/IconifyIcon.vue';
import { computed, onMounted, onUnmounted, ref, Teleport, watch } from 'vue';
import { Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import ElementInfoButton from '../../Components/ElementInfoButton.vue';
import CatalogLegend from '../../Components/CatalogLegend.vue';
import HudCatalogLayout from '../../Components/HudCatalogLayout.vue';
import CatalogReferenceCard from '../../Components/CatalogReferenceCard.vue';
import RarityBadge from '../../Components/RarityBadge.vue';
import { route as ziggyRoute } from 'ziggy-js';
import { useI18n } from 'vue-i18n';
import GameLayout from '../../Layouts/GameLayout.vue';
import { moonNativeItems } from '../../expansionCatalog.js';

const props = defineProps({
    moons: { type: Array, default: () => [] },
    planet: { type: Object, required: true },
    moon: { type: Object, required: true },
    moonEconomy: { type: Object, required: true },
});
const page = usePage();
const { t, n } = useI18n();
const route = (name, params) => ziggyRoute(name, params, true, page.props.ziggy);
const form = useForm({ building: 'moon_base' });
const renameForm = useForm({ name: props.moon.name ?? props.moon.generatedName ?? '' });
const busyBuilding = ref(null);
const currentTime = ref(Date.now());
const queuePanelOpen = ref(false);
const renameOpen = ref(false);
const selectedCategory = ref('all');
const categories = [
    { key: 'all', icon: 'bi:grid' },
    { key: 'infrastructure', icon: 'bi:building' },
    { key: 'surveillance', icon: 'bi:broadcast' },
    { key: 'transport', icon: 'bi:arrow-left-right' },
    { key: 'special', icon: 'bi:stars' },
];
const buildingMetadata = {
    moon_base: { category: 'infrastructure', icon: '◐', rarity: 'ordinary' },
    phalanx: { category: 'surveillance', icon: '⌖', rarity: 'epic' },
    jump_gate: { category: 'transport', icon: '⏣', rarity: 'legendary' },
    missile_silo: { category: 'infrastructure', icon: 'X', rarity: 'exceptional' },
};
const buildings = computed(() => props.moonEconomy.buildings.map((building) => ({
    ...building,
    ...buildingMetadata[building.key],
    name: t(`moonLogistics.buildingNames.${building.key}`),
    description: t(`moonLogistics.buildingDescriptions.${building.key}`),
})));
const visibleBuildings = computed(() => selectedCategory.value === 'all'
    ? buildings.value
    : buildings.value.filter((building) => building.category === selectedCategory.value));
const visibleNativeItems = computed(() => moonNativeItems.filter((item) => selectedCategory.value === 'all' || item.category === selectedCategory.value));
const categoryCount = (category) => category === 'all'
    ? buildings.value.length + moonNativeItems.length
    : buildings.value.filter((building) => building.category === category).length + moonNativeItems.filter((item) => item.category === category).length;
const { start: startPolling, stop: stopPolling } = usePoll(5000, {
    only: ['moon', 'moonEconomy'],
    preserveScroll: true,
}, { autoStart: false, keepAlive: true });
let countdownInterval;
const format = (value) => n(Number(value ?? 0), 'game');

watch(() => props.moon.name, (name) => { renameForm.name = name ?? props.moon.generatedName ?? ''; }, { immediate: true });
onMounted(() => {
    countdownInterval = window.setInterval(() => { currentTime.value = Date.now(); }, 1000);
    startPolling();
});
onUnmounted(() => {
    window.clearInterval(countdownInterval);
    stopPolling();
});

function buildingProgress(item) {
    const startsAt = new Date(item.startsAt).getTime();
    const duration = Math.max(1000, Number(item.durationSeconds) * 1000);
    return Math.min(100, Math.max(0, ((currentTime.value - startsAt) / duration) * 100));
}

function remainingSeconds(value) {
    return Math.max(0, Math.ceil((new Date(value).getTime() - currentTime.value) / 1000));
}

function countdown(seconds) {
    return [Math.floor(seconds / 3600), Math.floor(seconds % 3600 / 60), seconds % 60]
        .map((part) => String(part).padStart(2, '0')).join(':');
}

function renameMoon() {
    renameForm.patch(route('moon.rename', { planet: props.planet.id, orbit: props.moon.orbit }), {
        preserveScroll: true,
        onSuccess: () => { renameOpen.value = false; },
    });
}

function selectMoon(event) {
    const [planet, orbit] = event.target.value.split(':').map(Number);
    router.get(route('moon.buildings'), { planet, orbit }, { preserveScroll: true });
}

function upgrade(building) {
    form.building = building;
    form.post(route('moon.buildings.upgrade', { planet: props.planet.id, orbit: props.moon.orbit }), {
        preserveScroll: true,
        onStart: () => { busyBuilding.value = building; },
        onFinish: () => { busyBuilding.value = null; },
    });
}
</script>

<template>
    <Head :title="t('moonLogistics.buildings')" />
    <GameLayout>
        <main class="command-layout">
            <section class="command-content">
                <HudCatalogLayout :eyebrow="t('moonLogistics.buildings')" :title="moon.name || moon.generatedName || t('galaxyMoon', { orbit: moon.orbit, diameter: format(moon.diameter) })" :subtitle="`${planet.name} [${planet.coordinates}] · ${t('galaxyMoon', { orbit: moon.orbit, diameter: format(moon.diameter) })}`" icon="hugeicons:moon-landing">
                    <template #sidebar>
                    <label class="planet-select-label" for="selected-moon">{{ t('moonLogistics.selectMoon') }}
                        <select id="selected-moon" :value="`${planet.id}:${moon.orbit}`" @change="selectMoon">
                            <option v-for="item in moons" :key="`${item.planet.id}:${item.orbit}`" :value="`${item.planet.id}:${item.orbit}`">{{ item.name || item.generatedName || t('galaxyMoon', { orbit: item.orbit, diameter: format(item.diameter) }) }} · {{ item.planet.name }} [{{ item.planet.coordinates }}]</option>
                        </select>
                    </label>
                    </template>
                <div v-if="page.props.flash?.success" class="flash-message" role="status">{{ page.props.flash.success }}</div>
                <div v-if="Object.keys(page.props.errors || {}).length" class="form-alert" role="alert">{{ Object.values(page.props.errors)[0] }}</div>
                <section class="moon-rename-panel">
                    <form v-if="renameOpen" class="moon-rename-form" @submit.prevent="renameMoon">
                        <label for="moon-name">{{ t('moonLogistics.rename') }}<input id="moon-name" v-model="renameForm.name" minlength="2" maxlength="80" required></label>
                        <button class="button button-primary" type="submit" :disabled="renameForm.processing">{{ renameForm.processing ? t('moonLogistics.saving') : t('moonLogistics.save') }}</button>
                        <button class="button button-outline" type="button" @click="renameOpen = false; renameForm.name = moon.name ?? moon.generatedName ?? ''">{{ t('moonLogistics.cancel') }}</button>
                        <p v-if="renameForm.errors.name" class="field-error" role="alert">{{ renameForm.errors.name }}</p>
                    </form>
                    <button v-else class="button button-outline" type="button" @click="renameOpen = true; renameForm.name = moon.name || moon.generatedName || t('moonLogistics.defaultName', { orbit: moon.orbit })">{{ t('moonLogistics.rename') }}</button>
                </section>
                <section class="data-panel moon-resource-strip">
                    <div class="panel-heading"><div><span class="panel-kicker">{{ t('moonLogistics.storage') }}</span><h2>{{ t('moonLogistics.resources') }}</h2></div></div>
                    <div class="research-resource-strip"><span>{{ moon.name || moon.generatedName || t('galaxyMoon', { orbit: moon.orbit, diameter: format(moon.diameter) }) }}</span><span class="metal-symbol">▰ {{ format(moon.metal) }}</span><span class="crystal-symbol">◇ {{ format(moon.crystal) }}</span><span class="deut-symbol">⬡ {{ format(moon.deuterium) }}</span><span class="energy-positive">ϟ {{ format(0) }} {{ t('common.energy') }}</span><span>{{ t('moonLogistics.fields', { used: moonEconomy.fields.used, max: moonEconomy.fields.max }) }}</span></div>
                </section>
                <section class="building-queue">
                    <div class="queue-summary">
                        <div class="queue-summary-copy"><span class="panel-kicker">{{ moon.name || moon.generatedName || t('galaxyMoon', { orbit: moon.orbit, diameter: format(moon.diameter) }) }} · {{ t('moonLogistics.buildings') }}</span><strong>{{ moonEconomy.queue.length ? t('moonLogistics.constructionCount', { count: moonEconomy.queue.length }) : t('moonLogistics.noConstruction') }}</strong><small v-if="moonEconomy.queue.length">{{ t(`moonLogistics.buildingNames.${moonEconomy.queue[0].key}`) }} · {{ t('moonLogistics.level', { level: moonEconomy.queue[0].targetLevel }) }}</small><small v-else>{{ t('moonLogistics.constructionWillAppear') }}</small></div>
                        <button class="button button-outline queue-toggle" type="button" :aria-expanded="queuePanelOpen" aria-controls="moon-building-queue" @click="queuePanelOpen = !queuePanelOpen">{{ queuePanelOpen ? t('moonLogistics.closeQueue') : t('moonLogistics.openQueue') }} <span aria-hidden="true">{{ queuePanelOpen ? '×' : '→' }}</span></button>
                    </div>
                </section>
                <Teleport to="body">
                    <div v-if="queuePanelOpen" class="queue-drawer-backdrop" @click.self="queuePanelOpen = false" @keydown.esc="queuePanelOpen = false">
                        <aside id="moon-building-queue" class="queue-drawer" role="dialog" aria-modal="true" aria-labelledby="moon-queue-title">
                            <header class="queue-drawer-header"><div><span class="panel-kicker">{{ moon.name || moon.generatedName || t('galaxyMoon', { orbit: moon.orbit, diameter: format(moon.diameter) }) }}</span><h2 id="moon-queue-title">{{ t('moonLogistics.constructionQueue') }}</h2></div><button class="queue-drawer-close" type="button" :aria-label="t('moonLogistics.closeQueue')" @click="queuePanelOpen = false">×</button></header>
                            <div class="queue-drawer-count">{{ t('moonLogistics.queuesUsed', { count: moonEconomy.queue.length }) }}</div>
                            <article v-for="item in moonEconomy.queue" :key="item.id" class="queue-row" :class="{ 'queue-row-active': currentTime >= new Date(item.startsAt).getTime() }">
                                <span class="queue-position">{{ item.position }}</span><div class="queue-details"><div class="queue-title"><strong>{{ t(`moonLogistics.buildingNames.${item.key}`) }} · {{ t('common.level').toLowerCase() }} {{ item.targetLevel }}</strong><span class="queue-state">{{ currentTime >= new Date(item.startsAt).getTime() ? t('moonLogistics.inConstruction') : t('moonLogistics.waiting') }}</span></div><small>{{ t('moonLogistics.ends') }} {{ item.completesAt }}</small><div class="queue-progress" role="progressbar" :aria-valuenow="Math.floor(buildingProgress(item))" aria-valuemin="0" aria-valuemax="100"><span :style="{ width: `${buildingProgress(item)}%` }"></span></div></div><div class="queue-countdown"><span>{{ t('moonLogistics.remaining') }}</span><strong>{{ countdown(remainingSeconds(item.completesAt)) }}</strong></div>
                            </article>
                            <div v-if="!moonEconomy.queue.length" class="queue-empty">{{ t('moonLogistics.noConstruction') }}</div>
                        </aside>
                    </div>
                </Teleport>
                <section class="buildings-section">
                    <div class="buildings-section-heading"><div><span class="panel-kicker">{{ t('moonLogistics.buildings') }}</span><h2>{{ t('moonLogistics.availableBuildings') }}</h2></div><span class="panel-count">{{ visibleBuildings.length + visibleNativeItems.length }} / {{ categoryCount('all') }}</span></div>
                    <div class="pos building-pos">
                        <div class="pos-container">
                            <nav class="pos-menu building-filters" :aria-label="t('moonLogistics.categories.label')">
                                <span class="panel-kicker">{{ t('moonLogistics.categories.label') }}</span>
                                <button v-for="category in categories" :key="category.key" type="button" class="building-filter" :class="{ active: selectedCategory === category.key }" :aria-pressed="selectedCategory === category.key" @click="selectedCategory = category.key"><IconifyIcon :icon="category.icon" aria-hidden="true" /><span>{{ category.key === 'special' ? t('extensionCatalog.categories.special') : t(`moonLogistics.categories.${category.key}`) }}</span><small>{{ categoryCount(category.key) }}</small></button>
                            </nav>
                            <div class="pos-content building-catalog"><div class="building-pos-grid">
                                <article v-for="building in visibleBuildings" :key="building.key" class="card building-pos-card" :class="`rarity-${building.rarity}`">
                                    <div class="pos-product">
                                        <div class="img building-pos-image"><img :src="`/images/buildings/${building.key}.webp`" :alt="building.name" loading="lazy" @error="$event.currentTarget.hidden = true"><span class="building-image-fallback" aria-hidden="true">{{ building.icon }}</span><RarityBadge class="building-rarity" :rarity="building.rarity" /><span class="building-level">{{ t('common.level') }} {{ building.level }}</span></div>
                                        <div class="building-pos-body">
                                            <div class="building-title"><h3>{{ building.name }}</h3><ElementInfoButton :id="`moon-building-${building.key}`" :name="building.name" :description="building.description" :image-src="`/images/buildings/${building.key}.webp`" /></div>
                                            <div class="building-main"><p>{{ building.description }}</p><p v-if="!building.requirementsMet" class="building-requirement">{{ t('moonLogistics.requirementsMissing') }}</p><div class="building-stats"><span>{{ t('moonLogistics.level', { level: building.level }) }}<template v-if="building.queued"> · {{ t('moonLogistics.queued', { count: building.queued }) }}</template></span></div></div>
                                            <div class="building-action"><div class="building-cost"><span>{{ t('moonLogistics.nextLevel') }}</span><strong class="metal-symbol">▰ {{ format(building.cost.metal) }}</strong><strong class="crystal-symbol">◇ {{ format(building.cost.crystal) }}</strong><strong class="deut-symbol">⬡ {{ format(building.cost.deuterium) }}</strong></div><button class="button button-primary building-upgrade" type="button" :disabled="!building.canBuild || form.processing" @click="upgrade(building.key)">{{ busyBuilding === building.key ? t('moonLogistics.building') : building.canBuild ? t('moonLogistics.build') : !building.requirementsMet ? t('moonLogistics.requirementsMissing') : moonEconomy.queue.length >= 5 ? t('moonLogistics.queueFull') : moonEconomy.fields.used >= moonEconomy.fields.max ? t('moonLogistics.fieldsFull') : t('common.resourcesMissing') }}</button></div>
                                        </div>
                                    </div>
                                </article>
                                <CatalogReferenceCard v-for="item in visibleNativeItems" :key="item.code" :item="item" />
                            </div></div>
                        </div>
                    </div>
                </section>
                <details class="hud-legend"><summary>{{ t('extensionCatalog.legendTitle') }}</summary><CatalogLegend /></details>
                <div class="mt-4 flex flex-wrap gap-2"><Link class="button button-outline" :href="route('moon.show', { planet: planet.id, orbit: moon.orbit })">{{ t('moonLogistics.moonDetails') }}</Link><Link class="button button-quiet" :href="route('dashboard')">{{ t('nav.command') }}</Link></div>
                </HudCatalogLayout>
            </section>
        </main>
    </GameLayout>
</template>

<style scoped>
.moon-resource-strip { min-height: 0; margin-bottom: 16px; }
.moon-resource-strip .research-resource-strip { margin: 0; }
.hud-legend { padding-bottom: 12px; }
.hud-legend summary { color: #b8c8d0; font-size: 11px; cursor: pointer; }
.hud-legend :deep(.catalog-legend) { margin-bottom: 0; }
.moon-rename-panel { display: flex; justify-content: flex-end; margin: 0 0 16px; }
.moon-rename-form { display: flex; flex-wrap: wrap; align-items: end; gap: 10px; }
.moon-rename-form label { display: grid; gap: 6px; color: #8291a2; font-size: 10px; }
.moon-rename-form input { min-height: 38px; padding: 0 10px; border: 1px solid var(--line); color: var(--text); background: #0b121b; }
.moon-rename-form .field-error { flex-basis: 100%; margin: 0; }
.buildings-section { margin-top: 0; }
.building-pos { height: auto; background: transparent; }
.building-pos .pos-container { display: flex; height: auto; align-items: flex-start; gap: 18px; }
.building-pos .pos-menu { width: 175px; flex: 0 0 175px; align-items: stretch; gap: 5px; overflow: visible; }
.building-filters > .panel-kicker { padding: 8px 10px; }
.building-filter { display: flex; align-items: center; gap: 10px; width: 100%; padding: 11px 10px; border: 1px solid transparent; color: #aab8c7; background: transparent; text-align: left; cursor: pointer; }
.building-filter :deep(svg) { color: var(--accent); font-size: 16px; }
.building-filter span { flex: 1; font-size: 11px; }
.building-filter small { color: #8291a2; font-size: 10px; }
.building-filter:hover, .building-filter.active { border-color: rgba(68, 217, 173, .35); color: #e6edf4; background: rgba(68, 217, 173, .1); }
.building-filter:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.building-pos .pos-content { min-width: 0; height: auto; overflow: visible; border: 0; }
.building-pos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 270px), 1fr)); gap: 14px; }
.building-pos-card { min-width: 0; border: 1px solid color-mix(in srgb, currentColor 35%, transparent); background: rgba(5, 20, 24, .65); }
.building-pos-card .pos-product { height: 100%; color: var(--text); }
.building-pos-card .building-pos-image { position: relative; display: grid; place-items: center; width: 100%; aspect-ratio: 80 / 69; overflow: hidden; color: var(--accent); background: radial-gradient(circle, rgba(86, 214, 194, .18), #071418); font-size: 40px; }
.building-pos-image img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.building-pos-image img:not([hidden]) + .building-image-fallback { display: none; }
.building-rarity { position: absolute; top: 10px; left: 10px; padding: 4px 8px; border-radius: 2px; background: rgba(4, 12, 16, .9); font-size: 10px; }
.building-level { position: absolute; top: 10px; right: 10px; padding: 4px 8px; border: 1px solid rgba(232, 190, 104, .6); color: #e8be68; background: rgba(4, 12, 16, .9); font-size: 10px; }
.building-pos-body { display: flex; flex: 1; flex-direction: column; gap: 10px; padding: 14px; }
.building-pos-body .building-title { align-items: center; }
.building-pos-body .building-title h3 { font-size: 14px; }
.building-pos-body .building-main { flex: 1; }
.building-pos-body .building-main > p { font-size: 11px; }
.building-pos-body .building-stats { font-size: 10px; }
.building-pos-body .building-action { display: grid; grid-template-columns: minmax(0, 1fr); align-items: stretch; }
.building-pos-body .building-upgrade, .building-pos-body .building-cost strong { min-width: 0; font-size: 10px; }
@media (max-width: 1100px) {
    .building-pos .pos-container { flex-direction: column; }
    .building-pos .pos-menu { width: 100%; flex: auto; flex-direction: row; flex-wrap: wrap; }
    .building-filters > .panel-kicker { flex-basis: 100%; }
    .building-filter { width: auto; flex: 1 1 130px; }
    .building-pos .pos-content { width: 100%; }
}
</style>
