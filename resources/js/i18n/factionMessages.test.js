/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.5.0-alpha
 * Revision : ca395f1
 * Description : Tests localized faction catalogs.
 */

import assert from 'node:assert/strict';
import { readdirSync } from 'node:fs';
import test from 'node:test';
import { createI18n } from 'vue-i18n';
import fr from './locales/fr.js';
import en from './locales/en.js';
import { factionMessages, setFactionMessages } from './factionMessages.js';

const modules = {
    './i18n/locales/fr/factions/red/officers.js': { officerNames: { geologist: 'Géologue rouge' }, elementDescriptions: { officer_geologist: 'Description rouge' } },
    './i18n/locales/en/factions/red/officers.js': { officerNames: { geologist: 'Red geologist' } },
    './i18n/locales/fr/factions/red/buildings.js': { buildingCatalog: { metal: { name: 'Mine rouge' } } },
    './i18n/locales/fr/factions/blue/officers.js': { officerNames: { geologist: 'Géologue bleue' } },
    './i18n/locales/fr/factions/red/admin.js': { adminModules: { title: 'Faction admin' } },
};

test('faction catalogs override all domains and fall back to the base locale', () => {
    const messages = factionMessages(fr, modules, 'fr', 'red');

    assert.equal(messages.officerNames.geologist, 'Géologue rouge');
    assert.equal(messages.elementDescriptions.officer_geologist, 'Description rouge');
    assert.equal(messages.buildingCatalog.metal.name, 'Mine rouge');
    assert.equal(messages.officerNames.admiral, fr.officerNames.admiral);
    assert.equal(messages.adminModules.title, fr.adminModules.title);
    assert.equal(factionMessages(fr, modules, 'fr', 'missing').officerNames.geologist, fr.officerNames.geologist);
    assert.equal(factionMessages(fr, modules, 'fr', null).officerNames.geologist, fr.officerNames.geologist);
});

test('switching faction and language replaces previous overrides without leaking them', () => {
    const base = { fr, en };
    const { global } = createI18n({ legacy: false, locale: 'fr', messages: { ...base } });

    setFactionMessages(global, base, modules, 'red');
    assert.equal(global.t('officerNames.geologist'), 'Géologue rouge');
    global.locale.value = 'en';
    assert.equal(global.t('officerNames.geologist'), 'Red geologist');
    setFactionMessages(global, base, modules, 'blue');
    assert.equal(global.t('officerNames.geologist'), en.officerNames.geologist);
    global.locale.value = 'fr';
    assert.equal(global.t('officerNames.geologist'), 'Géologue bleue');
    assert.equal(global.t('buildingCatalog.metal.name'), fr.buildingCatalog.metal.name);
    setFactionMessages(global, base, modules, null);
    assert.equal(global.t('officerNames.geologist'), fr.officerNames.geologist);
});

test('administration is shared while each reference faction contains the other translation domains', () => {
    for (const locale of ['fr', 'en', 'de', 'es', 'it']) {
        const localePath = new URL(`./locales/${locale}/`, import.meta.url);
        const domains = readdirSync(localePath).filter((name) => name.endsWith('.js') && name !== 'admin.js').sort();
        const factionDomains = readdirSync(new URL(`./locales/${locale}/factions/0/`, import.meta.url)).filter((name) => name.endsWith('.js')).sort();
        assert.deepEqual(factionDomains, domains);
    }
});
