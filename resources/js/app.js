/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.5.0-alpha
 * Revision : 34ddc84
 * Description : Provides application functionality for app.
 */

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { ZiggyVue } from 'ziggy-js';
import { i18n, setFaction, setLocale, supportedLocales } from './i18n';

const factionCatalogs = import.meta.glob('./i18n/locales/*/factions/*/*.js', { eager: true, import: 'default' });

createInertiaApp({
    title: (title) => title ? `${title} · XNova` : 'XNova',
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        return pages[`./Pages/${name}.vue`]();
    },
    setup({ el, App, props, plugin }) {
        setFaction(props.initialPage.props.auth?.user?.faction?.key, factionCatalogs);
        router.on('navigate', (event) => setFaction(event.detail.page.props.auth?.user?.faction?.key, factionCatalogs));
        const savedLocale = window.localStorage.getItem('xnova.locale');
        const initialLocale = supportedLocales.includes(savedLocale)
            ? savedLocale
            : props.initialPage.props.locale;

        if (supportedLocales.includes(initialLocale)) {
            setLocale(initialLocale);
        }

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
