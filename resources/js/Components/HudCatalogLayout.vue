<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.6.0-alpha
Revision : ca395f1
Description : Provides the HUD catalog layout.
-->

<script setup>
import IconifyIcon from './IconifyIcon.vue';
defineProps({
    eyebrow: String,
    title: String,
    subtitle: String,
    icon: String,
});
</script>

<template>
    <div class="hud-catalog-shell">
        <aside class="hud-catalog-sidebar">
            <div class="hud-catalog-intro">
                <div class="hud-catalog-emblem" aria-hidden="true"><IconifyIcon :icon="icon" /></div>
                <p class="panel-kicker">{{ eyebrow }}</p>
                <h1>{{ title }}</h1>
                <p>{{ subtitle }}</p>
            </div>
            <slot name="sidebar" />
        </aside>
        <div class="hud-catalog-content"><slot /></div>
    </div>
</template>

<style scoped>
.hud-catalog-shell { display: grid; grid-template-columns: 260px minmax(0, 1fr); align-items: start; border: 1px solid rgba(205, 222, 230, .18); background: rgba(8, 18, 27, .7); }
.hud-catalog-sidebar { display: grid; min-width: 0; gap: 20px; padding: 26px 20px; border-right: 1px solid rgba(205, 222, 230, .14); }
.hud-catalog-intro { display: grid; justify-items: start; gap: 12px; }
.hud-catalog-emblem { display: grid; place-items: center; width: 58px; height: 58px; border: 1px solid rgba(68, 217, 173, .35); color: var(--accent); background: rgba(68, 217, 173, .08); font-size: 25px; }
.hud-catalog-intro .panel-kicker { margin: 8px 0 0; }
.hud-catalog-intro h1 { margin: 0; color: var(--text); font-size: 23px; line-height: 1.2; }
.hud-catalog-intro > p:last-child { margin: 0; color: #aab8c7; font-size: 12px; line-height: 1.6; }
.hud-catalog-content { display: grid; min-width: 0; gap: 18px; padding: 22px; }
.hud-catalog-content :deep(.building-pos-grid) { grid-template-columns: repeat(auto-fill, minmax(min(100%, 240px), 1fr)); }
.hud-catalog-content :deep(.building-pos-image), .hud-catalog-content :deep(.catalog-reference-image) { aspect-ratio: 80 / 69; }
.hud-catalog-content :deep(.building-pos-image img), .hud-catalog-content :deep(.catalog-reference-image img) { object-fit: cover; }
.hud-catalog-content :deep(.catalog-reference-card) { gap: 0; padding: 0; }
.hud-catalog-content :deep(.catalog-reference-heading) { padding: 14px 14px 0; }
.hud-catalog-content :deep(.catalog-reference-card > p) { padding: 10px 14px 0; }
.hud-catalog-content :deep(.catalog-reference-card > small) { padding: 10px 14px 14px; }
@media (max-width: 1100px) {
    .hud-catalog-shell { grid-template-columns: 1fr; }
    .hud-catalog-sidebar { border-right: 0; border-bottom: 1px solid rgba(205, 222, 230, .14); }
}
@media (max-width: 600px) {
    .hud-catalog-sidebar { padding: 20px 16px; }
    .hud-catalog-content { padding: 14px; }
}
</style>
