<script setup lang="ts">
import { onUnmounted, reactive, watch } from 'vue';
import { Notify } from 'quasar';
import { useSubmit } from '../../composables/useSubmit';
import {
    applySettings,
    defaultSettings,
    fontFamilies,
    fontSizes,
    saveSettings,
    textCases,
    userSettings,
    type Settings,
} from '../../settings';
import ThemeOptions from './ThemeOptions.vue';

const emit = defineEmits<{ close: [] }>();

const saved = userSettings();
const form = reactive<Settings>({ ...saved });

const options = <T extends string>(map: Record<T, string | { label: string }>) =>
    (Object.keys(map) as T[]).map((value) => {
        const entry = map[value];
        return { value, label: typeof entry === 'string' ? entry : entry.label };
    });

// Back to the defaults (previewed now, persisted on save).
const reset = () => Object.assign(form, defaultSettings);

// Live preview; discarded unless saved.
watch(form, () => applySettings(form), { deep: true });

const { loading, submit } = useSubmit(async () => {
    await saveSettings({ ...form });
    Notify.create({ type: 'positive', message: 'Configurações salvas.' });
    emit('close');
});

// Closing by any route (cancel, Esc, backdrop) drops an unsaved preview.
onUnmounted(() => applySettings(userSettings()));
</script>

<template>
    <q-card style="width: 600px; max-width: 95vw">
        <q-form @submit.prevent="submit">
            <q-card-section class="row items-center q-pb-none">
                <div class="text-h6">Configurações</div>
                <q-space />
                <q-btn flat round dense icon="close" aria-label="Fechar" @click="emit('close')" />
            </q-card-section>

            <q-card-section class="q-gutter-y-md">
                <div class="text-subtitle2 text-grey">Tema</div>
                <ThemeOptions v-model="form.theme" />

                <div class="text-subtitle2 text-grey q-pt-sm">Fonte</div>
                <q-select
                    v-model="form.font_family"
                    :options="options(fontFamilies)"
                    label="Família de fonte"
                    emit-value
                    map-options
                />
                <div>
                    <div class="text-caption text-grey q-mb-xs">Caixa de texto</div>
                    <q-btn-toggle
                        v-model="form.text_case"
                        :options="options(textCases)"
                        spread
                        no-caps
                        unelevated
                        toggle-color="primary"
                        :class="['config-toggle', { 'config-toggle--vertical': $q.screen.lt.sm }]"
                    />
                </div>
                <div>
                    <div class="text-caption text-grey q-mb-xs">Tamanho de texto</div>
                    <q-btn-toggle
                        v-model="form.font_size"
                        :options="options(fontSizes)"
                        spread
                        no-caps
                        unelevated
                        toggle-color="primary"
                        :class="['config-toggle', { 'config-toggle--vertical': $q.screen.lt.sm }]"
                    />
                </div>

                <div class="text-subtitle2 text-grey q-pt-sm">Desempenho</div>
                <q-item tag="label" class="q-px-none">
                    <q-item-section>
                        <q-item-label>Efeitos reduzidos</q-item-label>
                        <q-item-label caption>
                            Desliga desfoque, transições e animações. Ajuda em computadores mais lentos.
                        </q-item-label>
                    </q-item-section>
                    <q-item-section side>
                        <q-toggle v-model="form.reduced_effects" aria-label="Efeitos reduzidos" />
                    </q-item-section>
                </q-item>
            </q-card-section>

            <q-card-actions class="q-px-md q-pb-md">
                <q-btn flat no-caps icon="restart_alt" label="Restaurar padrão" @click="reset" />
                <q-space />
                <q-btn flat label="Cancelar" @click="emit('close')" />
                <q-btn type="submit" color="primary" label="Salvar" :loading="loading" />
            </q-card-actions>
        </q-form>
    </q-card>
</template>

<style scoped>
.config-toggle {
    border: 1px solid rgba(128, 128, 128, 0.4);
}

.config-toggle--vertical {
    flex-direction: column;
    align-items: stretch;
}
</style>
