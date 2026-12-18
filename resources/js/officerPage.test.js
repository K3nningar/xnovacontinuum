import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { catalogCategories, matchesCatalogCategory, officerFilters } from './catalogFilters.js';
import { extensionForItem, officerCatalogSections } from './expansionCatalog.js';

const source = readFileSync(new URL('./Pages/Officers/Index.vue', import.meta.url), 'utf8');
const template = parse(source).descriptor.template.content;

async function renderOfficerPage(officersEnabled, selectedBaseCategory = 'all', officers = [], enabledExtensions = [], selectedExtensionCategory = 'all') {
    const sections = officerCatalogSections(officers, enabledExtensions);
    const selectedCategory = { base: selectedBaseCategory, extension: selectedExtensionCategory };
    const sectionCategories = (section) => catalogCategories(section.items, officerFilters);
    const app = createSSRApp({
        template,
        setup: () => ({
            officersEnabled,
            sections,
            sectionCategories,
            visibleCount: (section) => section.items.filter((item) => matchesCatalogCategory(item, selectedCategory[section.key], sectionCategories(section))).length,
            matchesCatalogCategory,
            extensionForItem,
            officerName: (code) => `officer-${code}`,
            requirementName: (requirement) => String(requirement.code),
            recruit: () => {},
            queue: [],
            points: 3,
            page: { props: { flash: {}, errors: {} } },
            t: (key) => key,
            selectedCategory,
            officerFilters: [],
        }),
    });
    app.component('Head', { render: () => null });
    app.component('RarityBadge', { render: () => null });
    app.component('ExpansionBadge', { props: ['pack'], render() { return h('span', `extension:${this.pack}`); } });
    app.component('ElementInfoButton', { render: () => null });
    app.component('CatalogLegend', { render: () => null });
    app.component('CatalogReferenceCard', { props: ['item'], render() { return h('span', this.item.key); } });
    app.component('GameLayout', { render() { return h('div', this.$slots.default?.()); } });
    app.component('CatalogGrid', { render() { return h('div', this.$slots.default?.()); } });

    return renderToString(app);
}

test('the disabled officer module only displays its warning', async () => {
    const html = await renderOfficerPage(false);

    assert.match(html, /role="alert"[^>]*>officers\.moduleDisabled/);
    assert.doesNotMatch(html, /officers-queue|officers-points|officers\.staff/);
});

test('native officer references follow the main catalog filter', async () => {
    const html = await renderOfficerPage(true, 'scientific_specialists');

    assert.match(html, /<span>pioneer<\/span>/);
    assert.match(html, /<span style="display:none;">collector<\/span>/);
});

test('the enabled officer module displays its catalog and recruitment queue', async () => {
    const html = await renderOfficerPage(true);

    assert.doesNotMatch(html, /officers\.moduleDisabled/);
    assert.match(html, /officers\.staff/);
    assert.match(html, /officers-queue/);
    assert.match(html, /officers-points/);
    assert.match(html, /pioneer/);
    assert.match(html, /collector/);
});

test('playable extension officers appear only in the extension section and retain recruitment controls', async () => {
    const officers = [601, 609, 614, 615, 616].map((code) => ({ code, key: `officer_${code}`, rarity: 'legendary', level: 0, max: 1, requirements: [], canRecruit: true, requirementsMet: true }));
    const html = await renderOfficerPage(true, 'all', officers, ['imperial_fleet', 'trading_aces']);
    const [base, extension] = html.split('extensionCatalog.officersHeading');

    assert.match(base, /officer-601/);
    for (const code of [609, 614, 615]) {
        assert.doesNotMatch(base, new RegExp(`officer-${code}`));
        assert.match(extension, new RegExp(`officer-${code}`));
    }
    assert.match(extension, /extension:imperial_fleet/);
    assert.match(extension, /officers\.recruit/);
    assert.match(extension, /officer-616/);
    assert.match(extension, /extension:trading_aces/);
    assert.equal((extension.match(/officer-616/g) ?? []).length >= 1, true);

    const filtered = await renderOfficerPage(true, 'all', officers, ['imperial_fleet', 'trading_aces'], 'commerce_specialists');
    assert.match(filtered, /class="card building-pos-card officers-card rarity-legendary" style="display:none;"/);
    assert.match(filtered, /officer-616/);

    const disabled = await renderOfficerPage(true, 'all', officers, ['trading_aces']);
    assert.doesNotMatch(disabled, /officer-(609|614|615)|extension:imperial_fleet/);
    assert.match(disabled, /officer-616/);
});
