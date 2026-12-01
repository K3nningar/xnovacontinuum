import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';
import { createSSRApp } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { extensionPacks } from './expansionCatalog.js';

const source = readFileSync(new URL('./Components/ExpansionBadge.vue', import.meta.url), 'utf8');
const { descriptor } = parse(source);

test('extension badges use their assigned pack colors', async () => {
    const colors = {
        ground_command: '#00791a',
        trading_aces: '#e8be68',
        world_of_wonders: '#f27b78',
        imperial_fleet: '#ff0000',
    };
    const rarities = {
        ground_command: 'remarkable',
        trading_aces: 'legendary',
        world_of_wonders: 'mythic',
        imperial_fleet: 'signature',
    };
    const css = readFileSync(new URL('../css/app.css', import.meta.url), 'utf8');

    assert.deepEqual(new Set(Object.keys(colors)), new Set(extensionPacks));

    for (const [pack, color] of Object.entries(colors)) {
        const app = createSSRApp({ template: descriptor.template.content, setup: () => ({ pack, t: (key) => key }) });
        const html = await renderToString(app);

        assert.match(html, new RegExp(`class="extension-badge extension-${pack}"`));
        assert.ok(html.includes(`extensionCatalog.packs.${pack}`));
        assert.ok(descriptor.styles[0].content.includes(`.extension-${pack} { color: ${color}; }`));
        assert.match(css, new RegExp(String.raw`\.rarity-${rarities[pack]}\s*\{[^}]*color:\s*${color}\s*;`));
    }

    assert.match(descriptor.styles[0].content, /border:\s*1px solid color-mix\(in srgb, currentColor/);
    assert.match(descriptor.styles[0].content, /background:\s*rgba\(4, 12, 16, \.9\)/);
});

test('catalog image badges span the bottom of the image', () => {
    const css = readFileSync(new URL('../css/app.css', import.meta.url), 'utf8');
    const rule = css.match(/\.building-extension\s*\{([^}]*)\}/)?.[1];

    assert.ok(rule);
    assert.match(rule, /position:\s*absolute/);
    assert.match(rule, /bottom:\s*0/);
    assert.match(rule, /left:\s*0/);
    assert.match(rule, /right:\s*0/);
    assert.match(rule, /justify-content:\s*center/);

    for (const component of ['./Components/UnitCatalog.vue', './Pages/Officers/Index.vue']) {
        const template = parse(readFileSync(new URL(component, import.meta.url), 'utf8')).descriptor.template.content;
        assert.match(template, /<div class="img building-pos-image">[\s\S]*?<ExpansionBadge[^>]*class="building-extension"[^>]*\/>[\s\S]*?<\/div>/);
    }
});
