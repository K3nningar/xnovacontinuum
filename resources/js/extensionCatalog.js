/*
 * Author / Contributor : K3nningar
 * Code Version : 0.2.0-alpha
 * Revision : 34ddc84
 * Description : Stores spreadsheet-backed extension catalog references.
 */

export const extensionPacks = ['vanilla', 'ground_command', 'world_of_wonders', 'trading_aces', 'imperial_fleet'];

export const buildingExtensionItems = [
    { key: 'recruitment_center', code: 'building:recruitment_center', category: 'military', extension: 'ground_command', rarity: 'remarkable' },
    { key: 'excavator', code: 'building:excavator', category: 'scientific', extension: 'world_of_wonders', rarity: 'exceptional', effectKey: 'excavator' },
    { key: 'particle_accelerator', code: 'building:particle_accelerator', category: 'scientific', extension: 'world_of_wonders', rarity: 'epic', effectKey: 'particle_accelerator' },
];

export const buildingExtensionFilters = [
    { key: 'military', icon: 'bi-shield', codes: ['building:recruitment_center'] },
    { key: 'scientific', icon: 'bi-lightbulb', codes: ['building:excavator', 'building:particle_accelerator'] },
];

export const moonExtensionItems = [
    { key: 'spatial_dock', code: 'moon:spatial_dock', category: 'special', extension: 'vanilla', rarity: 'exceptional', effectKey: 'spatial_dock' },
];

export const moonExtensionFilters = [
    { key: 'special', icon: 'bi-stars', codes: ['moon:spatial_dock'] },
];

export const shipExtensionItems = [
    { key: 'super_cargo', code: 'ship:super_cargo', category: 'cargo_ships', extension: 'trading_aces', rarity: 'exceptional' },
    { key: 'colossal_cargo', code: 'ship:colossal_cargo', category: 'cargo_ships', extension: 'trading_aces', rarity: 'epic' },
    { key: 'drill', code: 'ship:drill', category: 'civilian_ships', extension: 'vanilla', rarity: 'remarkable' },
    { key: 'scout', code: 'ship:scout', category: 'civilian_ships', extension: 'vanilla', rarity: 'remarkable' },
    { key: 'reaper', code: 'ship:reaper', category: 'siege_ships', extension: 'vanilla', rarity: 'legendary' },
];

export const officerExtensionItems = [
    { key: 'collector', code: 'officer:collector', category: 'commerce_specialists', extension: 'trading_aces', rarity: 'exceptional', effectKey: 'collector' },
    { key: 'pioneer', code: 'officer:pioneer', category: 'scientific_specialists', extension: 'vanilla', rarity: 'legendary', effectKey: 'pioneer' },
    { key: 'prospector', code: 'officer:prospector', category: 'production_specialists', extension: 'vanilla', rarity: 'legendary', effectKey: 'prospector' },
];

export const artifactExtensionItems = [
    { key: 'synchronous_metaflux', code: 'artifact:synchronous_metaflux', category: 'artifacts', extension: 'world_of_wonders', rarity: 'signature', effectKey: 'synchronous_metaflux' },
    { key: 'crystallium_9', code: 'artifact:crystallium_9', category: 'artifacts', extension: 'world_of_wonders', rarity: 'signature', effectKey: 'crystallium_9' },
    { key: 'pyroplasma_nova', code: 'artifact:pyroplasma_nova', category: 'artifacts', extension: 'world_of_wonders', rarity: 'signature', effectKey: 'pyroplasma_nova' },
];

export const artifactExtensionFilters = [
    { key: 'artifacts', icon: 'bi-gem', codes: artifactExtensionItems.map((item) => item.code) },
];

const existingItemExtensions = {
    ships: { 216: 'imperial_fleet', 217: 'imperial_fleet' },
    defences: { 409: 'imperial_fleet' },
    officers: { 609: 'imperial_fleet', 614: 'imperial_fleet', 615: 'imperial_fleet' },
};

/** Return the declared extension for an already active catalog item, if one is listed. */
export function extensionForItem(type, code) {
    return existingItemExtensions[type]?.[code] ?? null;
}
