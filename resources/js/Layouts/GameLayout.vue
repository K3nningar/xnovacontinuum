<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.6.0-alpha
Revision : 34ddc84
Description : Defines the shared GameLayout Vue layout.
-->

<script setup>
import IconifyIcon from '../Components/IconifyIcon.vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Link, usePage } from '@inertiajs/vue3';
import { Icon } from '@iconify/vue';
import LocaleSwitcher from '../Components/LocaleSwitcher.vue';
import { route as ziggyRoute } from 'ziggy-js';

const page = usePage();
const props = defineProps({ livePlanets: { type: Array, default: null }, liveMoon: { type: Object, default: null } });
const { t, n } = useI18n();
const siteTitle = computed(() => page.props.siteTitle || 'XNOVA');
const brandInitial = computed(() => Array.from(siteTitle.value)[0]?.toLocaleUpperCase() ?? 'X');
const route = (name, params) => ziggyRoute(name, params, true, page.props.ziggy);
const menuOpen = ref(false);
const unreadMessages = ref(0);
let unreadTimer;

async function refreshUnreadMessages() {
    if (!page.props.auth?.user?.universe_id || document.hidden) return;
    try {
        const response = await fetch(route('messages.unread'), { headers: { Accept: 'application/json' } });
        if (response.ok) unreadMessages.value = (await response.json()).count;
    } catch {
        // The next refresh will retry after a transient connection failure.
    }
}

onMounted(() => {
    refreshUnreadMessages();
    unreadTimer = window.setInterval(refreshUnreadMessages, 10000);
    document.addEventListener('visibilitychange', refreshUnreadMessages);
});
onUnmounted(() => {
    window.clearInterval(unreadTimer);
    document.removeEventListener('visibilitychange', refreshUnreadMessages);
});
watch(() => page.url, refreshUnreadMessages);
// Admin navigation is exposed only when the shared Inertia user payload meets the minimum admin level.
const navigation = computed(() => [
    { route: 'dashboard', component: 'Dashboard', label: 'nav.command', icon: 'lucide:cpu' },
    { route: 'galaxy.index', component: 'Galaxy/Index', label: 'galaxy.title', icon: 'game-icons:galaxy' },
    ...(page.props.auth?.user?.universe_id ? [{ route: 'ranking.index', component: 'Ranking/Index', label: 'ranking.title', icon: 'lucide:trophy' }] : []),
    { route: 'buildings.index', component: 'Buildings/Index', label: 'nav.buildings', icon: 'bi:buildings' },
    { route: 'moon.buildings', component: 'Moon/Buildings', label: 'nav.moonBuildings', icon: 'hugeicons:moon-landing' },
    { route: 'research.index', component: 'Research/Index', label: 'nav.research', icon: 'basil:flask-solid' },
    { route: 'shipyard.index', component: 'Shipyard/Index', label: 'nav.shipyard', icon: 'simple-icons:starship' },
    { route: 'defences.index', component: 'Defences/Index', label: 'nav.defences', icon: 'ph:castle-turret-fill' },
    { route: 'officers.index', component: 'Officers/Index', label: 'nav.officers', icon: 'tabler:military-rank' },
    ...(page.props.merchantAvailable ? [{ route: 'merchant.index', component: 'Merchant/Index', label: 'nav.merchant', icon: 'lucide:store' }] : []),
    { route: 'research.tree', component: 'Research/TechnologyGraph', label: 'nav.technologyTree', icon: 'lucide:network' },
    ...(page.props.artifactMenuAvailable ? [{ route: 'artifacts.index', component: 'Artifacts/Index', label: 'artifacts.title', icon: 'bi:gem' }] : []),
    { route: 'fleet.index', component: 'Fleet/Index', label: 'nav.fleet', icon: 'lucide:send' },
    { route: 'combat-simulator.index', component: 'Combat/Index', label: 'nav.combatSimulator', icon: 'lucide:crosshair' },
    ...(page.props.auth?.user?.universe_id ? [{ route: 'messages.index', component: 'Messages/Index', label: 'messages.title', icon: 'lucide:mail' }] : []),
    { route: 'announcements.index', component: 'Announcements/Index', label: 'announcements.title', icon: 'lucide:megaphone' },
    { route: 'multi-accounts.index', component: 'MultiAccounts/Index', label: 'nav.multiAccounts', icon: 'mdi:badge-account-alert-outline' },
    ...(Number(page.props.auth?.user?.admin_level ?? 0) >= 1
        ? [{ route: 'admin.index', component: 'Admin/Index', label: 'admin.title', icon: 'material-symbols:crown' }]
        : []),
    ...(Number(page.props.auth?.user?.admin_level ?? 0) === 4
        ? [{ route: 'admin.license-keys', component: 'Admin/LicenseKeys', label: 'nav.licenseKeys', icon: 'lucide:key-round' }]
        : []),
]);
const navigationGroups = computed(() => [
    { label: 'hud.technologyGroup', routes: ['research.tree', 'artifacts.index'] },
    { label: 'hud.commandGroup', routes: ['dashboard', 'galaxy.index', 'ranking.index'] },
    { label: 'hud.empireGroup', routes: ['buildings.index', 'moon.buildings', 'research.index', 'shipyard.index', 'defences.index', 'officers.index', 'merchant.index'] },
    { label: 'hud.operationsGroup', routes: ['fleet.index', 'combat-simulator.index'] },
    { label: 'hud.communityGroup', routes: ['messages.index', 'announcements.index', 'multi-accounts.index'] },
    { label: 'admin.title', routes: ['admin.index', 'admin.license-keys'] },
].map((group) => ({ ...group, items: group.routes.map((name) => navigation.value.find((item) => item.route === name)).filter(Boolean) }))
    .filter((group) => group.items.length));
// Show the selected world's stock when scoped to a planet; admin and empire views aggregate all planets.
const resources = computed(() => {
    const planets = props.livePlanets ?? page.props.planets ?? [];
    const selectedPlanetId = page.component === 'Admin/Index' ? null : page.props.selectedPlanetId;
    const selectedPlanet = selectedPlanetId
        ? planets.find((planet) => Number(planet.id) === Number(selectedPlanetId))
        : null;
    const moon = props.liveMoon ?? (['Moon/Show', 'Moon/Buildings'].includes(page.component) ? page.props.moon : null);
    const energyByPlanet = page.props.energyByPlanet ?? {};
    const selectedEnergy = selectedPlanet
        ? Number(energyByPlanet[selectedPlanet.id] ?? selectedPlanet.energy?.balance ?? 0)
        : Object.values(energyByPlanet).reduce((sum, balance) => sum + Number(balance ?? 0), 0);
    const totals = moon ?? selectedPlanet ?? planets.reduce((sum, planet) => ({
        metal: sum.metal + Number(planet.metal ?? 0),
        crystal: sum.crystal + Number(planet.crystal ?? 0),
        deuterium: sum.deuterium + Number(planet.deuterium ?? 0),
    }), { metal: 0, crystal: 0, deuterium: 0, energy: 0 });

    return {
        ...totals,
        energy: Number(moon ? 0 : selectedEnergy),
        scope: moon ? (moon.name || moon.generatedName || t('galaxyMoon', { orbit: moon.orbit, diameter: n(Number(moon.diameter ?? 0), 'game') })) : (selectedPlanet ? selectedPlanet.name : (planets.length ? t('nav.empire') : null)),
    };
});

function formatResource(value) {
    return n(Number(value ?? 0), 'game');
}

</script>

<template>
    <div class="app hud-app" :class="{ 'app-sidebar-mobile-toggled': menuOpen }" @keydown.esc="menuOpen = false">
        <header class="app-header hud-header">
            <button class="hud-menu-toggle" type="button" aria-controls="game-navigation" :aria-expanded="menuOpen" :aria-label="t(menuOpen ? 'hud.closeMenu' : 'hud.openMenu')" @click="menuOpen = !menuOpen">
                <IconifyIcon :icon="menuOpen ? 'bi-x-lg' : 'bi-list'" aria-hidden="true" />
            </button>
            <Link class="hud-brand" :href="route('dashboard')">
                <span class="hud-brand-mark" aria-hidden="true">{{ brandInitial }}</span>
                <span class="hud-brand-copy"><span class="hud-brand-title">{{ siteTitle }}</span><small v-if="page.props.siteSubtitle" class="hud-brand-subtitle">{{ page.props.siteSubtitle }}</small></span>
            </Link>
            <div class="hud-header-center">
                <div v-if="page.props.currentUniverseName" class="server-status"><span class="status-dot"></span> {{ t('nav.universeLabel') }} {{ page.props.currentUniverseName }}</div>
            </div>
            <div class="user-menu">
                <a class="hud-header-action" href="https://discord.gg/TyKwCeu6R" target="_blank" rel="noopener noreferrer" aria-label="Discord" title="Discord">
                    <Icon icon="mdi:discord" aria-hidden="true" />
                </a>
                <Link v-if="page.props.auth.user.universe_id" class="hud-header-action" :href="route('messages.index')" :aria-label="unreadMessages ? t('messages.unread', { count: unreadMessages }) : t('messages.title')" :title="t('messages.title')">
                    <IconifyIcon :icon="'bi:envelope'" aria-hidden="true" /><span v-if="unreadMessages" class="hud-header-badge" aria-hidden="true">{{ unreadMessages }}</span>
                </Link>
                <LocaleSwitcher />
                <Link class="hud-profile-link" :href="route('profile.show')"><img v-if="page.props.auth.user.avatar_url" class="hud-profile-avatar" :src="page.props.auth.user.avatar_url" alt=""><span v-else class="hud-profile-avatar hud-profile-avatar-fallback" aria-hidden="true">{{ page.props.auth.user.name.slice(0, 1).toUpperCase() }}</span><span class="hud-profile-identity"><strong>{{ page.props.auth.user.name }}</strong><span class="hud-profile-faction" :title="page.props.auth.user.faction?.name">{{ page.props.auth.user.faction?.name ?? t('nav.commander') }}</span></span></Link>
                <Link class="text-link hud-logout" :href="route('logout')" method="post" as="button" :aria-label="t('nav.logout')" :title="t('nav.logout')"><IconifyIcon :icon="'bi:box-arrow-right'" aria-hidden="true" /><span>{{ t('nav.logout') }}</span></Link>
            </div>
        </header>
        <aside id="game-navigation" class="app-sidebar hud-sidebar">
            <div class="app-sidebar-content">
                <nav class="menu" :aria-label="t('hud.navigation')">
                    <template v-for="group in navigationGroups" :key="group.label">
                    <div class="menu-header">{{ t(group.label) }}</div>
                    <div v-for="item in group.items" :key="item.route" class="menu-item" :class="{ active: page.component === item.component }">
                        <Link class="menu-link" :href="route(item.route, item.route === 'moon.buildings' && page.props.planet && page.props.moon ? { planet: page.props.planet.id, orbit: page.props.moon.orbit } : item.route === 'research.tree' && page.props.selectedPlanetId ? { planet: page.props.selectedPlanetId } : undefined)" :aria-current="page.component === item.component ? 'page' : undefined" @click="menuOpen = false">
                            <span class="menu-icon"><Icon :icon="item.icon" aria-hidden="true" /></span>
                            <span class="menu-text">{{ t(item.label) }}</span>
                            <span v-if="item.route === 'messages.index' && unreadMessages" class="hud-menu-badge" role="status" :aria-label="t('messages.unread', { count: unreadMessages })">{{ unreadMessages }}</span>
                        </Link>
                    </div>
                    </template>
                </nav>
            </div>
        </aside>
        <button v-if="menuOpen" class="app-sidebar-mobile-backdrop" type="button" :aria-label="t('hud.closeMenu')" @click="menuOpen = false"></button>
        <div class="app-content hud-content">
            <div v-if="resources.scope" class="header-resources" :aria-label="t('nav.resourcesOf', { scope: resources.scope })">
                <span class="header-resource-scope">{{ resources.scope }}</span>
                <span class="header-resource metal-symbol"><i aria-hidden="true">▰</i><span><small>{{ t('common.metal') }}</small><strong>{{ formatResource(resources.metal) }}</strong></span></span>
                <span class="header-resource crystal-symbol"><i aria-hidden="true">◇</i><span><small>{{ t('common.crystal') }}</small><strong>{{ formatResource(resources.crystal) }}</strong></span></span>
                <span class="header-resource deut-symbol"><i aria-hidden="true">⬡</i><span><small>{{ t('common.deuterium') }}</small><strong>{{ formatResource(resources.deuterium) }}</strong></span></span>
                <span class="header-resource" :class="resources.energy >= 0 ? 'energy-positive' : 'energy-negative'"><i aria-hidden="true">ϟ</i><span><small>{{ t('common.energy') }}</small><strong>{{ formatResource(resources.energy) }}</strong></span></span>
            </div>
            <div v-if="page.props.flash?.success" class="flash-message" role="status">{{ page.props.flash.success }}</div>
            <div v-if="page.props.flash?.error" class="flash-message error" role="alert">{{ page.props.flash.error }}</div>
            <slot />
            <footer class="footer"><span>XNova Continuum · v{{ page.props.gameVersion }}</span><span>{{ t('nav.footer') }}</span><span>© {{ new Date().getFullYear() }} XNova</span></footer>
        </div>
    </div>


</template>

<style scoped>
.hud-header { display: flex; align-items: center; }
.hud-header .hud-brand { min-width: 0; max-width: min(38vw, 720px); flex: 0 1 auto; }
.hud-brand-mark { flex: 0 0 30px; }
.hud-brand-copy { min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.hud-brand-title, .hud-brand-subtitle { overflow-wrap: anywhere; line-height: 1.2; }
.hud-brand-subtitle { color: #a7bbb9; font-size: 12px; font-weight: 400; letter-spacing: normal; }
.hud-header-center { display: flex; flex: 1 1 0; min-width: 0; align-items: center; justify-content: center; gap: clamp(12px, 2vw, 32px); }
.hud-header-center .server-status { letter-spacing: normal; text-transform: none; }
.hud-header .user-menu { flex: 0 0 auto; }
@media (max-width: 767px) {
    .hud-header .hud-brand { max-width: none; flex: 1 1 0; }
    .hud-header-center { flex: 0 0 auto; }
    .hud-header-center .server-status { display: none; }
    .hud-brand-subtitle { font-size: 10px; }
}
</style>
