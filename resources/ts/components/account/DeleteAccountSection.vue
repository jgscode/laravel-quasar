<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { Dialog, Notify } from 'quasar';
import { auth } from '../../stores/auth';
import { useSubmit } from '../../composables/useSubmit';

const router = useRouter();
const currentPassword = ref('');

const { errors, loading, submit } = useSubmit(async () => {
    await window.axios.delete('/api/account', { data: { current_password: currentPassword.value } });
    auth.user = null;
    Notify.create({ type: 'positive', message: 'Conta excluída.' });
    router.push({ name: 'login' });
});

function confirmDelete() {
    Dialog.create({
        title: 'Excluir conta',
        message: 'Sua conta será excluída permanentemente. Esta ação não pode ser desfeita.',
        cancel: { flat: true, label: 'Cancelar' },
        ok: { color: 'negative', label: 'Excluir' },
        persistent: true,
    }).onOk(submit);
}
</script>

<template>
    <q-card>
        <q-form @submit.prevent="confirmDelete">
            <q-card-section>
                <div class="text-h6 text-negative">Excluir conta</div>
                <div class="text-caption text-grey">
                    Remove permanentemente sua conta e encerra todas as sessões. Informe sua senha para confirmar.
                </div>
            </q-card-section>
            <q-card-section>
                <q-input
                    v-model="currentPassword"
                    type="password"
                    label="Senha atual"
                    autocomplete="current-password"
                    :error="!!errors.current_password"
                    :error-message="errors.current_password?.[0]"
                />
            </q-card-section>
            <q-card-actions align="right" class="q-px-md q-pb-md">
                <q-btn
                    type="submit"
                    color="negative"
                    label="Excluir minha conta"
                    :disable="!currentPassword"
                    :loading="loading"
                />
            </q-card-actions>
        </q-form>
    </q-card>
</template>
