<script setup lang="ts">
import { ref } from 'vue';
import { Notify } from 'quasar';
import { auth } from '../../stores/auth';
import { saveSettings, userSettings } from '../../settings';
import { applyTheme, cacheTheme, type ThemeChoice } from '../../themes';
import ThemeOptions from './ThemeOptions.vue';

const selected = ref<ThemeChoice>(userSettings().theme);

// Signed in: saved to the account. Signed out (login page): remembered on this browser only.
async function pick(choice: ThemeChoice) {
    selected.value = choice;
    applyTheme(choice);
    if (!auth.user) return cacheTheme(choice);
    try {
        await saveSettings({ ...userSettings(), theme: choice });
    } catch {
        Notify.create({ type: 'negative', message: 'Não foi possível salvar o tema.' });
    }
}
</script>

<template>
    <q-btn flat round dense icon="palette" aria-label="Tema">
        <q-tooltip>Tema</q-tooltip>
        <q-menu>
            <div class="q-pa-sm" style="width: 340px; max-width: 90vw">
                <ThemeOptions :model-value="selected" @update:model-value="pick" />
            </div>
        </q-menu>
    </q-btn>
</template>
