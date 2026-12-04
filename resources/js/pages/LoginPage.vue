<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { auth } from '../stores/auth';

const router = useRouter();
const form = reactive({ email: '', password: '', remember: false });
const errors = ref({});
const loading = ref(false);

async function submit() {
    loading.value = true;
    errors.value = {};
    try {
        await auth.login(form);
        router.push({ name: 'home' });
    } catch (e) {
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
            <q-page class="flex flex-center bg-grey-2">
                <q-card style="width: 360px; max-width: 90vw">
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
                                outlined
                                :error="!!errors.email"
                                :error-message="errors.email?.[0]"
                            />
                            <q-input
                                v-model="form.password"
                                type="password"
                                label="Senha"
                                autocomplete="current-password"
                                outlined
                                :error="!!errors.password"
                                :error-message="errors.password?.[0]"
                            />
                            <q-checkbox v-model="form.remember" label="Lembrar de mim" />
                        </q-card-section>

                        <q-card-actions class="q-pa-md">
                            <q-btn type="submit" color="primary" label="Entrar" class="full-width" :loading="loading" />
                        </q-card-actions>
                    </q-form>
                </q-card>
            </q-page>
        </q-page-container>
    </q-layout>
</template>
