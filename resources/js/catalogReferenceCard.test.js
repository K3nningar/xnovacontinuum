import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { artifactExtensionItems, buildingExtensionItems, moonNativeItems, officerNativeItems, shipExtensionItems, shipNativeItems } from './expansionCatalog.js';
import { referenceElementImage } from './elementImages.js';

const source = readFileSync(new URL('./Components/CatalogReferenceCard.vue', import.meta.url), 'utf8');
const template = parse(source).descriptor.template.content;

async function renderCard(item) {
    const app = createSSRApp({ template, setup: () => ({ item, referenceElementImage, t: (key) => key }) });
    app.component('ExpansionBadge', { props: ['pack'], render() { return h('span', `extension:${this.pack}`); } });
    app.component('RarityBadge', { props: ['rarity'], render() { return h('span', `rarity:${this.rarity}`); } });
    return renderToString(app);
}

test('native reference cards show their rarity without an extension badge', async () => {
    const html = await renderCard(shipNativeItems[0]);

    assert.match(html, /extensionCatalog\.items\.drill\.name/);
    assert.match(html, /rarity:remarkable/);
    assert.match(html, /extensionCatalog\.productionUnavailable/);
    assert.match(html, /\bis-unavailable\b/);
    assert.doesNotMatch(html, /extension:/);
});

test('extension reference cards retain their extension badge', async () => {
    const html = await renderCard(shipExtensionItems[0]);

    assert.match(html, /extension:trading_aces/);
    assert.match(html, /rarity:exceptional/);
});

test('the excavator reference card displays its named building image', async () => {
    const html = await renderCard(buildingExtensionItems[0]);

    assert.match(html, /src="\/images\/buildings\/excavator\.webp"/);
    assert.match(html, /alt="extensionCatalog\.items\.excavator\.name"/);
});

test('all reference categories resolve their images and extension banners use the image frame', async () => {
    const cases = [
        [buildingExtensionItems, 'buildings'],
        [moonNativeItems, 'buildings'],
        [shipExtensionItems, 'ships'],
        [shipNativeItems, 'ships'],
        [officerNativeItems, 'officers'],
        [artifactExtensionItems, 'artifacts'],
    ];

    for (const [items, directory] of cases) {
        for (const item of items) {
            const html = await renderCard(item);
            assert.ok(html.includes(`src="/images/${directory}/${item.key}.webp"`));
            assert.match(html, /building-image-fallback/);
            assert.match(html, /class="building-rarity"/);
            if (item.extension) {
                assert.match(html, /class="building-extension"/);
                assert.ok(html.indexOf('building-extension') < html.indexOf('catalog-reference-heading'));
            } else {
                assert.doesNotMatch(html, /building-extension/);
            }
        }
    }
});

test('reference cards apply every rarity class and share the colored catalog corners', async () => {
    const rarities = ['ordinary', 'remarkable', 'exceptional', 'epic', 'legendary', 'mythic', 'signature', 'unique'];
    const css = readFileSync(new URL('../css/app.css', import.meta.url), 'utf8');

    for (const rarity of rarities) {
        const html = await renderCard({ ...shipNativeItems[0], rarity });

        assert.match(html, new RegExp(`class="card catalog-reference-card rarity-${rarity}(?: |")`));
        assert.match(css, new RegExp(String.raw`\.rarity-${rarity}\s*\{[^}]*color:`));
    }

    assert.match(css, /\.hud-app \.building-pos-card::after, \.hud-app \.catalog-reference-card::after\s*\{[^}]*--hud-corner-color:\s*currentColor/);
    assert.match(css, /\.hud-app \.catalog-reference-card::after[^}]*--hud-corner-color, #b8cbd3/);
    assert.match(css, /article\.catalog-reference-card\.rarity-unique\s*\{[^}]*var\(--rarity-unique-rainbow\) border-box/);
});
