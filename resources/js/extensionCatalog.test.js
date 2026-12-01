/*
 * Author / Contributor : K3nningar
 * Code Version : 0.2.0-alpha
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
    moonExtensionFilters,
    moonExtensionItems,
    officerExtensionItems,
    shipExtensionItems,
} from './extensionCatalog.js';

test('extension references preserve the spreadsheet metadata and omit unique ships and infantry', () => {
    assert.deepEqual(buildingExtensionItems.map(({ key, category, extension, rarity }) => [key, category, extension, rarity]), [
        ['recruitment_center', 'military', 'ground_command', 'remarkable'],
        ['excavator', 'scientific', 'world_of_wonders', 'exceptional'],
        ['particle_accelerator', 'scientific', 'world_of_wonders', 'epic'],
    ]);
    assert.deepEqual(shipExtensionItems.map(({ key, category, extension, rarity }) => [key, category, extension, rarity]), [
        ['super_cargo', 'cargo_ships', 'trading_aces', 'exceptional'],
        ['colossal_cargo', 'cargo_ships', 'trading_aces', 'epic'],
        ['drill', 'civilian_ships', 'vanilla', 'remarkable'],
        ['scout', 'civilian_ships', 'vanilla', 'remarkable'],
        ['reaper', 'siege_ships', 'vanilla', 'legendary'],
    ]);
    assert.deepEqual(officerExtensionItems.map(({ key, category, extension, rarity }) => [key, category, extension, rarity]), [
        ['collector', 'commerce_specialists', 'trading_aces', 'exceptional'],
        ['pioneer', 'scientific_specialists', 'vanilla', 'legendary'],
        ['prospector', 'production_specialists', 'vanilla', 'legendary'],
    ]);
    assert.deepEqual(artifactExtensionItems.map((item) => item.rarity), ['signature', 'signature', 'signature']);
    assert.deepEqual(moonExtensionItems.map(({ key, extension, rarity }) => [key, extension, rarity]), [
        ['spatial_dock', 'vanilla', 'exceptional'],
    ]);
    assert.equal(extensionForItem('ships', 216), 'imperial_fleet');
    assert.equal(extensionForItem('ships', 217), 'imperial_fleet');
    assert.equal(extensionForItem('defences', 409), 'imperial_fleet');
    assert.equal(extensionForItem('officers', 609), 'imperial_fleet');
    assert.equal(extensionForItem('ships', 202), null);

    const listedKeys = [
        ...buildingExtensionItems,
        ...moonExtensionItems,
        ...shipExtensionItems,
        ...officerExtensionItems,
        ...artifactExtensionItems,
    ].map((item) => item.key);
    assert.equal(listedKeys.some((key) => ['black_spectre', 'world_hunter', 'damnation_sentinel', 'soldier', 'noncommissioned_officer'].includes(key)), false);
});

test('every extension reference is assigned to its spreadsheet category filter', () => {
    for (const [items, groups] of [
        [buildingExtensionItems, buildingExtensionFilters],
        [moonExtensionItems, moonExtensionFilters],
        [shipExtensionItems, shipFilters],
        [officerExtensionItems, officerFilters],
        [artifactExtensionItems, artifactExtensionFilters],
    ]) {
        const categories = catalogCategories(items, groups);

        assert.equal(categories.some((category) => category.key === 'other'), false);
        assert.equal(categories.slice(1).reduce((count, category) => count + category.count, 0), items.length);
        assert.ok(items.every((item) => categories.slice(1).filter((category) => matchesCatalogCategory(item, category.key, categories)).length === 1));
    }
});
