import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { shipExtensionItems, shipNativeItems } from './expansionCatalog.js';

const source = readFileSync(new URL('./Components/CatalogReferenceCard.vue', import.meta.url), 'utf8');
const template = parse(source).descriptor.template.content;

async function renderCard(item) {
    const app = createSSRApp({ template, setup: () => ({ item, t: (key) => key }) });
    app.component('ExpansionBadge', { props: ['pack'], render() { return h('span', `extension:${this.pack}`); } });
    app.component('RarityBadge', { props: ['rarity'], render() { return h('span', `rarity:${this.rarity}`); } });
    return renderToString(app);
}

test('native reference cards show their rarity without an extension badge', async () => {
    const html = await renderCard(shipNativeItems[0]);

    assert.match(html, /extensionCatalog\.items\.drill\.name/);
    assert.match(html, /rarity:remarkable/);
    assert.match(html, /extensionCatalog\.referenceOnly/);
    assert.doesNotMatch(html, /extension:/);
});

test('extension reference cards retain their extension badge', async () => {
    const html = await renderCard(shipExtensionItems[0]);

    assert.match(html, /extension:trading_aces/);
    assert.match(html, /rarity:exceptional/);
});

test('reference cards apply every rarity class and share the colored catalog corners', async () => {
    const rarities = ['ordinary', 'remarkable', 'exceptional', 'epic', 'legendary', 'mythic', 'signature', 'unique'];
    const css = readFileSync(new URL('../css/app.css', import.meta.url), 'utf8');

    for (const rarity of rarities) {
        const html = await renderCard({ ...shipNativeItems[0], rarity });

        assert.match(html, new RegExp(`class="card catalog-reference-card rarity-${rarity}"`));
        assert.match(css, new RegExp(String.raw`\.rarity-${rarity}\s*\{[^}]*color:`));
    }

    assert.match(css, /\.hud-app \.building-pos-card::after, \.hud-app \.catalog-reference-card::after\s*\{[^}]*--hud-corner-color:\s*currentColor/);
    assert.match(css, /\.hud-app \.catalog-reference-card::after[^}]*--hud-corner-color, #b8cbd3/);
    assert.match(css, /article\.catalog-reference-card\.rarity-unique\s*\{[^}]*var\(--rarity-unique-rainbow\) border-box/);
});
