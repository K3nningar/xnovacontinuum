/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.0-alpha
 * Revision : 34ddc84
 * Description : Tests the spreadsheet-backed extension catalog references.
 */

import assert from 'node:assert/strict';
import test from 'node:test';
import { catalogCategories, matchesCatalogCategory, officerFilters, shipFilters } from './catalogFilters.js';
import {
    artifactExtensionFilters,
    artifactExtensionItems,
    buildingExtensionFilters,
    buildingExtensionItems,
    extensionForItem,
    extensionPacks,
    enabledExtensionItems,
    moonNativeItems,
    officerExtensionItems,
    officerNativeItems,
    shipExtensionItems,
    shipNativeItems,
} from './expansionCatalog.js';

test('extension references preserve the spreadsheet metadata and omit unique ships and infantry', () => {
    assert.deepEqual(buildingExtensionItems.map(({ key, category, extension, rarity }) => [key, category, extension, rarity]), [
        ['excavator', 'scientific', 'world_of_wonders', 'exceptional'],
        ['particle_accelerator', 'scientific', 'world_of_wonders', 'epic'],
    ]);
    assert.deepEqual(shipExtensionItems.map(({ key, category, extension, rarity }) => [key, category, extension, rarity]), [
        ['super_cargo', 'cargo_ships', 'trading_aces', 'exceptional'],
        ['colossal_cargo', 'cargo_ships', 'trading_aces', 'epic'],
    ]);
    assert.deepEqual(officerExtensionItems, []);
    assert.equal(extensionForItem('officers', 616), 'trading_aces');
    assert.deepEqual(artifactExtensionItems.map((item) => item.rarity), ['signature', 'signature', 'signature']);
    assert.equal(extensionForItem('ships', 216), 'imperial_fleet');
    assert.equal(extensionForItem('ships', 217), 'imperial_fleet');
    assert.equal(extensionForItem('defences', 409), 'imperial_fleet');
    assert.equal(extensionForItem('officers', 609), 'imperial_fleet');
    assert.equal(extensionForItem('ships', 202), null);

    const listedKeys = [
        ...buildingExtensionItems,
        ...moonNativeItems,
        ...shipExtensionItems,
        ...shipNativeItems,
        ...officerExtensionItems,
        ...officerNativeItems,
        ...artifactExtensionItems,
    ].map((item) => item.key);
    assert.equal(listedKeys.some((key) => ['black_spectre', 'world_hunter', 'damnation_sentinel', 'soldier', 'noncommissioned_officer'].includes(key)), false);
});

test('extension references only include enabled packs', () => {
    const items = [...buildingExtensionItems, ...shipExtensionItems];
    assert.deepEqual(enabledExtensionItems(items, []), []);
    assert.deepEqual(enabledExtensionItems(items, ['trading_aces']), shipExtensionItems);
    assert.deepEqual(enabledExtensionItems(items, ['world_of_wonders', 'trading_aces']), items);
});

test('the recruitment center is not listed among building references', () => {
    assert.ok(buildingExtensionItems.every((item) => item.key !== 'recruitment_center'));
    assert.ok(buildingExtensionFilters.every((filter) => !filter.codes.includes('building:recruitment_center')));
});

test('every extension reference is assigned to its spreadsheet category filter', () => {
    for (const [items, groups] of [
        [buildingExtensionItems, buildingExtensionFilters],
        [shipExtensionItems, shipFilters],
        [shipNativeItems, shipFilters],
        [officerExtensionItems, officerFilters],
        [officerNativeItems, officerFilters],
        [artifactExtensionItems, artifactExtensionFilters],
    ]) {
        const categories = catalogCategories(items, groups);

        assert.equal(categories.some((category) => category.key === 'other'), false);
        assert.equal(categories.slice(1).reduce((count, category) => count + category.count, 0), items.length);
        assert.ok(items.every((item) => categories.slice(1).filter((category) => matchesCatalogCategory(item, category.key, categories)).length === 1));
    }
});

test('native references are not extensions and appear in the main catalog categories', () => {
    assert.equal(extensionPacks.includes('vanilla'), false);
    assert.deepEqual(moonNativeItems.map(({ key, category, rarity }) => [key, category, rarity]), [
        ['spatial_dock', 'special', 'exceptional'],
    ]);
    assert.deepEqual(shipNativeItems.map(({ key, category, rarity }) => [key, category, rarity]), [
        ['drill', 'civilian_ships', 'remarkable'],
        ['scout', 'civilian_ships', 'remarkable'],
        ['reaper', 'siege_ships', 'legendary'],
    ]);
    assert.deepEqual(officerNativeItems.map(({ key, category, rarity }) => [key, category, rarity]), [
        ['pioneer', 'scientific_specialists', 'legendary'],
        ['prospector', 'production_specialists', 'legendary'],
    ]);
    assert.ok([...moonNativeItems, ...shipNativeItems, ...officerNativeItems].every((item) => !item.extension));

    for (const [nativeItems, groups, activeCode] of [
        [shipNativeItems, shipFilters, 208],
        [officerNativeItems, officerFilters, 606],
    ]) {
        const items = [{ code: activeCode }, ...nativeItems];
        const categories = catalogCategories(items, groups);
        assert.equal(categories[0].count, items.length);
        assert.ok(nativeItems.every((item) => matchesCatalogCategory(item, item.category, categories)));
        assert.equal(categories.find((category) => category.codes?.includes(activeCode)).count, 1 + nativeItems.filter((item) => item.category === categories.find((category) => category.codes?.includes(activeCode)).key).length);
    }
});
