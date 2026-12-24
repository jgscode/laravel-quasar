<script setup lang="ts">
import { reactive } from 'vue';
import { Notify } from 'quasar';
import { useSubmit } from '../../composables/useSubmit';

const form = reactive({ current_password: '', password: '', password_confirmation: '', logout_other_sessions: true });

const { errors, loading, submit } = useSubmit(async () => {
    await window.axios.put('/api/account/password', form);
    form.current_password = form.password = form.password_confirmation = '';
    form.logout_other_sessions = true;
    Notify.create({ type: 'positive', message: 'Senha alterada' });
});
</script>

<template>
    <q-card>
        <q-form @submit.prevent="submit">
            <q-card-section>
                <div class="text-h6">Senha</div>
                <div class="text-caption text-grey">Use uma senha longa e única.</div>
            </q-card-section>
            <q-card-section class="q-gutter-md">
                <q-input
                    v-model="form.current_password"
                    type="password"
                    label="Senha atual"
                    autocomplete="current-password"
                    :error="!!errors.current_password"
                    :error-message="errors.current_password?.[0]"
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
                <q-checkbox v-model="form.logout_other_sessions" label="Desconectar os outros dispositivos" />
            </q-card-section>
            <q-card-actions align="right" class="q-px-md q-pb-md">
                <q-btn type="submit" color="primary" label="Alterar senha" :loading="loading" />
            </q-card-actions>
        </q-form>
    </q-card>
</template>
