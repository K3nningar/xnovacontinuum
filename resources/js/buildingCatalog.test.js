/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.1-alpha
 * Revision : 34ddc84
 * Description : Tests the buildingCatalog.test JavaScript module.
 */

import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import test from 'node:test';
import { parse } from '@vue/compiler-sfc';
import { buildingCatalog, buildingCategories, buildingsInCategory } from './buildingCatalog.js';

test('filters the catalog into its real facility categories', () => {
    assert.deepEqual(buildingsInCategory(buildingCatalog, 'all'), buildingCatalog);
    assert.deepEqual(buildingsInCategory(buildingCatalog, 'industry_production').map((building) => building.key), ['metal', 'crystal', 'deuterium']);
    assert.deepEqual(buildingsInCategory(buildingCatalog, 'production').map((building) => building.key), ['solar', 'fusion', 'robot_factory', 'nano_factory']);
    assert.deepEqual(buildingsInCategory(buildingCatalog, 'military').map((building) => building.key), ['hangar', 'defence_center']);
    assert.deepEqual(buildingsInCategory(buildingCatalog, 'storage').map((building) => building.key), ['metal_storage', 'crystal_storage', 'deuterium_storage']);
    assert.deepEqual(buildingsInCategory(buildingCatalog, 'scientific').map((building) => building.key), ['laboratory']);
    assert.deepEqual(buildingsInCategory(buildingCatalog, 'special').map((building) => building.key), ['terraformer', 'alliance_depot']);
    assert.deepEqual(buildingsInCategory(buildingCatalog, 'unknown'), []);
});

// Categories form a complete, non-overlapping partition of the catalog and every filter has content.
test('every facility belongs to one available nonempty category', () => {
    const categories = buildingCategories.filter((category) => category.key !== 'all');
    assert.equal(new Set(buildingCatalog.map((building) => building.key)).size, buildingCatalog.length);
    assert.equal(categories.reduce((count, category) => count + buildingsInCategory(buildingCatalog, category.key).length, 0), buildingCatalog.length);
    assert.ok(categories.every((category) => buildingsInCategory(buildingCatalog, category.key).length > 0));
});

test('every planetary building has an image named after its English key', () => {
    for (const building of buildingCatalog) {
        assert.match(building.key, /^[a-z][a-z_]*$/);
        assert.ok(existsSync(new URL(`../../public/images/buildings/${building.key}.webp`, import.meta.url)), `Missing image for ${building.key}`);
    }
});

test('the installations page does not display secret artifact references', () => {
    const source = readFileSync(new URL('./Pages/Buildings/Index.vue', import.meta.url), 'utf8');
    const { descriptor } = parse(source);

    assert.doesNotMatch(descriptor.scriptSetup.content, /artifactExtensionItems|artifactExtensionFilters/);
    assert.doesNotMatch(descriptor.template.content, /artifactExtensionItems|artifactsHeading/);
    assert.match(descriptor.scriptSetup.content, /buildingExtensionItems/);
    assert.match(descriptor.template.content, /ExtensionBuildingCard/);
});

test('catalog images stay inside their image frame', () => {
    const css = readFileSync(new URL('../css/app.css', import.meta.url), 'utf8');
    const imageRule = css.match(/\.building-pos-image img\s*\{([^}]*)\}/)?.[1];

    assert.match(imageRule, /width:\s*100%/);
    assert.match(imageRule, /height:\s*100%/);
    assert.match(imageRule, /object-fit:\s*cover/);
});
