<template>
    <q-layout view="hHh lpR fFf">
        <q-header elevated>
            <q-toolbar>
                <q-toolbar-title>Laravel + Quasar</q-toolbar-title>
                <q-btn flat round dense icon="dark_mode" @click="$q.dark.toggle()" />
            </q-toolbar>
        </q-header>

        <q-page-container>
            <router-view />
        </q-page-container>
    </q-layout>
</template>
