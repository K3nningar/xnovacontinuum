/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.1-alpha
 * Revision : 34ddc84
 * Description : Provides application functionality for catalogFilters.
 */

export const researchFilters = [
    { key: 'advanced', icon: 'bi-radar', codes: [106, 123, 124, 199] },
    { key: 'basic', icon: 'bi-cpu', codes: [108, 110, 111, 113] },
    { key: 'weapons', icon: 'bi-crosshair', codes: [109, 120, 121, 122] },
    { key: 'engines', icon: 'bi-rocket-takeoff', codes: [114, 115, 117, 118] },
];

export const shipFilters = [
    { key: 'cargo_ships', icon: 'bi-box-seam', codes: [202, 203, 'ship:super_cargo', 'ship:colossal_cargo'] },
    { key: 'civilian_ships', icon: 'bi-truck', codes: [208, 209, 212, 'ship:drill', 'ship:scout'] },
    { key: 'fighters', icon: 'bi-crosshair', codes: [204, 205, 211] },
    { key: 'line_ships', icon: 'bi-shield', codes: [206, 207] },
    { key: 'support', icon: 'bi-broadcast', codes: [210] },
    { key: 'siege_ships', icon: 'bi-rocket-takeoff', codes: [213, 214, 'ship:reaper'] },
    { key: 'interceptors', icon: 'bi-lightning-charge', codes: [215] },
    { key: 'flagships', icon: 'bi-stars', codes: [216, 217] },
];

export const defenceFilters = [
    { key: 'military_defence', icon: 'bi-crosshair', codes: [401, 402, 403, 404, 405, 406, 502, 503] },
    { key: 'civilian_defence', icon: 'bi-shield', codes: [407, 408, 409] },
];

export const officerFilters = [
    { key: 'production_specialists', icon: 'bi-bar-chart', codes: [601, 603, 605, 607, 'officer:prospector'] },
    { key: 'military_specialists', icon: 'bi-crosshair', codes: [602] },
    { key: 'fleet_specialists', icon: 'bi-rocket-takeoff', codes: [604, 610, 611, 612, 613] },
    { key: 'commerce_specialists', icon: 'bi-currency-exchange', codes: [616, 'officer:merchant'] },
    { key: 'scientific_specialists', icon: 'bi-cpu', codes: [606, 'officer:pioneer'] },
    { key: 'defence_specialists', icon: 'bi-shield', codes: [608] },
    { key: 'special_officers', icon: 'bi-stars', codes: [609, 614, 615] },
];

/** Count nonempty configured groups and expose unclassified items in an explicit fallback group. */
export function catalogCategories(items, groups) {
    const assignedCodes = new Set(groups.flatMap((group) => group.codes));
    const categories = groups.map((group) => ({
        ...group,
        count: items.filter((item) => group.codes.includes(item.code)).length,
    })).filter((group) => group.count > 0);
    const otherCodes = items.filter((item) => !assignedCodes.has(item.code)).map((item) => item.code);

    if (otherCodes.length) {
        categories.push({ key: 'other', icon: 'bi-grid', codes: otherCodes, count: otherCodes.length });
    }

    return [{ key: 'all', icon: 'bi-grid', count: items.length }, ...categories];
}

/** Match the inclusive all view or an item's code against a currently available category. */
export function matchesCatalogCategory(item, category, categories) {
    return category === 'all' || categories.find((group) => group.key === category)?.codes?.includes(item.code) === true;
}
