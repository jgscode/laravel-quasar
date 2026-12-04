<script setup lang="ts">
import { MAX_DEPTH, newCriterion, newGroup, type FilterField, type FilterGroup } from './types';
import FilterCriterionRow from './FilterCriterionRow.vue';

const props = withDefaults(defineProps<{ group: FilterGroup; fields: FilterField[]; depth?: number }>(), { depth: 1 });
const emit = defineEmits<{ remove: [] }>();

const conjunctions = [
    { label: 'E', value: 'and' },
    { label: 'OU', value: 'or' },
];

function addCriterion() {
    props.group.children.push(newCriterion(props.fields[0]));
}

function addGroup() {
    props.group.children.push(newGroup([newCriterion(props.fields[0])]));
}
</script>

<template>
    <div class="filter-group q-pa-sm" :class="{ 'filter-group--nested': depth > 1 }">
        <div v-if="depth > 1" class="row items-center q-mb-sm">
            <span class="text-caption text-grey-7">Grupo</span>
            <q-space />
            <q-btn flat round dense size="sm" icon="close" aria-label="Remover grupo" @click="emit('remove')" />
        </div>

        <div v-if="!group.children.length" class="text-caption text-grey-7 q-mb-sm">Nenhum critério.</div>

        <div v-for="(node, i) in group.children" :key="node.id" class="filter-group__node q-mb-sm">
            <div class="filter-group__conjunction">
                <span v-if="i === 0" class="text-caption text-grey-7">Onde</span>
                <q-btn-toggle
                    v-else
                    v-model="node.conjunction"
                    :options="conjunctions"
                    unelevated
                    no-caps
                    toggle-color="primary"
                    class="filter-group__toggle"
                    :spread="$q.screen.lt.sm"
                    aria-label="Conjunção"
                />
            </div>
            <div class="col">
                <FilterGroupEditor
                    v-if="node.type === 'group'"
                    :group="node"
                    :fields="fields"
                    :depth="depth + 1"
                    @remove="group.children.splice(i, 1)"
                />
                <FilterCriterionRow v-else :criterion="node" :fields="fields" @remove="group.children.splice(i, 1)" />
            </div>
        </div>

        <div class="q-gutter-sm">
            <q-btn flat dense no-caps color="primary" icon="add" label="Critério" @click="addCriterion" />
            <q-btn v-if="depth < MAX_DEPTH" flat dense no-caps color="primary" icon="add" label="Grupo" @click="addGroup" />
        </div>
    </div>
</template>

<style lang="scss" scoped>
.filter-group__node {
    display: flex;
    align-items: flex-start;
    min-width: 0;

    > .col {
        min-width: 0;
    }
}

.filter-group--nested {
    border: 1px solid var(--q-primary);
    border-left-width: 3px;
    border-radius: 4px;
    background: color-mix(in srgb, var(--q-primary) 4%, transparent);
}

.filter-group__conjunction {
    width: 112px;
    flex: none;
    padding-top: 2px;
    padding-right: 8px;
}

// Touch-sized targets (>= 40px) for the E|OU switch.
.filter-group__toggle {
    border: 1px solid var(--q-primary);

    :deep(.q-btn) {
        min-height: 40px;
        min-width: 52px;
        font-weight: 600;
    }
}

// Narrow screens: the conjunction sits above its row instead of beside it.
@media (max-width: 599px) {
    .filter-group__node {
        flex-direction: column;
        align-items: stretch;
    }

    .filter-group__conjunction {
        width: auto;
        padding: 0;
        margin-bottom: 8px;
    }
}
</style>
