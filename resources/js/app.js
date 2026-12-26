/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Provides application functionality for app.
 */

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { ZiggyVue } from 'ziggy-js';
import { i18n, initializeLocale, setFaction } from './i18n';

const hudStylesheets = [...document.querySelectorAll('[data-hud-stylesheet]')];
let hudStylesReady;

function loadHudStylesheets() {
    hudStylesReady ??= Promise.all(hudStylesheets.map((link) => {
        if (link.hasAttribute('href')) return;

        return new Promise((resolve) => {
            link.addEventListener('load', resolve, { once: true });
            link.addEventListener('error', resolve, { once: true });
            link.media = 'not all';
            link.rel = 'stylesheet';
            link.href = link.dataset.hudStylesheet;
        });
    }));

    return hudStylesReady;
}

let factionCatalogs;
const pages = import.meta.glob('./Pages/**/*.vue');

createInertiaApp({
    title: (title, page) => {
        const siteTitle = page.props.siteTitle || 'XNOVA';

        return ! title || title.startsWith(siteTitle) ? title || siteTitle : `${title} · ${siteTitle}`;
    },
    async resolve(name, page) {
        const faction = page.props.auth?.user?.faction?.key;
        const [component] = await Promise.all([
            pages[`./Pages/${name}.vue`](),
            page.props.usesHud !== false && loadHudStylesheets(),
            faction != null && String(faction) !== '0' && import('./i18n/factionCatalogs').then(({ default: catalogs }) => {
                factionCatalogs = catalogs;
            }),
        ]);

        return component;
    },
    async setup({ el, App, props, plugin }) {
        setFaction(props.initialPage.props.auth?.user?.faction?.key, factionCatalogs);
        router.on('navigate', (event) => {
            const page = event.detail.page;
            const usesHud = page.props.usesHud !== false;
            document.body.classList.toggle('public-shell', ! usesHud);
            for (const link of hudStylesheets) {
                link.media = usesHud ? 'all' : 'not all';
            }
            setFaction(page.props.auth?.user?.faction?.key, factionCatalogs);
        });
        await initializeLocale(props.initialPage.props.locale);

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(i18n)
            .use(ZiggyVue, props.initialPage.props.ziggy)
            .mount(el);
    },
    progress: {
        color: '#56d6c2',
    },
});
