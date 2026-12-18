import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { catalogCategories, matchesCatalogCategory, shipFilters } from './catalogFilters.js';
import { extensionForItem, unitCatalogSections } from './expansionCatalog.js';

const template = parse(readFileSync(new URL('./Components/UnitCatalog.vue', import.meta.url), 'utf8')).descriptor.template.content;
const unit = (code, key, unique = false) => ({
    code, key, unique, rarity: 'epic', name: key, count: 0, queued: 0, requirements: [],
    cost: { metal: 1, crystal: 1, deuterium: 0 }, canBuild: true, requirementsMet: true, maxAffordable: 2,
});

async function renderCatalog(enabledExtensions, extensionCategory = 'all') {
    const units = [unit(202, 'small_cargo'), unit(216, 'supernova'), unit(217, 'planetary_destroyer', true)];
    const selectedCategory = { base: 'all', extension: extensionCategory };
    const sections = unitCatalogSections('ships', units, enabledExtensions);
    const sectionCategories = (section) => catalogCategories(section.items, shipFilters);
    const app = createSSRApp({
        template,
        setup: () => ({
            sections, selectedCategory, sectionCategories, matchesCatalogCategory, extensionForItem,
            visibleCount: (section) => section.items.filter((item) => matchesCatalogCategory(item, selectedCategory[section.key], sectionCategories(section))).length,
            groups: shipFilters, unitType: 'ships', props: { unitType: 'ships' }, title: 'ships', eyebrow: '', heading: '', subtitle: '', icon: '', queue: [],
            unitName: (item) => item.key ?? item.name, format: String, formatDate: String,
            requirementName: String, elementImage: () => '', infosFr: {}, build: () => {}, t: (key) => key,
        }),
    });
    app.component('CatalogGrid', { render() { return h('div', this.$slots.default?.()); } });
    app.component('HudCatalogLayout', { render() { return h('div', [this.$slots.sidebar?.(), this.$slots.default?.()]); } });
    app.component('CatalogReferenceCard', { props: ['item'], render() { return h('span', this.item.key); } });
    app.component('CatalogLegend', { render: () => null });
    app.component('ElementInfoButton', { render: () => null });
    app.component('RarityBadge', { render: () => null });
    app.component('ExpansionBadge', { props: ['pack'], render() { return h('span', `extension:${this.pack}`); } });
    return renderToString(app);
}

test('playable extension ships appear only in the extension section and retain construction controls', async () => {
    const html = await renderCatalog(['imperial_fleet', 'trading_aces']);
    const [base, extension] = html.split('extensionCatalog.shipsHeading');

    assert.match(base, /small_cargo/);
    assert.doesNotMatch(base, /supernova|planetary_destroyer/);
    assert.match(extension, /supernova/);
    assert.match(extension, /planetary_destroyer/);
    assert.match(extension, /super_cargo/);
    assert.match(extension, /production.addToQueue/);
    assert.match(extension, /production.buildUnique/);
    assert.match(extension, /extension:imperial_fleet/);
});

test('the extension filter and disabled packs apply independently of the base catalog', async () => {
    const filtered = await renderCatalog(['imperial_fleet', 'trading_aces'], 'flagships');
    const [, extension] = filtered.split('extensionCatalog.shipsHeading');
    assert.match(extension, /<span style="display:none;">super_cargo<\/span>/);
    assert.match(extension, /supernova/);

    const disabled = await renderCatalog(['trading_aces']);
    assert.doesNotMatch(disabled, /supernova|planetary_destroyer/);
    assert.match(disabled, /super_cargo/);
});
