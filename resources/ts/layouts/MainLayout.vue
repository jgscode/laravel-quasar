<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { Dialog } from 'quasar';
import { auth } from '../stores/auth';
import { toggleDark } from '../theme';
import ConfigPanel from '../components/settings/ConfigPanel.vue';

const router = useRouter();
const drawerOpen = ref(false);
const configOpen = ref(false);

function logout() {
    Dialog.create({
        title: 'Sair',
        message: 'Deseja realmente sair da sua conta?',
        cancel: { flat: true, label: 'Cancelar' },
        ok: { color: 'primary', label: 'Sair' },
        persistent: true,
    }).onOk(async () => {
        await auth.logout();
        router.push({ name: 'login' });
    });
}
</script>

<template>
    <q-layout view="hHh lpR fFf">
        <q-header elevated class="main-header">
            <q-toolbar>
                <q-btn flat round dense icon="menu" aria-label="Menu" @click="drawerOpen = !drawerOpen" />
                <q-toolbar-title>Laravel + Quasar</q-toolbar-title>
                <q-btn flat no-caps icon="account_circle" label="Conta">
                    <q-menu>
                        <q-list style="min-width: 220px">
                            <q-item>
                                <q-item-section>
                                    <q-item-label>{{ auth.user?.name }}</q-item-label>
                                    <q-item-label caption class="no-case">{{ auth.user?.email }}</q-item-label>
                                </q-item-section>
                            </q-item>
                            <q-separator />
                            <q-item clickable v-close-popup :to="{ name: 'account' }">
                                <q-item-section avatar>
                                    <q-icon name="manage_accounts" />
                                </q-item-section>
                                <q-item-section>Minha conta</q-item-section>
                            </q-item>
                            <q-item clickable v-close-popup @click="logout">
                                <q-item-section avatar>
                                    <q-icon name="logout" />
                                </q-item-section>
                                <q-item-section>Sair</q-item-section>
                            </q-item>
                        </q-list>
                    </q-menu>
                </q-btn>
                <q-btn flat round dense class="q-ml-sm" :icon="$q.dark.isActive ? 'light_mode' : 'dark_mode'" @click="toggleDark" />
                <q-btn flat round dense class="q-ml-sm" icon="settings" aria-label="Configurações" @click="configOpen = true" />
            </q-toolbar>
        </q-header>

        <q-drawer v-model="drawerOpen" show-if-above elevated class="main-drawer" :width="240">
            <q-list padding>
                <q-item clickable exact :to="{ name: 'home' }">
                    <q-item-section avatar>
                        <q-icon name="home" />
                    </q-item-section>
                    <q-item-section>Início</q-item-section>
                </q-item>

                <q-item v-if="auth.user?.is_admin" clickable :to="{ name: 'users' }">
                    <q-item-section avatar>
                        <q-icon name="group" />
                    </q-item-section>
                    <q-item-section>Usuários</q-item-section>
                </q-item>
            </q-list>
        </q-drawer>

        <q-dialog v-model="configOpen">
            <ConfigPanel @close="configOpen = false" />
        </q-dialog>

        <q-page-container>
            <router-view />
        </q-page-container>
    </q-layout>
</template>
