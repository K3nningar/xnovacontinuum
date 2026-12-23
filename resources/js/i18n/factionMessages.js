/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : ca395f1
 * Description : Resolves localized faction catalogs.
 */

import mergeMessages from './locales/mergeMessages.js';

const domainOrder = ['shared', 'messages', 'artifacts', 'factions', 'merchant', 'extensions', 'welcome', 'auth', 'changelog', 'overview', 'announcements', 'declarations', 'galaxy', 'moon', 'buildings', 'research', 'combat', 'fleet', 'officers', 'unit-catalog', 'shipyard', 'defences'];

export function factionMessages(baseMessages, modules, locale, factionKey) {
    if (factionKey == null || String(factionKey) === '0') return mergeMessages(baseMessages);

    const sources = Object.entries(modules)
        .map(([path, messages]) => ({ match: path.match(/^\.\/(?:i18n\/)?locales\/([^/]+)\/factions\/([^/]+)\/([^/]+)\.js$/), messages }))
        .filter(({ match }) => match && match[1] === locale && match[2] === String(factionKey) && match[3] !== 'admin')
        .sort((a, b) => {
            const first = domainOrder.indexOf(a.match[3]);
            const second = domainOrder.indexOf(b.match[3]);
            return (first < 0 ? domainOrder.length : first) - (second < 0 ? domainOrder.length : second) || a.match[3].localeCompare(b.match[3]);
        });

    return mergeMessages(baseMessages, ...sources.map(({ messages }) => messages));
}

export function setFactionMessages(composer, baseMessagesByLocale, modules, factionKey) {
    for (const [locale, messages] of Object.entries(baseMessagesByLocale)) {
        composer.setLocaleMessage(locale, factionMessages(messages, modules, locale, factionKey));
    }
}
