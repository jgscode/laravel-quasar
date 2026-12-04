<script setup lang="ts">
import { reactive } from 'vue';
import { Notify } from 'quasar';
import { auth, type User } from '../../stores/auth';
import { useSubmit } from '../../composables/useSubmit';

const form = reactive({ email: auth.user?.email ?? '', current_password: '' });

const { errors, loading, submit } = useSubmit(async () => {
    auth.user = (await window.axios.put<User>('/api/account/email', form)).data;
    form.current_password = '';
    Notify.create({ type: 'positive', message: 'E-mail atualizado' });
});
</script>

<template>
    <q-card>
        <q-form @submit.prevent="submit">
            <q-card-section>
                <div class="text-h6">E-mail</div>
                <div class="text-caption text-grey">Usado para entrar na sua conta.</div>
            </q-card-section>
            <q-card-section class="q-gutter-md">
                <q-input
                    v-model="form.email"
                    type="email"
                    label="E-mail"
                    autocomplete="email"
                    :error="!!errors.email"
                    :error-message="errors.email?.[0]"
                />
                <q-input
                    v-model="form.current_password"
                    type="password"
                    label="Senha atual"
                    autocomplete="current-password"
                    :error="!!errors.current_password"
                    :error-message="errors.current_password?.[0]"
                />
            </q-card-section>
            <q-card-actions align="right" class="q-px-md q-pb-md">
                <q-btn type="submit" color="primary" label="Salvar e-mail" :loading="loading" />
            </q-card-actions>
        </q-form>
    </q-card>
</template>
