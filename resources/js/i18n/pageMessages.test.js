/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Provides application localization support for pageMessages.test.
 */

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import de from './locales/de.js';
import en from './locales/en.js';
import es from './locales/es.js';
import fr from './locales/fr.js';
import it from './locales/it.js';
import frBuildings from './locales/fr/buildings.js';
import frOverview from './locales/fr/overview.js';
import frResearch from './locales/fr/research.js';
import { getPageTranslations, pageTranslationPaths } from './pageMessages.js';

const locales = { en, fr, de, es, it };

test('locale dictionaries are physically split by page type', () => {
    assert.equal(frOverview.dashboard.title, fr.dashboard.title);
    assert.equal(Object.hasOwn(frOverview, 'buildings'), false);
    assert.equal(frBuildings.buildings.title, fr.buildings.title);
    assert.equal(Object.hasOwn(frBuildings, 'research'), false);
    assert.equal(frResearch.research.title, fr.research.title);
    assert.equal(Object.hasOwn(frResearch, 'dashboard'), false);
});

test('research names use the canonical weapons, shield, and defence keys in every locale', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        const research = getPageTranslations(translations, 'research').research;

        for (const key of ['weapons', 'shield', 'defence']) {
            assert.ok(research[key], `${locale} is missing research.${key}`);
            assert.ok(research[`${key}Desc`], `${locale} is missing research.${key}Desc`);
        }

        assert.equal(research.military, undefined, `${locale} still exposes research.military`);
    }
});

test('domain files own their translations without changing the assembled catalogs', async () => {
    const extensionItems = {
        buildings: ['recruitment_center', 'excavator', 'particle_accelerator'],
        moon: ['spatial_dock'],
        shipyard: ['super_cargo', 'colossal_cargo', 'drill', 'scout', 'reaper'],
        officers: ['merchant', 'pioneer', 'collector'],
        artifacts: ['synchronous_metaflux', 'crystallium_9', 'pyroplasma_nova'],
    };

    for (const [locale, translations] of Object.entries(locales)) {
        const shared = (await import(`./locales/${locale}/shared.js`)).default;
        for (const namespace of ['messages', 'artifacts', 'factions', 'factionEditor', 'merchant', 'extensionCatalog', 'officers', 'officerNames', 'elementDescriptions']) {
            assert.equal(Object.hasOwn(shared, namespace), false, `${locale} shared still contains ${namespace}`);
        }

        for (const [domain, keys] of Object.entries(extensionItems)) {
            const file = (await import(`./locales/${locale}/${domain}.js`)).default;
            for (const key of keys) {
                assert.ok(file.extensionCatalog.items[key], `${locale} ${domain} is missing ${key}`);
                assert.deepEqual(file.extensionCatalog.items[key], translations.extensionCatalog.items[key], `${locale} ${domain} is missing ${key}`);
            }
        }

        for (const [domain, namespaces] of Object.entries({ messages: ['messages'], artifacts: ['artifacts', 'artifactNeedsExcavator', 'artifactAccessHint'], factions: ['factions', 'factionEditor'], merchant: ['merchant'] })) {
            const file = (await import(`./locales/${locale}/${domain}.js`)).default;
            for (const namespace of namespaces) {
                assert.deepEqual(file[namespace], translations[namespace], `${locale} ${domain} is missing ${namespace}`);
            }
        }

        const extensions = (await import(`./locales/${locale}/extensions.js`)).default;
        const officers = (await import(`./locales/${locale}/officers.js`)).default;
        assert.deepEqual(extensions.extensionCatalog.packs, translations.extensionCatalog.packs);
        assert.equal(officers.officers.merchant, translations.officers.merchant);
        assert.equal(officers.officerNames.merchant, translations.officerNames.merchant);
        assert.equal(officers.elementDescriptions.officer_merchant, translations.elementDescriptions.officer_merchant);
    }
});

test('page translation output contains only the namespaces assigned to that page', () => {
    const messages = getPageTranslations(fr, 'galaxy');

    assert.deepEqual(Object.keys(messages), ['galaxyLegacySensors', 'galaxyMap', 'galaxyCombatLimit', 'galaxyEncounter', 'galaxyEarlyReturn', 'galaxyMoon', 'galaxyShipsFound', 'galaxyMissions', 'galaxyConcentrationNote', 'galaxy', 'unitNames', 'fleet', 'common', 'factions']);
    assert.equal(messages.galaxy.title, fr.galaxy.title);
    assert.equal(Object.hasOwn(messages, 'auth'), false);
});

test('every page scope is available in every supported locale', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        for (const page of Object.keys(pageTranslationPaths)) {
            assert.doesNotThrow(
                () => getPageTranslations(translations, page),
                `${locale} is missing translations for ${page}`,
            );
        }
    }
});

test('welcome and changelog scopes include current release translations in every locale', () => {
    const releases = JSON.parse(readFileSync(new URL('../changelog.json', import.meta.url), 'utf8'));

    for (const [locale, translations] of Object.entries(locales)) {
        for (const page of ['welcome', 'changelog']) {
            const messages = getPageTranslations(translations, page);

            for (const entry of releases[0].entries) {
                assert.ok(messages.changelog.entries[entry.key], `${locale} ${page} is missing ${entry.key}`);
                assert.equal(messages.changelog.entries[entry.key], translations.changelog.entries[entry.key]);
            }
            assert.equal(messages.changelogPublication.empty, translations.changelogPublication.empty);
        }
    }
});

test('extension legends, item effects, and category labels are localized for every catalog page', () => {
    const catalogPages = ['buildings', 'moonBuildings', 'research', 'shipyard', 'defences', 'officers'];
    const effectKeys = ['excavator', 'particle_accelerator', 'spatial_dock', 'merchant', 'pioneer', 'collector', 'synchronous_metaflux', 'crystallium_9', 'pyroplasma_nova'];
    const itemKeys = ['recruitment_center', 'excavator', 'particle_accelerator', 'spatial_dock', 'super_cargo', 'colossal_cargo', 'drill', 'scout', 'reaper', 'merchant', 'pioneer', 'collector', 'synchronous_metaflux', 'crystallium_9', 'pyroplasma_nova'];
    const catalogFilterKeys = ['advanced', 'basic', 'weapons', 'engines', 'cargo_ships', 'civilian_ships', 'fighters', 'line_ships', 'support', 'siege_ships', 'interceptors', 'flagships', 'military_defence', 'civilian_defence', 'production_specialists', 'military_specialists', 'fleet_specialists', 'commerce_specialists', 'scientific_specialists', 'defence_specialists', 'special_officers'];

    for (const [locale, translations] of Object.entries(locales)) {
        for (const page of catalogPages) {
            assert.ok(getPageTranslations(translations, page).extensionCatalog.legendTitle, `${locale} is missing the extension legend on ${page}`);
        }

        const catalog = getPageTranslations(translations, 'buildings').extensionCatalog;
        assert.ok(catalog.referenceOnly, `${locale} is missing the reference-only note`);
        assert.ok(catalog.categories.special, `${locale} is missing the special category label`);
        assert.ok(catalog.packs.world_of_wonders, `${locale} is missing the World of Wonders label`);
        for (const key of itemKeys) {
            assert.ok(catalog.items[key].name, `${locale} is missing the name for ${key}`);
        }
        for (const key of effectKeys) {
            assert.ok(catalog.items[key].effect, `${locale} is missing the effect for ${key}`);
        }

        const buildingMessages = getPageTranslations(translations, 'buildings');
        const buildingFilters = buildingMessages.buildingFilters;
        assert.ok(buildingMessages.buildingCatalog.alliance_depot.name, `${locale} is missing the alliance depot label`);
        for (const key of ['industry_production', 'production', 'military', 'storage', 'scientific', 'special']) {
            assert.ok(buildingFilters[key], `${locale} is missing building category ${key}`);
        }
        const catalogFilters = getPageTranslations(translations, 'shipyard').catalogFilters;
        for (const key of catalogFilterKeys) {
            assert.ok(catalogFilters[key], `${locale} is missing catalog category ${key}`);
        }
    }
});

test('the faction label is available in the shared game navigation in every locale', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        assert.ok(getPageTranslations(translations, 'shared').nav.faction, `${locale} is missing the faction label`);
    }
});

test('the license key navigation label is available in every locale', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        assert.ok(getPageTranslations(translations, 'shared').nav.licenseKeys, `${locale} is missing the license key navigation label`);
    }
});

test('the homepage event banner has localized title and alternative text', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        assert.ok(getPageTranslations(translations, 'welcome').welcome.events, `${locale} is missing the events title`);
        assert.ok(getPageTranslations(translations, 'welcome').welcome.eventsImageAlt, `${locale} is missing the events image description`);
    }
});

test('officer information descriptions are localized for every officer', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        assert.ok(getPageTranslations(translations, 'officers').officers.moduleDisabled, `${locale} is missing the disabled-module message`);
        assert.ok(getPageTranslations(translations, 'merchant').merchant.comingSoon);
        assert.ok(getPageTranslations(translations, 'shared').nav.merchant);
        assert.ok(translations.officerNames.merchant);
        assert.ok(translations.officers.merchant);
        for (const key of ['geologist', 'admiral', 'engineer', 'technocrat', 'constructor', 'scientist', 'stockman', 'defender', 'bunker', 'spy', 'commander', 'destroyer', 'general', 'raider', 'emperor', 'merchant']) {
            assert.ok(
                translations.elementDescriptions[`officer_${key}`],
                `${locale} is missing the information text for officer ${key}`,
            );
        }
    }

    assert.equal(getPageTranslations(fr, 'officers').elementDescriptions.officer_geologist, fr.elementDescriptions.officer_geologist);
});

test('merchant and collector extension labels refer to the correct officers', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        const items = translations.extensionCatalog.items;
        assert.equal(items.merchant.name, translations.officerNames.merchant, `${locale} merchant name differs`);
        assert.ok(items.collector.name, `${locale} collector name is missing`);
        assert.ok(items.collector.effect, `${locale} collector effect is missing`);
        assert.equal(Object.hasOwn(items, 'prospector'), false);
    }

    assert.equal(fr.extensionCatalog.items.merchant.name, 'Axiom Le Collectionneur');
    assert.equal(fr.extensionCatalog.items.collector.name, 'Prospectrice Juno Karst (Collecteur)');
});

test('the administration scope includes module settings and officer names', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        const messages = getPageTranslations(translations, 'admin');

        assert.ok(messages.adminModules.title, `${locale} is missing the module title`);
        assert.ok(messages.extensionSettings.help, `${locale} is missing extension settings help`);
        assert.ok(messages.extensionCatalog.packs.imperial_fleet, `${locale} is missing extension names`);
        assert.deepEqual(messages.officerNames, translations.officerNames);
    }
});

test('player details are translated in the administration scope for every locale', () => {
    const keys = Object.keys(en.adminPlayerDetails);
    for (const [locale, translations] of Object.entries(locales)) {
        const details = getPageTranslations(translations, 'admin').adminPlayerDetails;
        for (const key of keys) {
            assert.ok(details[key], `${locale} is missing adminPlayerDetails.${key}`);
        }
    }
});

test('faction image controls have translations in the administration scope for every locale', () => {
    for (const [locale, translations] of Object.entries(locales)) {
        const editor = getPageTranslations(translations, 'admin').factionEditor;

        for (const key of ['imageUpload', 'imageChoose', 'imageNone']) {
            assert.ok(editor[key], `${locale} is missing factionEditor.${key}`);
        }
    }
});

test('every locale namespace can be displayed through a page scope', () => {
    const assignedNamespaces = new Set(Object.values(pageTranslationPaths).flat().map((path) => path.split('.')[0]));

    for (const [locale, translations] of Object.entries(locales)) {
        for (const namespace of Object.keys(translations)) {
            assert.ok(assignedNamespaces.has(namespace), `${locale} namespace ${namespace} has no page scope`);
        }
    }
});

test('shared pagination text does not pull in unrelated administration strings', () => {
    const messages = getPageTranslations(fr, 'announcements');

    assert.deepEqual(messages.admin, {
        previous: fr.admin.previous,
        next: fr.admin.next,
    });
});

test('shared unit catalog text excludes labels exclusive to other page types', () => {
    const shipyardMessages = getPageTranslations(fr, 'shipyard');
    const officersMessages = getPageTranslations(fr, 'officers');

    assert.equal(Object.hasOwn(shipyardMessages.production, 'defenceTitle'), false);
    assert.equal(Object.hasOwn(shipyardMessages.production, 'officerTitle'), false);
    assert.equal(Object.hasOwn(officersMessages.production, 'shipyardTitle'), false);
    assert.equal(Object.hasOwn(officersMessages.production, 'defenceTitle'), false);
});

test('unknown page scopes fail with an actionable error', () => {
    assert.throws(
        () => getPageTranslations(fr, 'unknown'),
        /Unknown translation page "unknown"/,
    );
    assert.throws(
        () => getPageTranslations(fr, 'constructor'),
        /Unknown translation page "constructor"/,
    );
});
