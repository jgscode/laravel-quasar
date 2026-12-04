<script setup lang="ts">
import { useRouter } from 'vue-router';
import { auth } from '../stores/auth';
import { toggleDark } from '../theme';

const router = useRouter();

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <q-layout view="hHh lpR fFf">
        <q-header elevated>
            <q-toolbar>
                <q-toolbar-title>Laravel + Quasar</q-toolbar-title>
                <q-btn flat round dense :icon="$q.dark.isActive ? 'light_mode' : 'dark_mode'" @click="toggleDark" />
                <q-btn flat no-caps icon="account_circle" label="Conta" class="q-ml-sm">
                    <q-menu>
                        <q-list style="min-width: 220px">
                            <q-item>
                                <q-item-section>
                                    <q-item-label>{{ auth.user?.name }}</q-item-label>
                                    <q-item-label caption>{{ auth.user?.email }}</q-item-label>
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
            </q-toolbar>
        </q-header>

        <q-page-container>
            <router-view />
        </q-page-container>
    </q-layout>
</template>
