<script setup>
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GameLayout from '../../Layouts/GameLayout.vue';

const { t } = useI18n();
</script>

<template>
    <Head :title="t('nav.merchant')" />
    <GameLayout>
        <main class="command-layout">
            <section class="command-content">
                <div class="command-heading"><div><h1>{{ t('nav.merchant') }}</h1></div></div>
                <section class="data-panel"><p>{{ t('merchant.comingSoon') }}</p></section>
            </section>
        </main>
    </GameLayout>
</template>
