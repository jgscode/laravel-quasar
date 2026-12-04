<script setup lang="ts">
import { ref } from 'vue';
import { useQuasar } from 'quasar';

const $q = useQuasar();
const loading = ref(false);
const result = ref<unknown>(null);

async function ping() {
    loading.value = true;
    try {
        const { data } = await window.axios.get('/api/ping');
        result.value = data;
        $q.notify({ type: 'positive', message: 'API respondeu com sucesso' });
    } catch (e) {
        $q.notify({ type: 'negative', message: 'Falha ao chamar a API' });
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <q-page padding class="flex flex-center column q-gutter-md">
        <div class="text-h5">Laravel 13 + Quasar 2.36</div>
        <q-btn color="primary" label="Testar API" :loading="loading" @click="ping" />
        <pre v-if="result">{{ result }}</pre>
    </q-page>
</template>
