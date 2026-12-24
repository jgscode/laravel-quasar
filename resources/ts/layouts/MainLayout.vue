<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { Dialog } from 'quasar';
import { auth } from '../stores/auth';
import ConfigPanel from '../components/settings/ConfigPanel.vue';
import ThemePicker from '../components/settings/ThemePicker.vue';

const router = useRouter();
// APP_NAME, rendered by resources/views/app.blade.php.
const appName = document.querySelector<HTMLMetaElement>('meta[name="application-name"]')?.content;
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
                <q-toolbar-title>{{ appName }}</q-toolbar-title>
                <q-btn flat round dense icon="account_circle" aria-label="Conta">
                    <q-tooltip>Conta</q-tooltip>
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
                        </q-list>
                    </q-menu>
                </q-btn>
                <ThemePicker class="q-ml-sm" />
                <q-btn flat round dense class="q-ml-sm" icon="settings" aria-label="Configurações" @click="configOpen = true">
                    <q-tooltip>Configurações</q-tooltip>
                </q-btn>
                <q-btn flat round dense class="q-ml-sm header-danger" icon="logout" aria-label="Sair" @click="logout">
                    <q-tooltip>Sair</q-tooltip>
                </q-btn>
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

                <q-item v-if="auth.can('users.index')" clickable :to="{ name: 'users' }">
                    <q-item-section avatar>
                        <q-icon name="group" />
                    </q-item-section>
                    <q-item-section>Usuários</q-item-section>
                </q-item>

                <q-item v-if="auth.user?.is_admin" clickable :to="{ name: 'roles' }">
                    <q-item-section avatar>
                        <q-icon name="admin_panel_settings" />
                    </q-item-section>
                    <q-item-section>Permissões</q-item-section>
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
