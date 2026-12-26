<script setup>
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GameLayout from '../../Layouts/GameLayout.vue';

defineProps({ universe: Object, entries: Object, current: Object });
const { t, n } = useI18n();
const formatPoints = (points) => n(points, { maximumFractionDigits: 2 });
usePoll(60_000, { only: ['entries', 'current'] }, { background: 'pause', mode: 'rest' });
</script>

<template>
    <div>
        <Head :title="t('ranking.title')" />
        <GameLayout>
            <main class="command-layout ranking-layout">
                <section class="command-content">
                    <div class="data-panel ranking-summary">
                        <div class="panel-heading"><div><span class="panel-kicker">{{ universe.name }}</span><h1>{{ t('ranking.heading') }}</h1></div></div>
                        <p class="text-sm text-slate-400">{{ t('ranking.method') }}</p>
                        <div v-if="current" class="mt-4 grid gap-3 sm:grid-cols-3">
                            <div><small>{{ t('ranking.rank') }}</small><strong class="block">#{{ current.rank }}</strong></div>
                            <div><small>{{ t('ranking.average') }}</small><strong class="block">{{ formatPoints(current.average) }}</strong></div>
                            <div><small>{{ t('ranking.profile') }}</small><strong class="block">{{ t('ranking.' + current.profile) }}</strong></div>
                        </div>
                        <div v-if="current" class="mt-4 flex flex-wrap gap-4">
                            <div v-for="(points, category) in current.points" :key="category">
                                <small>{{ t('ranking.' + category) }}</small><strong class="block">{{ formatPoints(points) }}</strong>
                            </div>
                        </div>
                    </div>
                    <div class="data-panel ranking-table-panel">
                        <div class="ranking-table-scroll">
                            <table class="ranking-table">
                                <colgroup><col class="rank-column"><col class="commander-column"><col class="points-column"></colgroup>
                                <thead><tr><th scope="col">{{ t('ranking.rank') }}</th><th scope="col">{{ t('ranking.commander') }}</th><th scope="col">{{ t('ranking.average') }}</th></tr></thead>
                                <tbody>
                                    <tr v-for="entry in entries.data" :key="entry.id" class="border-t border-slate-700" :class="{ 'text-cyan-300': entry.isCurrent }">
                                        <td>#{{ entry.rank }}</td><td>{{ entry.name }}</td><td>{{ formatPoints(entry.average) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p v-if="!entries.data.length">{{ t('ranking.empty') }}</p>
                        <nav v-if="entries.prev_page_url || entries.next_page_url" class="ranking-pagination">
                            <Link v-if="entries.prev_page_url" class="button button-outline" :href="entries.prev_page_url">{{ t('ranking.previous') }}</Link>
                            <Link v-if="entries.next_page_url" class="button button-outline" :href="entries.next_page_url">{{ t('ranking.next') }}</Link>
                        </nav>
                    </div>
                </section>
            </main>
        </GameLayout>
    </div>
</template>

<style scoped>
.ranking-layout { width: 100%; max-width: 960px; margin-inline: auto; }
.ranking-summary, .ranking-table-panel { min-height: 0; padding: clamp(16px, 3vw, 28px); }
.ranking-table-panel { margin-top: 16px; }
.ranking-table-scroll { width: 100%; overflow-x: auto; }
.ranking-table { width: 100%; table-layout: fixed; border-collapse: collapse; text-align: center; }
.rank-column { width: 20%; }
.commander-column { width: 46%; }
.points-column { width: 34%; }
.ranking-table th, .ranking-table td { padding: 12px 8px; overflow-wrap: anywhere; vertical-align: middle; }
.ranking-table th { color: #a7b7c3; font-size: 0.8rem; font-weight: 600; }
.ranking-table td { font-variant-numeric: tabular-nums; }
.ranking-pagination { display: flex; justify-content: center; flex-wrap: wrap; gap: 12px; margin-top: 20px; }
@media (max-width: 540px) {
    .ranking-table th, .ranking-table td { padding: 10px 4px; font-size: 0.85rem; }
}
</style>
