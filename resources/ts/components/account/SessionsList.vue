<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Dialog, Notify } from 'quasar';

interface Session {
    id: string;
    ip_address: string | null;
    user_agent: string | null;
    last_active_at: string;
    is_current: boolean;
}

const sessions = ref<Session[]>([]);
const loading = ref(false);

async function load() {
    loading.value = true;
    try {
        sessions.value = (await window.axios.get<Session[]>('/api/account/sessions')).data;
    } finally {
        loading.value = false;
    }
}

function revoke(session: Session) {
    Dialog.create({
        title: 'Encerrar sessão',
        message: 'Este dispositivo será desconectado. Os demais continuam conectados, mas o "Lembrar de mim" deles deixa de valer e eles pedirão login quando a sessão expirar.',
        cancel: { label: 'Cancelar', flat: true },
        ok: { label: 'Encerrar', color: 'negative' },
        persistent: true,
    }).onOk(async () => {
        await window.axios.delete(`/api/account/sessions/${session.id}`);
        sessions.value = sessions.value.filter((s) => s.id !== session.id);
        Notify.create({ type: 'positive', message: 'Sessão encerrada' });
    });
}

function revokeOthers() {
    Dialog.create({
        title: 'Encerrar outras sessões',
        message: 'Todos os outros dispositivos serão desconectados.',
        cancel: { label: 'Cancelar', flat: true },
        ok: { label: 'Encerrar', color: 'negative' },
        persistent: true,
    }).onOk(async () => {
        await window.axios.delete('/api/account/sessions');
        sessions.value = sessions.value.filter((s) => s.is_current);
        Notify.create({ type: 'positive', message: 'Outras sessões encerradas' });
    });
}

function describeDevice(ua: string | null): string {
    if (!ua) return 'Dispositivo desconhecido';
    const browser = /Edg\//.test(ua) ? 'Edge'
        : /OPR\//.test(ua) ? 'Opera'
        : /Firefox\//.test(ua) ? 'Firefox'
        : /Chrome\//.test(ua) ? 'Chrome'
        : /Safari\//.test(ua) ? 'Safari'
        : 'Navegador';
    const os = /Windows/.test(ua) ? 'Windows'
        : /Android/.test(ua) ? 'Android'
        : /iPhone|iPad/.test(ua) ? 'iOS'
        : /Mac OS X/.test(ua) ? 'macOS'
        : /Linux/.test(ua) ? 'Linux'
        : null;
    return os ? `${browser} em ${os}` : browser;
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
}

onMounted(load);
</script>

<template>
    <div>
        <q-inner-loading :showing="loading" />

        <q-list separator>
            <q-item v-for="session in sessions" :key="session.id">
                <q-item-section avatar>
                    <q-icon name="devices" />
                </q-item-section>
                <q-item-section>
                    <q-item-label>
                        {{ describeDevice(session.user_agent) }}
                        <q-badge v-if="session.is_current" color="primary" class="q-ml-sm">Esta sessão</q-badge>
                    </q-item-label>
                    <q-item-label caption>
                        {{ session.ip_address ?? 'IP desconhecido' }} · {{ formatDate(session.last_active_at) }}
                    </q-item-label>
                </q-item-section>
                <q-item-section v-if="!session.is_current" side>
                    <q-btn flat round dense icon="logout" color="negative" @click="revoke(session)">
                        <q-tooltip>Encerrar sessão</q-tooltip>
                    </q-btn>
                </q-item-section>
            </q-item>
        </q-list>

        <div v-if="!loading && !sessions.length" class="text-grey q-pa-md">Nenhuma sessão ativa.</div>

        <div v-if="sessions.some((s) => !s.is_current)" class="q-pa-md">
            <q-btn outline color="negative" label="Encerrar todas as outras" @click="revokeOthers" />
        </div>
    </div>
</template>
