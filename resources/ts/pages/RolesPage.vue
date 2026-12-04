<script setup lang="ts">
import PermissionsPanel from '../components/permissions/PermissionsPanel.vue';
</script>

<template>
    <q-page padding>
        <div style="width: 100%; max-width: 1200px; margin: 0 auto">
            <div class="text-h5">Cargos e permissões</div>
            <div class="text-caption text-grey q-mb-md">
                Cada cargo reúne permissões; quem tem o cargo pode fazer o que ele permite. Administradores não precisam de cargo.
            </div>
            <PermissionsPanel />
        </div>
    </q-page>
</template>
