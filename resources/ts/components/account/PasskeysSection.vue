<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { isAxiosError } from 'axios';
import { Dialog, Notify } from 'quasar';
import { createPasskey, passkeyErrorMessage, passkeysSupported } from '../../webauthn';

interface Passkey {
    id: string;
    alias: string | null;
    created_at: string;
    updated_at: string;
}

const passkeys = ref<Passkey[]>([]);
const loading = ref(false);
const adding = ref(false);
const supported = passkeysSupported();

async function load() {
    loading.value = true;
    try {
        passkeys.value = (await window.axios.get<Passkey[]>('/api/account/passkeys')).data;
    } finally {
        loading.value = false;
    }
}

function add() {
    Dialog.create({
        title: 'Adicionar chave de acesso',
        message: 'Dê um nome para identificar esta chave.',
        prompt: { model: '', type: 'text', filled: true, maxlength: 60, label: 'Nome (opcional)' },
        cancel: { label: 'Cancelar', flat: true },
        ok: { label: 'Continuar' },
        persistent: true,
    }).onOk(async (alias: string) => {
        adding.value = true;
        try {
            const { data: options } = await window.axios.post('/api/account/passkeys/options');
            const attestation = await createPasskey(options);
            await window.axios.post('/api/account/passkeys', { ...attestation, alias });
            Notify.create({ type: 'positive', message: 'Chave de acesso adicionada' });
            await load();
        } catch (e) {
            if (isAxiosError(e)) {
                Notify.create({
                    type: 'negative',
                    message:
                        e.response?.status === 429
                            ? 'Muitas tentativas. Aguarde um minuto.'
                            : 'Não foi possível cadastrar a chave de acesso.',
                });
            } else {
                Notify.create({ type: 'negative', message: passkeyErrorMessage(e) });
            }
        } finally {
            adding.value = false;
        }
    });
}

function remove(passkey: Passkey) {
    Dialog.create({
        title: 'Remover chave de acesso',
        message: `"${passkey.alias ?? 'Chave de acesso'}" não poderá mais ser usada para entrar.`,
        cancel: { label: 'Cancelar', flat: true },
        ok: { label: 'Remover', color: 'negative', flat: true },
        persistent: true,
    }).onOk(async () => {
        await window.axios.delete(`/api/account/passkeys/${encodeURIComponent(passkey.id)}`);
        passkeys.value = passkeys.value.filter((p) => p.id !== passkey.id);
        Notify.create({ type: 'positive', message: 'Chave de acesso removida' });
    });
}

const formatDate = (iso: string) =>
    new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });

onMounted(load);
</script>

<template>
    <q-card>
        <q-card-section>
            <div class="text-h6">Chaves de acesso</div>
            <div class="text-caption text-grey">Entre sem senha usando biometria, PIN ou uma chave de segurança.</div>
        </q-card-section>

        <q-card-section class="q-pa-none" style="position: relative; min-height: 8px">
            <q-inner-loading :showing="loading" />
            <q-list separator>
                <q-item v-for="passkey in passkeys" :key="passkey.id">
                    <q-item-section avatar>
                        <q-icon name="fingerprint" />
                    </q-item-section>
                    <q-item-section>
                        <q-item-label>{{ passkey.alias ?? 'Chave de acesso' }}</q-item-label>
                        <q-item-label caption>Adicionada em {{ formatDate(passkey.created_at) }}</q-item-label>
                    </q-item-section>
                    <q-item-section side>
                        <q-btn flat round dense icon="delete" color="negative" aria-label="Remover" @click="remove(passkey)">
                            <q-tooltip>Remover</q-tooltip>
                        </q-btn>
                    </q-item-section>
                </q-item>
            </q-list>
            <div v-if="!loading && !passkeys.length" class="text-grey q-px-md q-pb-sm">Nenhuma chave cadastrada.</div>
        </q-card-section>

        <q-card-actions class="q-px-md q-pb-md">
            <q-btn
                outline
                color="primary"
                icon="add"
                label="Adicionar chave de acesso"
                :disable="!supported"
                :loading="adding"
                @click="add"
            />
            <span v-if="!supported" class="text-caption text-grey q-ml-sm">Não suportado neste navegador.</span>
        </q-card-actions>
    </q-card>
</template>
