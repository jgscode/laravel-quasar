<script setup lang="ts">
import { ref } from 'vue';
import { isAxiosError } from 'axios';
import ThemePicker from '../components/settings/ThemePicker.vue';

const email = ref('');
const error = ref('');
const sent = ref(false);
const loading = ref(false);

async function submit() {
    loading.value = true;
    error.value = '';
    try {
        await window.axios.post('/api/forgot-password', { email: email.value });
        sent.value = true;
    } catch (e) {
        if (!isAxiosError(e)) throw e;
        if (e.response?.status === 422) error.value = e.response.data.errors.email?.[0] ?? 'E-mail inválido.';
        else if (e.response?.status === 429) error.value = 'Muitas tentativas. Aguarde um minuto.';
        else throw e;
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
                            <div class="text-h6">Esqueceu sua senha?</div>
                        </q-card-section>

                        <q-card-section v-if="sent">
                            Se o e-mail estiver cadastrado, enviamos um link para redefinir a senha. Verifique sua caixa de entrada.
                        </q-card-section>
                        <q-card-section v-else class="q-gutter-md">
                            <div>Informe seu e-mail e enviaremos um link para redefinir a senha.</div>
                            <q-input
                                v-model="email"
                                type="email"
                                label="E-mail"
                                autocomplete="username"
                                :error="!!error"
                                :error-message="error"
                            />
                        </q-card-section>

                        <q-card-actions class="q-pa-md">
                            <q-btn
                                v-if="!sent"
                                type="submit"
                                color="primary"
                                label="Enviar link"
                                class="full-width"
                                style="min-height: 56px"
                                :loading="loading"
                            />
                            <q-btn flat no-caps color="primary" label="Voltar ao login" class="full-width q-mt-sm" :to="{ name: 'login' }" />
                        </q-card-actions>
                    </q-form>
                </q-card>
            </q-page>
        </q-page-container>
    </q-layout>
</template>
