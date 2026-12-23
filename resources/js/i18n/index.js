/**
 * Application-wide Vue I18n setup and locale selection helpers.
 *
 * @author Nicolas BOUTINAUD (Kenningar)
 * @license MIT (declared in composer.json)
 * @version 0.5.0-alpha
 * @revision 1 (first documented revision)
 */
import { createI18n } from 'vue-i18n';
import en from './locales/en.js';
import { factionMessages, setFactionMessages } from './factionMessages.js';

const baseMessagesByLocale = { en };
const localeCatalogs = {
    fr: () => import('./locales/fr.js'),
    de: () => import('./locales/de.js'),
    es: () => import('./locales/es.js'),
    it: () => import('./locales/it.js'),
};
let activeFaction;
let activeFactionCatalogs = {};
let requestedLocale;

// Keep the supported-locale allowlist in one place for the picker and saved-value validation.
export const supportedLocales = ['en', 'fr', 'de', 'es', 'it'];

// Resolve display names from the English catalog so they stay independent of the active locale.
export const localeOptions = supportedLocales.map((code) => ({ code, name: en.common.languageNames[code] }));

export const i18n = createI18n({
    // Use Vue I18n's Composition API, and expose its helpers to templates that rely on global injection.
    legacy: false,
    globalInjection: true,
    locale: 'en',
    // English is the fallback for any translation key missing from the selected locale.
    fallbackLocale: 'en',
    messages: { ...baseMessagesByLocale },
    // The "game" format keeps displayed resource and counter values grouped and integer-only.
    numberFormats: {
        fr: { game: { style: 'decimal', useGrouping: true, maximumFractionDigits: 0 } },
        en: { game: { style: 'decimal', useGrouping: true, maximumFractionDigits: 0 } },
        de: { game: { style: 'decimal', useGrouping: true, maximumFractionDigits: 0 } },
        es: { game: { style: 'decimal', useGrouping: true, maximumFractionDigits: 0 } },
        it: { game: { style: 'decimal', useGrouping: true, maximumFractionDigits: 0 } },
    },
});

export function setFaction(factionKey, modules = {}) {
    const nextFaction = factionKey == null ? null : String(factionKey);
    if (activeFaction === nextFaction) return;

    activeFaction = nextFaction;
    activeFactionCatalogs = modules;
    setFactionMessages(i18n.global, baseMessagesByLocale, activeFactionCatalogs, activeFaction);
}

export function initializeLocale(serverLocale = 'en') {
    const savedLocale = window.localStorage.getItem('xnova.locale');

    return setLocale(supportedLocales.includes(savedLocale) ? savedLocale : serverLocale);
}

export async function setLocale(locale) {
    // Do not update the UI or persistence layers for a locale outside the application allowlist.
    if (! supportedLocales.includes(locale)) return;

    requestedLocale = locale;
    if (! baseMessagesByLocale[locale]) {
        const { default: messages } = await localeCatalogs[locale]();
        baseMessagesByLocale[locale] = messages;
        i18n.global.setLocaleMessage(locale, factionMessages(messages, activeFactionCatalogs, locale, activeFaction));
    }

    if (locale !== requestedLocale) return;

    i18n.global.locale.value = locale;

    if (typeof window !== 'undefined') {
        // Local storage restores the choice on the next client load.
        window.localStorage.setItem('xnova.locale', locale);

        // The server reads this cookie to render localized content before the client starts.
        document.cookie = `xnova_locale=${locale}; path=/; max-age=31536000; samesite=lax`;

        // Keep assistive technology and browser language tools in sync with the visible locale.
        document.documentElement.lang = locale;
    }
}
