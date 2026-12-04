<script setup lang="ts">
import { reactive } from 'vue';
import { Notify } from 'quasar';
import { auth, type User } from '../../stores/auth';
import { useSubmit } from '../../composables/useSubmit';

const form = reactive({ name: auth.user?.name ?? '' });

const { errors, loading, submit } = useSubmit(async () => {
    auth.user = (await window.axios.put<User>('/api/account/profile', form)).data;
    Notify.create({ type: 'positive', message: 'Perfil atualizado' });
});
</script>

<template>
    <q-card>
        <q-form @submit.prevent="submit">
            <q-card-section>
                <div class="text-h6">Perfil</div>
                <div class="text-caption text-grey">Seus dados pessoais.</div>
            </q-card-section>
            <q-card-section>
                <q-input
                    v-model="form.name"
                    label="Nome"
                    autocomplete="name"
                    :error="!!errors.name"
                    :error-message="errors.name?.[0]"
                />
            </q-card-section>
            <q-card-actions align="right" class="q-px-md q-pb-md">
                <q-btn type="submit" color="primary" label="Salvar" :loading="loading" />
            </q-card-actions>
        </q-form>
    </q-card>
</template>
