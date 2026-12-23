<!-- HUD-inspired player profile and account security settings. -->
<script setup>
import IconifyIcon from '../../Components/IconifyIcon.vue';
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { route as ziggyRoute } from 'ziggy-js';
import { useI18n } from 'vue-i18n';
import GameLayout from '../../Layouts/GameLayout.vue';

defineOptions({ layout: GameLayout });
const props = defineProps({ profile: { type: Object, required: true } });
const page = usePage();
const { t } = useI18n();
const route = (name, params) => ziggyRoute(name, params, true, page.props.ziggy);
const user = computed(() => page.props.auth.user);
const avatarForm = useForm({ avatar: null });
const avatarPreview = computed(() => avatarForm.avatar instanceof File ? URL.createObjectURL(avatarForm.avatar) : props.profile.avatarUrl);
const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });
const setupForm = useForm({ current_password: '' });
const enableForm = useForm({ current_password: '', code: '' });
const disableForm = useForm({ current_password: '', code: '' });

function uploadAvatar() {
    avatarForm.post(route('profile.avatar'), { forceFormData: true, preserveScroll: true, onSuccess: () => avatarForm.reset('avatar') });
}
function updatePassword() {
    passwordForm.patch(route('profile.password'), { preserveScroll: true, onSuccess: () => passwordForm.reset() });
}
</script>

<template>
    <div>
    <Head :title="t('profile.title')" />
    <main class="command-layout profile-page">
        <section class="command-content profile-hud-shell">
            <aside class="profile-hud-sidebar">
                <div class="profile-hud-sticky">
                    <div class="profile-hud-avatar">
                        <img v-if="avatarPreview" :src="avatarPreview" :alt="t('profile.avatarAlt', { name: profile.name })">
                        <span v-else aria-hidden="true">{{ profile.name.slice(0, 1).toUpperCase() }}</span>
                    </div>
                    <p class="panel-kicker profile-hud-kicker">{{ t('profile.commanderProfile') }}</p>
                    <h1 class="profile-hud-name">{{ profile.name }}</h1>
                    <p class="profile-hud-id">#{{ user.id }}</p>
                    <span class="profile-status"><i aria-hidden="true"></i>{{ t('profile.activeCommander') }}</span>
                    <Link class="button button-outline profile-hud-universes" :href="route('account.universes')"><IconifyIcon :icon="'bi:globe2'" aria-hidden="true" />{{ t('profile.myUniverses') }}</Link>

                    <section class="profile-hud-details" aria-labelledby="profile-account-title">
                        <h2 id="profile-account-title">{{ t('profile.accountDetails') }}</h2>
                        <dl>
                            <div><dt>{{ t('profile.email') }}</dt><dd>{{ profile.email }}</dd></div>
                            <div><dt>{{ t('profile.emailStatus') }}</dt><dd><span class="profile-detail-status" :class="{ 'is-unverified': !profile.emailVerified }">{{ profile.emailVerified ? t('profile.verified') : t('profile.unverified') }}</span></dd></div>
                        </dl>
                    </section>
                </div>
            </aside>

            <div class="profile-hud-content">
                <nav class="profile-hud-nav" :aria-label="t('profile.title')">
                    <a href="#profile-avatar"><IconifyIcon :icon="'bi:person-bounding-box'" aria-hidden="true" />{{ t('profile.avatarTitle') }}</a>
                    <a href="#profile-password"><IconifyIcon :icon="'bi:key'" aria-hidden="true" />{{ t('profile.passwordTitle') }}</a>
                    <a href="#profile-two-factor"><IconifyIcon :icon="'bi:shield-lock'" aria-hidden="true" />{{ t('profile.twoFactorTitle') }}</a>
                    <a href="#profile-achievements"><IconifyIcon :icon="'bi:award'" aria-hidden="true" />{{ t('profile.achievementsTitle') }}</a>
                </nav>
                <div class="profile-hud-body">
                  <div class="profile-main-column">
                    <section id="profile-avatar" class="data-panel profile-panel">
                        <div class="panel-heading"><div><p class="panel-kicker">{{ t('profile.account') }}</p><h2>{{ t('profile.avatarTitle') }}</h2></div><IconifyIcon :icon="'bi:person-bounding-box'" class="profile-panel-icon" aria-hidden="true" /></div>
                        <div class="profile-panel-body">
                            <p class="profile-description">{{ t('profile.avatarDescription') }}</p>
                            <div v-if="Object.keys(avatarForm.errors).length" class="form-alert" role="alert">{{ Object.values(avatarForm.errors)[0] }}</div>
                            <form class="profile-avatar-form" @submit.prevent="uploadAvatar">
                                <label class="profile-file-input"><IconifyIcon :icon="'bi:upload'" aria-hidden="true" /><span>{{ t('profile.chooseAvatar') }}</span><input type="file" accept="image/png,image/jpeg,image/webp" @input="avatarForm.avatar = $event.target.files[0] ?? null"></label>
                                <span class="profile-file-hint">{{ t('profile.avatarFormats') }}</span>
                                <button class="button button-primary" type="submit" :disabled="!avatarForm.avatar || avatarForm.processing">{{ avatarForm.processing ? t('profile.saving') : t('profile.saveAvatar') }}</button>
                            </form>
                            <button v-if="profile.avatarUrl" class="button button-quiet profile-remove-avatar" type="button" @click="avatarForm.delete(route('profile.avatar.destroy'), { preserveScroll: true })">{{ t('profile.removeAvatar') }}</button>
                        </div>
                    </section>

                    <section id="profile-password" class="data-panel profile-panel">
                        <div class="panel-heading"><div><p class="panel-kicker">{{ t('profile.security') }}</p><h2>{{ t('profile.passwordTitle') }}</h2></div><IconifyIcon :icon="'bi:key'" class="profile-panel-icon" aria-hidden="true" /></div>
                        <form class="profile-panel-body profile-form" @submit.prevent="updatePassword">
                            <p class="profile-description">{{ t('profile.passwordDescription') }}</p>
                            <label>{{ t('profile.currentPassword') }}<input v-model="passwordForm.current_password" type="password" autocomplete="current-password" required></label>
                            <span v-if="passwordForm.errors.current_password" class="field-error">{{ passwordForm.errors.current_password }}</span>
                            <label>{{ t('profile.newPassword') }}<input v-model="passwordForm.password" type="password" autocomplete="new-password" minlength="12" required></label>
                            <span v-if="passwordForm.errors.password" class="field-error">{{ passwordForm.errors.password }}</span>
                            <label>{{ t('profile.confirmPassword') }}<input v-model="passwordForm.password_confirmation" type="password" autocomplete="new-password" minlength="12" required></label>
                            <button class="button button-primary" type="submit" :disabled="passwordForm.processing">{{ passwordForm.processing ? t('profile.saving') : t('profile.updatePassword') }}</button>
                        </form>
                    </section>

                    <section id="profile-two-factor" class="data-panel profile-panel">
                        <div class="panel-heading"><div><p class="panel-kicker">{{ t('profile.security') }}</p><h2>{{ t('profile.twoFactorTitle') }}</h2></div><IconifyIcon :icon="'bi:shield-lock'" class="profile-panel-icon" aria-hidden="true" /></div>
                        <div class="profile-panel-body">
                            <div class="profile-security-status" :class="{ enabled: profile.twoFactorEnabled }"><span class="profile-security-dot"></span>{{ profile.twoFactorEnabled ? t('profile.twoFactorEnabled') : t('profile.twoFactorDisabled') }}</div>
                            <p class="profile-description">{{ t('profile.twoFactorDescription') }}</p>
                            <form v-if="!profile.twoFactorEnabled && !profile.pendingTwoFactorSecret" class="profile-form profile-inline-form" @submit.prevent="setupForm.post(route('profile.two-factor.setup'), { preserveScroll: true })">
                                <label>{{ t('profile.currentPassword') }}<input v-model="setupForm.current_password" type="password" autocomplete="current-password" required></label>
                                <span v-if="setupForm.errors.current_password" class="field-error">{{ setupForm.errors.current_password }}</span>
                                <button class="button button-primary" type="submit" :disabled="setupForm.processing">{{ t('profile.setupTwoFactor') }}</button>
                            </form>
                            <template v-else-if="!profile.twoFactorEnabled">
                                <div class="profile-totp-secret"><span>{{ t('profile.setupKey') }}</span><code>{{ profile.pendingTwoFactorSecret }}</code></div>
                                <a class="profile-totp-link" :href="profile.pendingTwoFactorUri">{{ t('profile.openAuthenticator') }}</a>
                                <p class="profile-description">{{ t('profile.setupInstruction') }}</p>
                                <form class="profile-form profile-inline-form" @submit.prevent="enableForm.post(route('profile.two-factor.enable'), { preserveScroll: true })">
                                    <label>{{ t('profile.currentPassword') }}<input v-model="enableForm.current_password" type="password" autocomplete="current-password" required></label>
                                    <span v-if="enableForm.errors.current_password" class="field-error">{{ enableForm.errors.current_password }}</span>
                                    <label>{{ t('profile.authenticatorCode') }}<input v-model="enableForm.code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>
                                    <span v-if="enableForm.errors.code" class="field-error">{{ enableForm.errors.code }}</span>
                                    <button class="button button-primary" type="submit" :disabled="enableForm.processing">{{ t('profile.enableTwoFactor') }}</button>
                                </form>
                            </template>
                            <form v-else class="profile-form profile-inline-form" @submit.prevent="disableForm.delete(route('profile.two-factor'), { preserveScroll: true })">
                                <label>{{ t('profile.currentPassword') }}<input v-model="disableForm.current_password" type="password" autocomplete="current-password" required></label>
                                <label>{{ t('profile.authenticatorCode') }}<input v-model="disableForm.code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>
                                <span v-if="disableForm.errors.code" class="field-error">{{ disableForm.errors.code }}</span>
                                <button class="button button-quiet" type="submit" :disabled="disableForm.processing">{{ t('profile.disableTwoFactor') }}</button>
                            </form>
                        </div>
                    </section>
                </div>
                  <aside class="profile-side-column">
                    <section id="profile-achievements" class="data-panel profile-panel profile-achievements">
                        <div class="panel-heading"><div><p class="panel-kicker">{{ t('profile.progress') }}</p><h2>{{ t('profile.achievementsTitle') }}</h2></div><IconifyIcon :icon="'bi:award'" class="profile-panel-icon" aria-hidden="true" /></div>
                        <div class="profile-achievements-body"><div class="profile-achievement-emblem"><IconifyIcon :icon="'bi:stars'" aria-hidden="true" /></div><strong>{{ t('profile.achievementsComing') }}</strong><p>{{ t('profile.achievementsDescription') }}</p><span class="profile-development-badge"><IconifyIcon :icon="'bi:code-slash'" aria-hidden="true" />{{ t('profile.inDevelopment') }}</span></div>
                    </section>
                  </aside>
                </div>
            </div>
        </section>
    </main>
    </div>
</template>

<style scoped>
.profile-hud-shell { display: grid; grid-template-columns: 250px minmax(0, 1fr); align-items: start; border: 1px solid rgba(128, 200, 190, .2); background: rgba(8, 24, 29, .78); }
.profile-hud-sidebar { min-width: 0; align-self: stretch; padding: 24px; border-right: 1px solid rgba(128, 200, 190, .17); }
.profile-hud-sticky { position: sticky; top: 85px; }
.profile-hud-avatar { display: grid; width: 100%; aspect-ratio: 1; place-items: center; overflow: hidden; border: 1px solid rgba(128, 200, 190, .28); color: var(--accent); background: radial-gradient(circle at 50% 30%, rgba(68, 217, 173, .16), rgba(3, 16, 20, .95)); font-size: 64px; font-weight: 600; }
.profile-hud-avatar img { width: 100%; height: 100%; object-fit: cover; }
.profile-hud-kicker { margin: 21px 0 7px; }
.profile-hud-name { margin: 0; color: #e9f7f3; font-size: 23px; font-weight: 600; line-height: 1.2; overflow-wrap: anywhere; }
.profile-hud-id { margin: 6px 0 14px; color: #8fa6a5; font-size: 12px; }
.profile-hud-universes { display: flex; justify-content: center; gap: 8px; width: 100%; margin-top: 20px; }
.profile-hud-details { margin-top: 24px; padding-top: 22px; border-top: 1px solid rgba(128, 200, 190, .17); }
.profile-hud-details h2 { margin: 0 0 15px; color: #e3f1ee; font-size: 14px; font-weight: 600; }
.profile-hud-details dl { display: grid; gap: 14px; margin: 0; }
.profile-hud-details dt { margin-bottom: 4px; color: #8fa6a5; font-size: 11px; }
.profile-hud-details dd { margin: 0; color: #d1e0dd; font-size: 12px; overflow-wrap: anywhere; }
.profile-hud-content { min-width: 0; }
.profile-hud-nav { display: flex; gap: 24px; overflow-x: auto; padding: 0 24px; border-bottom: 1px solid rgba(128, 200, 190, .17); }
.profile-hud-nav a { display: inline-flex; min-height: 62px; align-items: center; gap: 8px; flex: 0 0 auto; border-bottom: 2px solid transparent; color: #a7bdb9; font-size: 12px; font-weight: 600; text-decoration: none; }
.profile-hud-nav a:hover, .profile-hud-nav a:focus-visible { border-bottom-color: var(--accent); color: var(--accent); }
.profile-hud-nav a:focus-visible { outline: 2px solid var(--accent); outline-offset: -3px; }
.profile-hud-body { display: grid; grid-template-columns: minmax(0, 1fr) minmax(200px, .55fr); gap: 16px; padding: 24px; }
.profile-hud-body :deep(.profile-panel) { scroll-margin-top: 85px; }
@media (max-width: 1200px) { .profile-hud-body { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 700px) {
    .profile-hud-shell { grid-template-columns: minmax(0, 1fr); }
    .profile-hud-sidebar { border-right: 0; border-bottom: 1px solid rgba(128, 200, 190, .17); }
    .profile-hud-sticky { position: static; }
    .profile-hud-avatar { width: min(160px, 100%); }
    .profile-hud-universes { width: fit-content; }
    .profile-hud-body { padding: 16px; }
    .profile-hud-nav { gap: 20px; padding: 0 16px; }
}
</style>
