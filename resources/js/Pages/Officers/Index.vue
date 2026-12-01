<!--
Author / Contributor : K3nningar
Code Version : 0.3.0-alpha
Revision : 34ddc84
Description : Renders the Index Inertia page.
-->

<script setup>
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
<Head :title="t('production.officerTitle')"/><GameLayout><main class="command-layout"><section class="command-content">
<div v-if="!officersEnabled" class="rounded border border-amber-500 bg-amber-950 p-4 text-amber-200" role="alert">{{ t('officers.moduleDisabled') }}</div>
<template v-else>
<div v-if="page.props.flash?.success" class="flash-message" role="status">{{ t('production.officerRecruitSuccess') }}</div><div v-if="Object.keys(page.props.errors||{}).length" class="form-alert" role="alert">{{Object.values(page.props.errors)[0]}}</div>
<div class="command-heading"><div><p class="eyebrow"><span class="eyebrow-line"></span>{{ t('officers.eyebrow') }}</p><h1>{{ t('officers.heading') }}</h1><p class="command-subtitle">{{ t('officers.subtitle') }}</p></div><div class="officer-points"><span>{{ t('officers.points') }}</span><strong>✦ {{points}}</strong></div></div>
<section v-for="section in sections" :key="section.key" class="data-panel" :class="{ 'extension-reference': section.key === 'extension' }"><div class="panel-heading"><div><span class="panel-kicker">{{ t(section.key === 'base' ? 'officers.staff' : 'extensionCatalog.extensionLabel') }}</span><h2>{{ t(section.key === 'base' ? 'officers.title' : 'extensionCatalog.officersHeading') }}</h2></div><span class="panel-count">{{ visibleCount(section) }} / {{ section.items.length }}</span></div>
<CatalogLegend v-if="section.key === 'base'" />
<CatalogGrid v-model="selectedCategory[section.key]" :items="section.items" :groups="officerFilters" class="catalog-pos-wrap">
    <template v-for="officer in section.items" :key="officer.code">
    <article v-if="typeof officer.code === 'number'" v-show="matchesCatalogCategory(officer, selectedCategory[section.key], sectionCategories(section))" class="card building-pos-card" :class="`rarity-${officer.rarity}`">
        <div class="pos-product">
            <div class="img building-pos-image">
                <img :src="`/images/officers/${officer.code}.webp`" :alt="officerName(officer.code)" loading="lazy" @error="$event.currentTarget.hidden = true">
                <span class="building-image-fallback" aria-hidden="true">{{ officer.code }}</span>
                <RarityBadge class="building-rarity" :rarity="officer.rarity" />
                <ExpansionBadge v-if="extensionForItem('officers', officer.code)" class="building-extension" :pack="extensionForItem('officers', officer.code)" />
                <span class="building-level">{{ t('production.officerLevel', { level: officer.level, max: officer.max }) }}</span>
            </div>
            <div class="building-pos-body">
                <div class="building-title"><span class="building-code">{{ officer.code }}</span><h3>{{ officerName(officer.code) }}</h3><ElementInfoButton :id="`officer_${officer.code}`" :name="officerName(officer.code)" :image-src="`/images/officers/${officer.code}.webp`" /></div>
                <div class="building-main">
                    <p>{{ t(`officers.${officer.key}`) }}</p>
                    <div class="unit-requirements"><span v-for="req in officer.requirements" :key="req.code" :class="{'requirement-met':req.current>=req.level}">{{ t('production.officerRequirement', { name: requirementName(req), level: req.level, current: req.current }) }}</span><span v-if="!officer.requirements.length" class="requirement-met">{{ t('units.noRequirement') }}</span></div>
                </div>
                <div class="building-action"><button class="button button-primary building-upgrade" :disabled="!officer.canRecruit||points<1" @click="recruit(officer)">{{officer.level>=officer.max?t('officers.maximum'):!officer.requirementsMet?t('common.missingRequirements'):!points?t('officers.noPoints'):t('officers.recruit')}}</button></div>
            </div>
        </div>
    </article>
    <CatalogReferenceCard v-else v-show="matchesCatalogCategory(officer, selectedCategory[section.key], sectionCategories(section))" :item="officer" />
    </template>
</CatalogGrid></section>
<section class="data-panel production-queue"><div class="panel-heading"><div><span class="panel-kicker">{{ t('officers.orders') }}</span><h2>{{ t('officers.waiting') }}</h2></div><span class="panel-count">{{queue.length}}</span></div><article v-for="entry in queue" :key="entry.id" class="unit-queue-row"><span class="queue-position">{{entry.position}}</span><div><strong>{{ officerName(entry.code) }}</strong><small>{{ t('units.endsAt', { date: formatDate(entry.completesAt) }) }}</small></div><strong class="unit-queue-time">{{entry.remainingSeconds}} s</strong></article><p v-if="!queue.length" class="queue-empty">{{ t('officers.noRecruitments') }}</p></section>
</template>
</section></main></GameLayout>
</template>

<style scoped>
.extension-reference { margin-top: 16px; }
</style>
