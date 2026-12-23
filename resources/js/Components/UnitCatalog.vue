<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.6.0-alpha
Revision : 34ddc84
Description : Renders the UnitCatalog Vue component.
-->

<script setup>
import { computed, reactive } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route as ziggyRoute } from 'ziggy-js';
import infosFr from '../i18n/infos-fr.json';
import { elementImage } from '../elementImages.js';
import ElementInfoButton from './ElementInfoButton.vue';
import RarityBadge from './RarityBadge.vue';
import ExpansionBadge from './ExpansionBadge.vue';
import CatalogGrid from './CatalogGrid.vue';
import CatalogLegend from './CatalogLegend.vue';
import CatalogReferenceCard from './CatalogReferenceCard.vue';
import HudCatalogLayout from './HudCatalogLayout.vue';
import { catalogCategories, defenceFilters, matchesCatalogCategory, shipFilters } from '../catalogFilters.js';
import { extensionForItem, unitCatalogSections } from '../expansionCatalog.js';

const props = defineProps({ units: Array, queue: Array, planet: Object, unitType: String, title: String, eyebrow: String, heading: String, subtitle: String, icon: String });
const page = usePage();
const { t, n, locale } = useI18n();
// Keep independent selections for the base and extension catalogs.
const selectedCategory = reactive({ base: 'all', extension: 'all' });
const groups = computed(() => props.unitType === 'ships' ? shipFilters : defenceFilters);
const sections = computed(() => unitCatalogSections(props.unitType, props.units, page.props.enabledExtensions ?? []));
const sectionCategories = (section) => catalogCategories(section.items, groups.value);
const visibleCount = (section) => section.items.filter((item) => matchesCatalogCategory(item, selectedCategory[section.key], sectionCategories(section))).length;
const route = (name, params) => ziggyRoute(name, params, true, page.props.ziggy);
const researchKeys = { 106: 'spy_technology_level', 109: 'military_technology_level', 110: 'defence_technology_level', 111: 'shield_technology_level', 113: 'energy_technology_level', 114: 'hyperspace_technology_level', 115: 'combustion_technology_level', 117: 'impulse_technology_level', 118: 'hyperspace_drive_level', 120: 'laser_technology_level', 121: 'ion_technology_level', 122: 'plasma_technology_level', 199: 'graviton_technology_level' };
const buildingKeys = { 14: 'robot_factory', 15: 'nano_factory', 20: 'defence_center', 21: 'hangar', 31: 'laboratory', 44: 'missile_silo' };
const officerKeys = { 609: 'bunker', 614: 'raider', 615: 'emperor' };
const unitNames = { 202:'small_cargo',203:'large_cargo',204:'light_fighter',205:'heavy_fighter',206:'cruiser',207:'battleship',208:'colony_ship',209:'recycler',210:'espionage_probe',211:'bomber',212:'solar_satellite',213:'destroyer',214:'deathstar',215:'battlecruiser',216:'supernova',217:'planetary_destroyer',401:'rocket_launcher',402:'light_laser',403:'heavy_laser',404:'gauss_cannon',405:'ion_cannon',406:'plasma_turret',407:'small_shield_dome',408:'large_shield_dome',409:'planetary_protector',502:'anti_ballistic_missile',503:'interplanetary_missile' };
const format = (value) => n(Number(value ?? 0), 'game');
const formatDate = (value) => new Intl.DateTimeFormat(locale.value, { dateStyle: 'short', timeStyle: 'medium' }).format(new Date(value));
function unitName(unit) { const key = unitNames[unit.code]; return unit.factionName ?? page.props.factionSettings?.[props.unitType]?.[unit.code]?.name ?? (key ? t(`unitNames.${key}`) : unit.name); }
function requirementName(code) {
    const research = researchKeys[code];
    const building = buildingKeys[code];
    const officer = officerKeys[code];
    return research ? t(`researchLabels.${research}`) : building ? t(`buildingCatalog.${building}.name`) : officer ? t(`officerNames.${officer}`) : t('units.requirementPrefix', { code });
}
/** Submit one unit order through the type-specific endpoint; unique units always have quantity one. */
function build(unit, event) {
    const endpoint = props.unitType === 'ships' ? 'planet.ships.store' : 'planet.defences.store';
    router.post(route(endpoint, props.planet.id), { code: unit.code, quantity: unit.unique ? 1 : Number(event.target.quantity.value) }, { preserveScroll: true });
}
</script>

<template>
    <HudCatalogLayout :eyebrow="eyebrow" :title="heading" :subtitle="subtitle" :icon="icon">
        <template #sidebar>
            <section class="production-queue">
                <div class="panel-heading"><div><span class="panel-kicker">{{ t('production.planetarySite') }}</span><h2>{{ t('production.queue') }}</h2></div><span class="panel-count">{{ queue.length }} / 5</span></div>
                <article v-for="entry in queue" :key="entry.id" class="unit-queue-row"><span class="queue-position">{{ entry.position }}</span><div><strong>{{ unitName({ code: entry.code, name: entry.name }) }} × {{ entry.quantity }}</strong><small>{{ entry.completed }} {{ t('production.finished') }} · {{ t('production.finish') }} {{ formatDate(entry.completesAt) }}</small><strong class="unit-queue-time">{{ t('units.seconds', { count: format(entry.remainingSeconds) }) }}</strong></div></article>
                <p v-if="!queue.length" class="queue-empty">{{ t('production.noneInProduction') }}</p>
            </section>
        </template>
        <section v-for="section in sections" :key="section.key" class="data-panel unit-catalog" :class="{ 'shipyard-unit-catalog': unitType === 'ships' }">
        <div class="panel-heading"><div><span class="panel-kicker">{{ t(section.key === 'base' ? 'production.installations' : 'extensionCatalog.extensionLabel') }}</span><h2>{{ section.key === 'base' ? title : t('extensionCatalog.shipsHeading') }}</h2></div><span class="panel-count">{{ visibleCount(section) }} / {{ section.items.length }}</span></div>
        <details v-if="section.key === 'base'" class="hud-legend"><summary>{{ t('extensionCatalog.legendTitle') }}</summary><CatalogLegend /></details>
        <CatalogGrid v-model="selectedCategory[section.key]" :items="section.items" :groups="groups" class="catalog-pos-wrap">
            <template v-for="unit in section.items" :key="unit.code">
            <article v-if="typeof unit.code === 'number'" v-show="matchesCatalogCategory(unit, selectedCategory[section.key], sectionCategories(section))" class="card building-pos-card" :class="`rarity-${unit.rarity}`">
                <div class="pos-product">
                    <div class="img building-pos-image">
                        <slot name="image" :unit="unit" :label="unitName(unit)" />
                        <span class="building-image-fallback" aria-hidden="true">{{ unitName(unit).charAt(0) }}</span>
                        <RarityBadge class="building-rarity" :rarity="unit.rarity" />
                        <ExpansionBadge v-if="extensionForItem(props.unitType, unit.code)" class="building-extension" :pack="extensionForItem(props.unitType, unit.code)" />
                        <span class="building-level" :aria-label="`${format(unit.count)} ${t('production.inService')}`">{{ format(unit.count) }}</span>
                    </div>
                    <div class="building-pos-body">
                        <div class="building-title"><h3>{{ unitName(unit) }}</h3><ElementInfoButton :id="`unit_${unit.key}`" :name="unitName(unit)" :description="infosFr[`unit_${unit.key}`]?.description" :image-src="unit.factionImage ?? elementImage(unitType === 'ships' ? 'ship' : 'defence', unit.key)" /></div>
                        <div class="building-main">
                            <span class="unit-owned">{{ format(unit.count) }} {{ t('production.inService') }}<span v-if="unit.queued"> · {{ format(unit.queued) }} {{ t('production.queued') }}</span></span>
                            <div class="unit-requirements"><span v-for="req in unit.requirements" :key="req.code" :class="{ 'requirement-met': req.current >= req.level }">{{ requirementName(req.code) }} {{ t('units.level', { level: req.level }) }} · {{ t('units.requirementProgress', { current: req.current, required: req.level }) }}</span><span v-if="!unit.requirements.length" class="requirement-met">{{ t('units.noRequirement') }}</span></div>
                        </div>
                        <div class="building-action">
                            <div class="building-cost"><span>{{ t('catalogFilters.unitCost') }}</span><strong class="metal-symbol">▰ {{ format(unit.cost.metal) }}</strong><strong class="crystal-symbol">◇ {{ format(unit.cost.crystal) }}</strong><strong class="deut-symbol">⬡ {{ format(unit.cost.deuterium) }}</strong></div>
                            <form class="unit-order" @submit.prevent="build(unit, $event)"><input name="quantity" type="number" min="1" :max="unit.maxAffordable || 1" value="1" :disabled="!unit.canBuild || unit.unique" :aria-label="t('production.quantity', { name: unitName(unit) })"><button class="button button-primary" type="submit" :disabled="!unit.canBuild">{{ unit.unique ? t('production.buildUnique') : unit.canBuild ? t('production.addToQueue') : !unit.requirementsMet ? t('units.requirementsMissing') : t('units.resourcesMissing') }}</button></form>
                        </div>
                    </div>
                </div>
            </article>
            <CatalogReferenceCard v-else v-show="matchesCatalogCategory(unit, selectedCategory[section.key], sectionCategories(section))" :item="unit" />
            </template>
        </CatalogGrid>
        </section>
    </HudCatalogLayout>
</template>

<style scoped>
.production-queue { margin: 0; padding-top: 20px; border-top: 1px solid rgba(205, 222, 230, .14); }
.production-queue .panel-heading { padding: 0 0 10px; }
.unit-queue-row { grid-template-columns: 25px minmax(0, 1fr); padding: 14px 0; }
.queue-empty { padding: 14px 0; }
.hud-legend { padding: 12px 18px 0; }
.hud-legend summary { color: #b8c8d0; font-size: 11px; cursor: pointer; }
.hud-legend summary:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }
.hud-legend :deep(.catalog-legend) { margin-bottom: 0; }
.shipyard-unit-catalog :deep(.building-pos-grid) { grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr)); }
.shipyard-unit-catalog :deep(.building-pos-image) { aspect-ratio: 4 / 3 !important; }
.shipyard-unit-catalog :deep(.building-pos-image img) { object-fit: cover !important; }
.shipyard-unit-catalog :deep(.building-rarity), .shipyard-unit-catalog :deep(.building-level) { z-index: 1; }
</style>
