<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { isAxiosError } from 'axios';
import { Notify } from 'quasar';
import ThemePicker from '../components/settings/ThemePicker.vue';

const route = useRoute();
const router = useRouter();
const form = reactive({
    token: String(route.params.token),
    email: String(route.query.email ?? ''),
    password: '',
    password_confirmation: '',
});
const errors = ref<Record<string, string[]>>({});
const loading = ref(false);

async function submit() {
    loading.value = true;
    errors.value = {};
    try {
        await window.axios.post('/api/reset-password', form);
        Notify.create({ type: 'positive', message: 'Senha redefinida. Entre com a nova senha.' });
        router.push({ name: 'login' });
    } catch (e) {
        if (!isAxiosError(e)) throw e;
        if (e.response?.status === 422) errors.value = e.response.data.errors;
        else if (e.response?.status === 429) errors.value = { email: ['Muitas tentativas. Aguarde um minuto.'] };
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
                            <div class="text-h6">Redefinir senha</div>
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
                                label="Nova senha"
                                autocomplete="new-password"
                                :error="!!errors.password"
                                :error-message="errors.password?.[0]"
                            />
                            <q-input
                                v-model="form.password_confirmation"
                                type="password"
                                label="Confirmar nova senha"
                                autocomplete="new-password"
                            />
                        </q-card-section>

                        <q-card-actions class="q-pa-md">
                            <q-btn type="submit" color="primary" label="Redefinir senha" class="full-width" style="min-height: 56px" :loading="loading" />
                            <q-btn flat no-caps color="primary" label="Voltar ao login" class="full-width q-mt-sm" :to="{ name: 'login' }" />
                        </q-card-actions>
                    </q-form>
                </q-card>
            </q-page>
        </q-page-container>
    </q-layout>
</template>
