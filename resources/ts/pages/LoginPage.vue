<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { isAxiosError } from 'axios';
import { Notify } from 'quasar';
import { auth } from '../stores/auth';
import ThemePicker from '../components/settings/ThemePicker.vue';
import { passkeyErrorMessage, passkeysSupported } from '../webauthn';

const router = useRouter();
const form = reactive({ email: '', password: '', remember: false });
const errors = ref<Record<string, string[]>>({});
const loading = ref(false);

async function submit() {
    loading.value = true;
    errors.value = {};
    try {
        await auth.login(form);
        router.push({ name: 'home' });
    } catch (e) {
        if (!isAxiosError(e)) throw e;
        if (e.response?.status === 422) errors.value = e.response.data.errors;
        else if (e.response?.status === 429) errors.value = { email: ['Muitas tentativas. Aguarde um minuto.'] };
        else throw e;
    } finally {
        loading.value = false;
    }
}

async function submitPasskey() {
    loading.value = true;
    errors.value = {};
    try {
        await auth.loginWithPasskey(form.remember);
        router.push({ name: 'home' });
    } catch (e) {
        if (isAxiosError(e) && e.response?.status === 429) {
            errors.value = { email: ['Muitas tentativas. Aguarde um minuto.'] };
        } else if (isAxiosError(e) && e.response?.status === 422) {
            errors.value = { email: e.response.data.errors?.passkey ?? ['Chave de acesso não reconhecida.'] };
        } else if (isAxiosError(e)) {
            throw e;
        } else {
            Notify.create({ type: 'negative', message: passkeyErrorMessage(e) });
        }
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <q-layout>
        <q-page-container>
            <q-page class="login-page flex flex-center">
                <ThemePicker class="fixed-top-right q-ma-md" />
                <q-card class="login-card q-pa-md" style="width: 420px; max-width: 90vw">
                    <q-form @submit.prevent="submit">
                        <q-card-section>
                            <div class="text-h6">Entrar</div>
                        </q-card-section>

                        <q-card-section class="q-gutter-md">
                            <q-input
                                v-model="form.email"
                                type="email"
                                label="E-mail"
                                autocomplete="username"
                                :error="!!errors.email"
                                :error-message="errors.email?.[0]"
                            />
                            <q-input
                                v-model="form.password"
                                type="password"
                                label="Senha"
                                autocomplete="current-password"
                                :error="!!errors.password"
                                :error-message="errors.password?.[0]"
                            />
                            <div class="row items-center justify-between">
                                <q-checkbox v-model="form.remember" label="Lembrar de mim" />
                                <router-link :to="{ name: 'forgot-password' }" class="text-primary">Esqueceu sua senha?</router-link>
                            </div>
                        </q-card-section>

                        <q-card-actions class="q-pa-md">
                            <q-btn type="submit" color="primary" label="Entrar" class="full-width" style="min-height: 56px" :loading="loading" />
                            <q-btn
                                v-if="passkeysSupported()"
                                flat
                                no-caps
                                color="primary"
                                icon="fingerprint"
                                label="Entrar com chave de acesso"
                                class="full-width q-mt-sm"
                                :disable="loading"
                                @click="submitPasskey"
                            />
                        </q-card-actions>
                    </q-form>
                </q-card>
            </q-page>
        </q-page-container>
    </q-layout>
</template>
