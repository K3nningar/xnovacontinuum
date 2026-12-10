<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.4.1-alpha
Revision : 34ddc84
Description : Displays non-operational extension records from the design spreadsheet.
-->

<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { usePage } from '@inertiajs/vue3';
import CatalogGrid from './CatalogGrid.vue';
import CatalogReferenceCard from './CatalogReferenceCard.vue';
import { catalogCategories, matchesCatalogCategory } from '../catalogFilters.js';
import { enabledExtensionItems } from '../expansionCatalog.js';

const props = defineProps({
    items: { type: Array, required: true },
    groups: { type: Array, required: true },
    title: { type: String, required: true },
    filterNamespace: { type: String, default: 'catalogFilters' },
});

const selectedCategory = ref('all');
const { t } = useI18n();
const page = usePage();
const visibleItems = computed(() => enabledExtensionItems(props.items, page.props.enabledExtensions ?? []));
const categories = computed(() => catalogCategories(visibleItems.value, props.groups));
</script>

<template>
    <section v-if="visibleItems.length" class="data-panel extension-reference">
        <div class="panel-heading">
            <div><span class="panel-kicker">{{ t('extensionCatalog.extensionLabel') }}</span><h2>{{ title }}</h2></div>
            <span class="panel-count">{{ visibleItems.length }}</span>
        </div>
        <CatalogGrid v-model="selectedCategory" :items="visibleItems" :groups="groups" :filter-namespace="filterNamespace" class="catalog-pos-wrap">
            <slot v-for="item in visibleItems" :key="item.code" name="item" :item="item" :visible="matchesCatalogCategory(item, selectedCategory, categories)">
                <CatalogReferenceCard v-show="matchesCatalogCategory(item, selectedCategory, categories)" :item="item" />
            </slot>
        </CatalogGrid>
    </section>
</template>

<style scoped>
.extension-reference { margin-top: 16px; }
</style>
