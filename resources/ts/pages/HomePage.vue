<script setup lang="ts">
import { auth } from '../stores/auth';
</script>

<!-- Starting point: replace it with the project's own home page. -->
<template>
    <q-page padding>
        <div class="text-h5">Olá, {{ auth.user?.name }}</div>
        <div class="text-body1 text-grey">Escolha uma opção no menu para começar.</div>
    </q-page>
</template>
