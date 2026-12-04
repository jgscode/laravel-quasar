<script setup>
import { useRouter } from 'vue-router';
import { auth } from '../stores/auth';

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
                <q-btn flat round dense icon="dark_mode" @click="$q.dark.toggle()" />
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
