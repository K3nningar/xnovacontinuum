<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.6.0-alpha
Revision : 34ddc84
Description : Renders the Index Inertia page.
-->

<script setup>
import IconifyIcon from '../../Components/IconifyIcon.vue';
import { computed, reactive } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { route as ziggyRoute } from 'ziggy-js';
import { useI18n } from 'vue-i18n';
import GameLayout from '../../Layouts/GameLayout.vue';
import ElementInfoButton from '../../Components/ElementInfoButton.vue';
import RarityBadge from '../../Components/RarityBadge.vue';
import ExpansionBadge from '../../Components/ExpansionBadge.vue';
import CatalogGrid from '../../Components/CatalogGrid.vue';
import CatalogLegend from '../../Components/CatalogLegend.vue';
import CatalogReferenceCard from '../../Components/CatalogReferenceCard.vue';
import { catalogCategories, matchesCatalogCategory, officerFilters } from '../../catalogFilters.js';
import { extensionForItem, officerCatalogSections } from '../../expansionCatalog.js';
const props=defineProps({user:Object,officers:Array,points:Number,queue:Array,officersEnabled:Boolean});
const selectedCategory = reactive({ base: 'all', extension: 'all' });
const page = usePage();
const sections = computed(() => officerCatalogSections(props.officers, page.props.enabledExtensions ?? []));
function sectionCategories(section) { return catalogCategories(section.items, officerFilters); }
function visibleCount(section) { return section.items.filter((officer) => matchesCatalogCategory(officer, selectedCategory[section.key], sectionCategories(section))).length; }
const { t, locale } = useI18n();
const route = (name, params) => ziggyRoute(name, params, true, page.props.ziggy);
const formatDate = (value) => new Intl.DateTimeFormat(locale.value, { dateStyle: 'short', timeStyle: 'medium' }).format(new Date(value));
const officerKeys = { 601: 'geologist', 602: 'admiral', 603: 'engineer', 604: 'technocrat', 605: 'constructor', 606: 'scientist', 607: 'stockman', 608: 'defender', 609: 'bunker', 610: 'spy', 611: 'commander', 612: 'destroyer', 613: 'general', 614: 'raider', 615: 'emperor', 616: 'merchant' };
function officerName(code) {
    const officerKey = officerKeys[code];

    return officerKey ? t(`officerNames.${officerKey}`) : String(code);
}

function requirementName(requirement) {
    return officerKeys[requirement.code] ? officerName(requirement.code) : t('units.requirementPrefix', { code: requirement.code });
}

function recruit(officer){router.post(route('officers.store'),{code:officer.code},{preserveScroll:true});}
</script>
<template>
    <div>
        <Head :title="t('production.officerTitle')" />
        <GameLayout>
            <main class="command-layout officers-page">
                <section class="command-content">
                    <div v-if="!officersEnabled" class="rounded border border-amber-500 bg-amber-950 p-4 text-amber-200" role="alert">{{ t('officers.moduleDisabled') }}</div>
                    <template v-else>
                        <div v-if="page.props.flash?.success" class="flash-message" role="status">{{ t('production.officerRecruitSuccess') }}</div>
                        <div v-if="Object.keys(page.props.errors || {}).length" class="form-alert" role="alert">{{ Object.values(page.props.errors)[0] }}</div>

                        <div class="officers-shell">
                            <aside class="officers-sidebar">
                                <div class="officers-intro">
                                    <div class="officers-emblem" aria-hidden="true"><IconifyIcon :icon="'tabler:military-rank'" /></div>
                                    <p class="panel-kicker">{{ t('officers.eyebrow') }}</p>
                                    <h1>{{ t('officers.heading') }}</h1>
                                    <p>{{ t('officers.subtitle') }}</p>
                                </div>
                                <div class="officers-points">
                                    <IconifyIcon :icon="'bi:stars'" aria-hidden="true" />
                                    <div><span>{{ t('officers.points') }}</span><strong>{{ points }}</strong></div>
                                </div>
                                <section class="officers-queue" aria-labelledby="officers-queue-title">
                                    <div class="officers-queue-heading">
                                        <div><span class="panel-kicker">{{ t('officers.orders') }}</span><h2 id="officers-queue-title">{{ t('officers.waiting') }}</h2></div>
                                        <span class="panel-count">{{ queue.length }}</span>
                                    </div>
                                    <article v-for="entry in queue" :key="entry.id" class="officers-queue-item">
                                        <span class="queue-position">{{ entry.position }}</span>
                                        <div><strong>{{ officerName(entry.code) }}</strong><small>{{ t('units.endsAt', { date: formatDate(entry.completesAt) }) }}</small><small class="officers-queue-time">{{ entry.remainingSeconds }} s</small></div>
                                    </article>
                                    <p v-if="!queue.length" class="officers-queue-empty">{{ t('officers.noRecruitments') }}</p>
                                </section>
                            </aside>

                            <div class="officers-content">
                                <section v-for="section in sections" :key="section.key" class="data-panel officers-catalog">
                                    <div class="panel-heading officers-catalog-heading">
                                        <div><span class="panel-kicker">{{ t(section.key === 'base' ? 'officers.staff' : 'extensionCatalog.extensionLabel') }}</span><h2>{{ t(section.key === 'base' ? 'officers.title' : 'extensionCatalog.officersHeading') }}</h2></div>
                                        <span class="panel-count">{{ visibleCount(section) }} / {{ section.items.length }}</span>
                                    </div>
                                    <details v-if="section.key === 'base'" class="officers-legend">
                                        <summary>{{ t('extensionCatalog.legendTitle') }}</summary>
                                        <CatalogLegend />
                                    </details>
                                    <CatalogGrid v-model="selectedCategory[section.key]" :items="section.items" :groups="officerFilters" class="catalog-pos-wrap officers-catalog-grid">
                                        <template v-for="officer in section.items" :key="officer.code">
                                            <article v-if="typeof officer.code === 'number'" v-show="matchesCatalogCategory(officer, selectedCategory[section.key], sectionCategories(section))" class="card building-pos-card officers-card" :class="`rarity-${officer.rarity}`">
                                                <div class="pos-product">
                                                    <div class="img building-pos-image">
                                                        <img :src="`/images/officers/${officer.key}.webp`" :alt="officerName(officer.code)" loading="lazy" @error="$event.currentTarget.hidden = true">
                                                        <span class="building-image-fallback" aria-hidden="true">{{ officerName(officer.code).charAt(0) }}</span>
                                                        <RarityBadge class="building-rarity" :rarity="officer.rarity" />
                                                        <ExpansionBadge v-if="extensionForItem('officers', officer.code)" class="building-extension" :pack="extensionForItem('officers', officer.code)" />
                                                        <span class="building-level">{{ t('production.officerLevel', { level: officer.level, max: officer.max }) }}</span>
                                                    </div>
                                                    <div class="building-pos-body">
                                                        <div class="building-title"><h3>{{ officerName(officer.code) }}</h3><ElementInfoButton :id="`officer_${officer.key}`" :name="officerName(officer.code)" :image-src="`/images/officers/${officer.key}.webp`" /></div>
                                                        <div class="building-main">
                                                            <p>{{ t(`officers.${officer.key}`) }}</p>
                                                            <div class="unit-requirements"><span v-for="req in officer.requirements" :key="req.code" :class="{ 'requirement-met': req.current >= req.level }">{{ t('production.officerRequirement', { name: requirementName(req), level: req.level, current: req.current }) }}</span><span v-if="!officer.requirements.length" class="requirement-met">{{ t('units.noRequirement') }}</span></div>
                                                        </div>
                                                        <div class="building-action"><button type="button" class="button button-primary building-upgrade" :disabled="!officer.canRecruit || points < 1" @click="recruit(officer)">{{ officer.level >= officer.max ? t('officers.maximum') : !officer.requirementsMet ? t('common.missingRequirements') : !points ? t('officers.noPoints') : t('officers.recruit') }}</button></div>
                                                    </div>
                                                </div>
                                            </article>
                                            <CatalogReferenceCard v-else v-show="matchesCatalogCategory(officer, selectedCategory[section.key], sectionCategories(section))" :item="officer" />
                                        </template>
                                    </CatalogGrid>
                                </section>
                            </div>
                        </div>
                    </template>
                </section>
            </main>
        </GameLayout>
    </div>
</template>

<style scoped>
.officers-shell { display: grid; grid-template-columns: 260px minmax(0, 1fr); align-items: start; border: 1px solid rgba(205, 222, 230, .18); background: rgba(8, 18, 27, .7); }
.officers-sidebar { min-width: 0; padding: 26px 20px; border-right: 1px solid rgba(205, 222, 230, .14); }
.officers-intro { display: grid; justify-items: start; gap: 12px; }
.officers-emblem { display: grid; place-items: center; width: 58px; height: 58px; border: 1px solid rgba(68, 217, 173, .35); color: var(--accent); background: rgba(68, 217, 173, .08); font-size: 25px; }
.officers-intro .panel-kicker { margin: 8px 0 0; }
.officers-intro h1 { margin: 0; color: var(--text); font-size: 23px; line-height: 1.2; }
.officers-intro > p:last-child { margin: 0; color: #aab8c7; font-size: 12px; line-height: 1.6; }
.officers-points { display: flex; align-items: center; gap: 14px; margin-top: 22px; padding: 15px; border: 1px solid rgba(68, 217, 173, .25); background: rgba(68, 217, 173, .06); }
.officers-points > i { color: var(--accent); font-size: 24px; }
.officers-points div { display: grid; gap: 4px; }
.officers-points span { color: #aab8c7; font-size: 10px; letter-spacing: .08em; }
.officers-points strong { color: var(--accent); font-size: 24px; line-height: 1; }
.officers-queue { margin-top: 25px; padding-top: 20px; border-top: 1px solid rgba(205, 222, 230, .14); }
.officers-queue-heading { display: flex; justify-content: space-between; align-items: start; gap: 10px; }
.officers-queue-heading h2 { margin: 6px 0 0; color: var(--text); font-size: 15px; }
.officers-queue-item { display: flex; gap: 10px; padding: 14px 0; border-bottom: 1px solid rgba(205, 222, 230, .1); }
.officers-queue-item > div { display: grid; min-width: 0; gap: 5px; }
.officers-queue-item strong { color: var(--text); font-size: 11px; }
.officers-queue-item small, .officers-queue-empty { color: #aab8c7; font-size: 11px; line-height: 1.5; }
.officers-queue-item .officers-queue-time { color: var(--accent); }
.officers-queue-empty { margin: 15px 0 0; }
.officers-content { display: grid; min-width: 0; gap: 18px; padding: 22px; }
.officers-catalog { min-width: 0; }
.officers-catalog-heading { padding: 16px 18px; }
.officers-catalog-heading h2 { margin: 5px 0 0; }
.officers-legend { padding: 12px 18px 0; }
.officers-legend summary { color: #b8c8d0; font-size: 11px; cursor: pointer; }
.officers-legend summary:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }
.officers-legend :deep(.catalog-legend) { margin-bottom: 0; }
.officers-catalog-grid :deep(.building-pos-grid) { grid-template-columns: repeat(auto-fill, minmax(min(100%, 240px), 1fr)); }
.officers-catalog-grid :deep(.catalog-reference-card) { gap: 0; padding: 0; }
.officers-catalog-grid :deep(.catalog-reference-heading) { padding: 14px 14px 0; }
.officers-catalog-grid :deep(.catalog-reference-card > p) { padding: 10px 14px 0; }
.officers-catalog-grid :deep(.catalog-reference-card > small) { padding: 10px 14px 14px; }
.officers-card .building-pos-image, .officers-catalog-grid :deep(.catalog-reference-image) { aspect-ratio: 80 / 69; }
.officers-card .building-pos-image img, .officers-catalog-grid :deep(.catalog-reference-image img) { object-fit: cover; }
.officers-card .building-pos-body { gap: 12px; }
.officers-card .building-main > p { line-height: 1.6; }
@media (max-width: 1100px) {
    .officers-shell { grid-template-columns: 1fr; }
    .officers-sidebar { display: grid; grid-template-columns: minmax(0, 1fr) minmax(200px, .7fr); gap: 20px; border-right: 0; border-bottom: 1px solid rgba(205, 222, 230, .14); }
    .officers-points { align-self: start; margin-top: 0; }
    .officers-queue { grid-column: 1 / -1; margin-top: 0; }
}
@media (max-width: 600px) {
    .officers-sidebar { grid-template-columns: 1fr; padding: 20px 16px; }
    .officers-queue { grid-column: auto; }
    .officers-content { padding: 14px; }
    .officers-catalog-heading { padding: 14px; }
}
</style>
