import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';
import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';

const source = readFileSync(new URL('./Components/RarityBadge.vue', import.meta.url), 'utf8');
const template = parse(source).descriptor.template.content;

test('unique rarity retains its readable label and receives the unique style', async () => {
    const app = createSSRApp({ template, setup: () => ({ rarity: 'unique', t: () => 'Unique' }) });
    const html = await renderToString(app);

    assert.match(html, /class="rarity-badge rarity-unique"/);
    assert.match(html, /<span>Unique<\/span>/);
});

test('unique rarity uses a rainbow for badges and catalog card borders', () => {
    const css = readFileSync(new URL('../css/app.css', import.meta.url), 'utf8');

    assert.match(css, /--rarity-unique-rainbow:\s*linear-gradient\(/);
    assert.match(css, /\.rarity-badge\.rarity-unique\s*\{[^}]*var\(--rarity-unique-rainbow\) border-box/);
    assert.match(css, /article\.building-pos-card\.rarity-unique, article\.catalog-reference-card\.rarity-unique\s*\{[^}]*var\(--rarity-unique-rainbow\) border-box/);
    assert.match(css, /\.rarity-badge\.rarity-unique > span\s*\{[^}]*background-clip:\s*text/);
});
