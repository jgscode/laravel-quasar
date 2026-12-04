<script setup lang="ts">
import { computed } from 'vue';
import { emptyValue, operatorsFor, valueKind, type FilterCriterion, type FilterField, type Operator } from './types';

const props = defineProps<{ criterion: FilterCriterion; fields: FilterField[] }>();
const emit = defineEmits<{ remove: [] }>();

const field = computed(() => props.fields.find((f) => f.name === props.criterion.field));
const type = computed(() => field.value?.type ?? 'text');
const operators = computed(() => operatorsFor(type.value));
const kind = computed(() => valueKind(props.criterion.operator));
const inputType = computed(() => (type.value === 'number' ? 'number' : type.value === 'date' ? 'date' : 'text'));
const isContains = computed(() => ['like', 'not_like'].includes(props.criterion.operator));
const pair = computed(() => props.criterion.value as string[]);

function onField(name: string) {
    const c = props.criterion;
    c.field = name;
    if (!operatorsFor(type.value).some((o) => o.value === c.operator)) c.operator = 'eq';
    c.value = emptyValue(c.operator, type.value);
}

function onOperator(op: Operator) {
    const c = props.criterion;
    if (valueKind(op) !== valueKind(c.operator)) c.value = emptyValue(op, type.value);
    c.operator = op;
}

function onList(values: unknown[]) {
    props.criterion.value = type.value === 'number' ? values.map(Number).filter((n) => !Number.isNaN(n)) : values;
}
</script>

<template>
    <div class="row no-wrap items-start q-gutter-x-sm">
        <q-select
            :model-value="criterion.field"
            :options="fields"
            option-value="name"
            option-label="label"
            emit-value
            map-options
            dense
            outlined
            label="Campo"
            style="width: 180px"
            @update:model-value="onField"
        />
        <q-select
            :model-value="criterion.operator"
            :options="operators"
            emit-value
            map-options
            dense
            outlined
            label="Operador"
            style="width: 200px"
            @update:model-value="onOperator"
        />

        <div class="col">
            <template v-if="kind === 'single'">
                <q-select
                    v-if="type === 'boolean'"
                    v-model="criterion.value"
                    :options="[{ label: 'Sim', value: true }, { label: 'Não', value: false }]"
                    emit-value
                    map-options
                    dense
                    outlined
                    label="Valor"
                />
                <q-input
                    v-else-if="type === 'number'"
                    v-model.number="criterion.value"
                    type="number"
                    dense
                    outlined
                    label="Valor"
                />
                <q-input
                    v-else
                    v-model="criterion.value"
                    :type="inputType"
                    dense
                    outlined
                    label="Valor"
                    stack-label
                    :hint="isContains ? 'Use ?? onde pode haver qualquer texto' : undefined"
                />
            </template>

            <div v-else-if="kind === 'pair'" class="row no-wrap q-gutter-x-sm">
                <q-input v-model="pair[0]" :type="inputType" dense outlined label="De" stack-label class="col" />
                <q-input v-model="pair[1]" :type="inputType" dense outlined label="Até" stack-label class="col" />
            </div>

            <q-select
                v-else-if="kind === 'list'"
                :model-value="criterion.value as unknown[]"
                multiple
                use-input
                use-chips
                new-value-mode="add-unique"
                hide-dropdown-icon
                dense
                outlined
                label="Valores"
                hint="Digite e tecle Enter para adicionar"
                @update:model-value="onList"
            />
        </div>

        <q-btn flat round dense icon="close" aria-label="Remover critério" @click="emit('remove')" />
    </div>
</template>
