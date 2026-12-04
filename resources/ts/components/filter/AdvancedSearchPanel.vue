<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { isAxiosError } from 'axios';
import { Dialog, Notify } from 'quasar';
import { useSavedFilters, type SavedFilter } from '../../composables/useSavedFilters';
import FilterGroupEditor from './FilterGroupEditor.vue';
import { cleanFilter, cloneFilter, type FilterField, type FilterGroup } from './types';

// Visual builder of a nested "where" clause for any resource: `fields` come from
// the resource, `resource` scopes the filters the user can save and reload.
const props = defineProps<{ resource: string; fields: FilterField[] }>();
const model = defineModel<FilterGroup>({ required: true });

const { filters, load, save, remove } = useSavedFilters(props.resource);
const selected = ref<SavedFilter | null>(null);

// The model was replaced by something other than the selected saved filter (e.g. cleared).
watch(
    () => model.value.id,
    (id) => {
        if (selected.value && selected.value.definition.id !== id) selected.value = null;
    },
);

function fail(e: unknown, fallback: string) {
    const message = isAxiosError(e) && e.response?.status === 422 ? e.response.data.message : fallback;
    Notify.create({ type: 'negative', message });
}

function pick(filter: SavedFilter | null) {
    if (filter) model.value = cloneFilter(filter.definition);
}

function saveCurrent() {
    const definition = cleanFilter(model.value);
    if (!definition) {
        Notify.create({ type: 'warning', message: 'Preencha ao menos um critério para salvar.' });
        return;
    }

    Dialog.create({
        title: 'Salvar filtro',
        message: 'Usar o nome de um filtro existente o substitui.',
        prompt: { model: selected.value?.name ?? '', type: 'text', isValid: (v: string) => !!v.trim() && v.length <= 100 },
        cancel: { flat: true, label: 'Cancelar' },
        ok: { label: 'Salvar' },
        persistent: true,
    }).onOk(async (name: string) => {
        try {
            selected.value = (await save(name.trim(), definition)) ?? null;
            Notify.create({ type: 'positive', message: 'Filtro salvo.' });
        } catch (e) {
            fail(e, 'Não foi possível salvar o filtro.');
        }
    });
}

function removeSelected() {
    const filter = selected.value;
    if (!filter) return;

    Dialog.create({
        title: 'Excluir filtro salvo',
        message: `Deseja excluir o filtro "${filter.name}"?`,
        cancel: { flat: true, label: 'Cancelar' },
        ok: { color: 'negative', label: 'Excluir' },
        persistent: true,
    }).onOk(async () => {
        try {
            await remove(filter);
            selected.value = null;
        } catch (e) {
            fail(e, 'Não foi possível excluir o filtro.');
        }
    });
}

onMounted(() => load().catch((e) => fail(e, 'Não foi possível carregar os filtros salvos.')));
</script>

<template>
    <div>
        <div class="row items-center q-gutter-sm q-mb-md">
            <q-select
                v-model="selected"
                :options="filters"
                option-label="name"
                option-value="id"
                dense
                filled
                clearable
                label="Filtros salvos"
                class="col-12 col-sm-auto"
                style="min-width: 280px"
                @update:model-value="pick"
            />
            <q-btn flat no-caps icon="save" label="Salvar filtro" @click="saveCurrent" />
            <q-btn
                v-if="selected"
                flat
                round
                dense
                color="negative"
                icon="delete"
                aria-label="Excluir filtro salvo"
                @click="removeSelected"
            />
        </div>

        <FilterGroupEditor :group="model" :fields="fields" />
    </div>
</template>
