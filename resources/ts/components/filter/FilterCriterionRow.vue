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
    <div class="row no-wrap items-start">
        <div class="col row q-col-gutter-sm">
        <q-select
            :model-value="criterion.field"
            :options="fields"
            option-value="name"
            option-label="label"
            emit-value
            map-options
            dense
            filled
            label="Campo"
            class="col-12 col-sm-4 col-md-3"
            @update:model-value="onField"
        />
        <q-select
            :model-value="criterion.operator"
            :options="operators"
            emit-value
            map-options
            dense
            filled
            label="Operador"
            class="col-12 col-sm-4 col-md-3"
            @update:model-value="onOperator"
        />

        <div class="col-12 col-sm-4 col-md-6">
            <template v-if="kind === 'single'">
                <q-select
                    v-if="type === 'boolean'"
                    v-model="criterion.value"
                    :options="[{ label: 'Sim', value: true }, { label: 'Não', value: false }]"
                    emit-value
                    map-options
                    dense
                    filled
                    label="Valor"
                />
                <q-input
                    v-else-if="type === 'number'"
                    v-model.number="criterion.value"
                    type="number"
                    dense
                    filled
                    label="Valor"
                />
                <q-input
                    v-else
                    v-model="criterion.value"
                    :type="inputType"
                    dense
                    filled
                    label="Valor"
                    stack-label
                    :hint="isContains ? 'Use ?? onde pode haver qualquer texto' : undefined"
                />
            </template>

            <div v-else-if="kind === 'pair'" class="row q-col-gutter-sm">
                <q-input v-model="pair[0]" :type="inputType" dense filled label="De" stack-label class="col-12 col-md" />
                <q-input v-model="pair[1]" :type="inputType" dense filled label="Até" stack-label class="col-12 col-md" />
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
                filled
                label="Valores"
                hint="Digite e tecle Enter para adicionar"
                @update:model-value="onList"
            />
        </div>
        </div>

        <q-btn flat round dense icon="close" class="q-ml-xs" aria-label="Remover critério" @click="emit('remove')" />
    </div>
</template>
