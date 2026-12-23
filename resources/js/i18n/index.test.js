/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Provides application localization support for index.test.
 */

import assert from 'node:assert/strict';
import test from 'node:test';
import 'vue';

function mockBrowser(t, savedLocale, browserLanguage) {
    globalThis.window = {
        localStorage: { getItem: () => savedLocale, setItem: () => {} },
        navigator: { language: browserLanguage },
    };
    globalThis.document = { documentElement: {} };
    t.after(() => {
        delete globalThis.window;
        delete globalThis.document;
    });
}

test('English is the default even when the browser language is French', async (t) => {
    mockBrowser(t, null, 'fr-FR');
    const { i18n, initializeLocale } = await import('./index.js?default');

    await initializeLocale();

    assert.equal(i18n.global.locale.value, 'en');
    assert.equal(i18n.global.fallbackLocale.value, 'en');
});

test('a saved language remains selected', async (t) => {
    mockBrowser(t, 'fr', 'en-US');
    const { i18n, initializeLocale } = await import('./index.js?saved');

    await initializeLocale('en');

    assert.equal(i18n.global.locale.value, 'fr');
    assert.equal(i18n.global.t('changelog.title'), 'Journal des changements');
});

test('an unsupported saved language falls back to English', async (t) => {
    mockBrowser(t, 'invalid');
    const { i18n, initializeLocale } = await import('./index.js?invalid');

    await initializeLocale();

    assert.equal(i18n.global.locale.value, 'en');
});
