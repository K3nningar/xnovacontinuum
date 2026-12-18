<!--
Author / Contributor : Nicolas BOUTINAUD (Kenningar)
Code Version : 0.5.0-alpha
Revision : ca395f1
Description : Renders private player conversations.
-->

<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { route as ziggyRoute } from 'ziggy-js';
import GameLayout from '../../Layouts/GameLayout.vue';

const props = defineProps({
    player: { type: Object, default: null },
    conversations: { type: Array, required: true },
    messages: { type: Object, default: null },
});
const page = usePage();
const { t, locale } = useI18n();
const route = (name, params) => ziggyRoute(name, params, true, page.props.ziggy);
const composing = ref(!props.player);
const messageList = ref(null);
const form = useForm({ recipient: '', recipient_id: null, body: '' });
const selectedUnread = computed(() => props.conversations.find((conversation) => conversation.id === props.player?.id)?.unread_count ?? 0);
let markingRead = false;

watch(() => props.player?.id, () => {
    composing.value = !props.player;
    form.reset();
    form.recipient = props.player?.name ?? '';
    form.recipient_id = props.player?.id ?? null;
}, { immediate: true });

watch([selectedUnread, () => props.messages?.current_page, () => props.player?.id, composing], () => {
    if (composing.value || !props.player || !selectedUnread.value || props.messages?.current_page !== 1 || markingRead) return;
    markingRead = true;
    router.post(route('messages.read', props.player.id), {}, {
        preserveScroll: true,
        onFinish: () => { markingRead = false; },
    });
}, { immediate: true });

watch([() => props.player?.id, () => props.messages?.current_page, () => props.messages?.data[0]?.id], async ([playerId, currentPage], previous) => {
    if (!playerId || currentPage !== 1) return;
    const list = messageList.value;
    const shouldScroll = !previous || previous[0] !== playerId || previous[1] !== currentPage
        || !list || list.scrollHeight - list.scrollTop - list.clientHeight < 80;
    await nextTick();
    if (shouldScroll && messageList.value) messageList.value.scrollTop = messageList.value.scrollHeight;
}, { immediate: true });

usePoll(4000, { only: ['conversations', 'messages'], preserveErrors: true }, { mode: 'rest', background: 'pause' });

function newConversation() {
    composing.value = true;
    form.reset();
    form.clearErrors();
}

function openConversation(conversation) {
    if (conversation.id !== props.player?.id) return;
    composing.value = false;
    form.reset();
    form.recipient = conversation.name;
    form.recipient_id = conversation.id;
    form.clearErrors();
}

function send() {
    form.post(route('messages.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('body');
            form.recipient = page.props.player?.name ?? '';
            form.recipient_id = page.props.player?.id ?? null;
            composing.value = false;
        },
    });
}

function formatDate(value) {
    return new Intl.DateTimeFormat(locale.value, { dateStyle: 'short', timeStyle: 'short' }).format(new Date(value.replace(' ', 'T') + 'Z'));
}
</script>

<template>
    <div>
        <Head :title="t('messages.title')" />
        <GameLayout>
            <main class="command-layout">
                <section class="command-content flex flex-col gap-6">
                    <div class="command-heading"><div><h1>{{ t('messages.title') }}</h1><p class="command-subtitle">{{ t('messages.subtitle') }}</p></div></div>
                    <div class="grid gap-4 lg:grid-cols-[17rem_minmax(0,1fr)]">
                        <aside class="rounded border border-slate-700 bg-slate-900/70 p-4">
                            <button type="button" class="w-full rounded border border-cyan-500 px-4 py-2 text-cyan-300 hover:bg-cyan-950" @click="newConversation">{{ t('messages.new') }}</button>
                            <h2 class="mt-5 text-sm font-bold uppercase text-slate-400">{{ t('messages.conversations') }}</h2>
                            <p v-if="!conversations.length" class="mt-3 text-sm text-slate-400">{{ t('messages.empty') }}</p>
                            <ul v-else class="mt-3 flex flex-col gap-2">
                                <li v-for="conversation in conversations" :key="conversation.id">
                                    <Link :href="route('messages.index', { player: conversation.id })" class="flex items-center justify-between gap-2 rounded border border-slate-700 p-3 hover:border-cyan-500" :class="{ 'border-cyan-400 bg-slate-800': !composing && player?.id === conversation.id }" @click="openConversation(conversation)">
                                        <span class="break-all">{{ conversation.name }}</span><span v-if="conversation.unread_count" class="rounded-full bg-cyan-500 px-2 text-xs font-bold text-slate-950" :aria-label="t('messages.unread', { count: conversation.unread_count })">{{ conversation.unread_count }}</span>
                                    </Link>
                                </li>
                            </ul>
                        </aside>
                        <section class="rounded border border-slate-700 bg-slate-900/70 p-4 sm:p-6">
                            <h2 class="text-xl font-semibold text-slate-100">{{ composing ? t('messages.new') : player?.name }}</h2>
                            <template v-if="!composing && player">
                                <nav v-if="messages?.prev_page_url || messages?.next_page_url" class="mt-4 flex gap-4 text-sm text-cyan-300" :aria-label="t('messages.history')">
                                    <Link v-if="messages.next_page_url" :href="messages.next_page_url">{{ t('messages.older') }}</Link>
                                    <Link v-if="messages.prev_page_url" :href="messages.prev_page_url">{{ t('messages.newer') }}</Link>
                                </nav>
                                <p v-if="!messages?.data.length" class="mt-4 text-slate-400">{{ t('messages.noMessages') }}</p>
                                <ol v-else ref="messageList" class="mt-4 flex max-h-[32rem] flex-col gap-3 overflow-y-auto" aria-live="polite">
                                    <li v-for="message in [...messages.data].reverse()" :key="message.id" class="max-w-[90%] rounded border p-3" :class="message.sender_id === page.props.auth.user.id ? 'self-end border-cyan-800 bg-cyan-950/50' : 'self-start border-slate-700 bg-slate-800'">
                                        <div class="flex flex-wrap gap-3 text-xs text-slate-400"><strong>{{ message.sender_id === page.props.auth.user.id ? t('messages.you') : player.name }}</strong><time>{{ formatDate(message.created_at) }}</time></div>
                                        <p class="mt-2 whitespace-pre-wrap break-words text-slate-100">{{ message.body }}</p>
                                    </li>
                                </ol>
                            </template>
                            <form class="mt-5 flex flex-col gap-3" @submit.prevent="send">
                                <label v-if="composing" class="flex flex-col gap-1 text-sm text-slate-300">{{ t('messages.recipient') }}<input v-model="form.recipient" required maxlength="255" class="rounded border border-slate-600 bg-slate-950 p-2 text-white" autocomplete="off"></label>
                                <p v-if="form.errors.recipient || form.errors.recipient_id" class="text-sm text-red-400" role="alert">{{ form.errors.recipient || form.errors.recipient_id }}</p>
                                <label class="flex flex-col gap-1 text-sm text-slate-300">{{ t('messages.message') }}<textarea v-model="form.body" required maxlength="2000" rows="4" class="rounded border border-slate-600 bg-slate-950 p-2 text-white"></textarea></label>
                                <p v-if="form.errors.body" class="text-sm text-red-400" role="alert">{{ form.errors.body }}</p>
                                <button type="submit" :disabled="form.processing" class="self-start rounded bg-cyan-500 px-5 py-2 font-semibold text-slate-950 hover:bg-cyan-400 disabled:opacity-50">{{ t('messages.send') }}</button>
                            </form>
                        </section>
                    </div>
                </section>
            </main>
        </GameLayout>
    </div>
</template>
