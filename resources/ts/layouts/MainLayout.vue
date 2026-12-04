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
                <span class="q-mr-sm gt-xs">{{ auth.user?.name }}</span>
                <q-btn flat round dense :icon="$q.dark.isActive ? 'light_mode' : 'dark_mode'" @click="toggleDark" />
                <q-btn flat round dense icon="logout" @click="logout">
                    <q-tooltip>Sair</q-tooltip>
                </q-btn>
            </q-toolbar>
        </q-header>

        <q-page-container>
            <router-view />
        </q-page-container>
    </q-layout>
</template>
