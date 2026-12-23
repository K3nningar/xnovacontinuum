/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Stores spreadsheet-backed expansion catalog references.
 */

export const extensionPacks = ['ground_command', 'world_of_wonders', 'trading_aces', 'imperial_fleet'];

export function enabledExtensionItems(items, enabledExtensions) {
    return items.filter((item) => enabledExtensions.includes(item.extension));
}

export const buildingExtensionItems = [
    { key: 'excavator', code: 'building:excavator', category: 'scientific', extension: 'world_of_wonders', rarity: 'exceptional', effectKey: 'excavator' },
    { key: 'particle_accelerator', code: 'building:particle_accelerator', category: 'scientific', extension: 'world_of_wonders', rarity: 'epic', effectKey: 'particle_accelerator' },
];

export const buildingExtensionFilters = [
    { key: 'scientific', icon: 'bi:lightbulb', codes: ['building:excavator', 'building:particle_accelerator'] },
];

export const moonNativeItems = [
    { key: 'spatial_dock', code: 'moon:spatial_dock', category: 'special', rarity: 'exceptional', effectKey: 'spatial_dock', unavailable: true },
];

export const shipExtensionItems = [
    { key: 'super_cargo', code: 'ship:super_cargo', category: 'cargo_ships', extension: 'trading_aces', rarity: 'exceptional', unavailable: true },
    { key: 'colossal_cargo', code: 'ship:colossal_cargo', category: 'cargo_ships', extension: 'trading_aces', rarity: 'epic', unavailable: true },
];

export const shipNativeItems = [
    { key: 'drill', code: 'ship:drill', category: 'civilian_ships', rarity: 'remarkable', unavailable: true },
    { key: 'scout', code: 'ship:scout', category: 'civilian_ships', rarity: 'remarkable', unavailable: true },
    { key: 'reaper', code: 'ship:reaper', category: 'siege_ships', rarity: 'legendary', unavailable: true },
];

export const officerExtensionItems = [];

export const officerNativeItems = [
    { key: 'pioneer', code: 'officer:pioneer', category: 'scientific_specialists', rarity: 'legendary', effectKey: 'pioneer' },
    { key: 'collector', code: 'officer:collector', category: 'production_specialists', rarity: 'legendary', effectKey: 'collector' },
];

export const artifactExtensionItems = [
    { key: 'synchronous_metaflux', code: 'artifact:synchronous_metaflux', category: 'artifacts', extension: 'world_of_wonders', rarity: 'signature', effectKey: 'synchronous_metaflux' },
    { key: 'crystallium_9', code: 'artifact:crystallium_9', category: 'artifacts', extension: 'world_of_wonders', rarity: 'signature', effectKey: 'crystallium_9' },
    { key: 'pyroplasma_nova', code: 'artifact:pyroplasma_nova', category: 'artifacts', extension: 'world_of_wonders', rarity: 'signature', effectKey: 'pyroplasma_nova' },
];

export const artifactExtensionFilters = [
    { key: 'artifacts', icon: 'bi:gem', codes: artifactExtensionItems.map((item) => item.code) },
];

const existingItemExtensions = {
    ships: { 216: 'imperial_fleet', 217: 'imperial_fleet' },
    defences: { 409: 'imperial_fleet' },
    officers: { 609: 'imperial_fleet', 614: 'imperial_fleet', 615: 'imperial_fleet', 616: 'trading_aces' },
};

/** Return the declared extension for an already active catalog item, if one is listed. */
export function extensionForItem(type, code) {
    return existingItemExtensions[type]?.[code] ?? null;
}

/** Group playable ships and reference-only ships without duplicating extension units. */
export function unitCatalogSections(type, units, enabledExtensions) {
    if (type !== 'ships') {
        return [{ key: 'base', items: units }];
    }

    const baseUnits = units.filter((unit) => !extensionForItem('ships', unit.code));
    const extensionUnits = units.filter((unit) => {
        const extension = extensionForItem('ships', unit.code);
        return extension && enabledExtensions.includes(extension);
    });
    const extensionItems = [...extensionUnits, ...enabledExtensionItems(shipExtensionItems, enabledExtensions)];

    return [
        { key: 'base', items: [...baseUnits, ...shipNativeItems] },
        { key: 'extension', items: extensionItems },
    ].filter((section) => section.key === 'base' || section.items.length > 0);
}

export function officerCatalogSections(officers, enabledExtensions) {
    const nativeOfficers = officers.filter((officer) => !extensionForItem('officers', officer.code));
    const extensionOfficers = officers
        .map((officer) => ({ ...officer, extension: extensionForItem('officers', officer.code) }))
        .filter((officer) => officer.extension && enabledExtensions.includes(officer.extension));

    return [
        { key: 'base', items: [...nativeOfficers, ...officerNativeItems] },
        { key: 'extension', items: [...extensionOfficers, ...enabledExtensionItems(officerExtensionItems, enabledExtensions)] },
    ].filter((section) => section.key === 'base' || section.items.length > 0);
}
