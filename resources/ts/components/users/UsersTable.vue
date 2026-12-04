<script setup lang="ts">
import { computed, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue';
import axios, { isAxiosError } from 'axios';
import { debounce, Dialog, Notify, type QTable, type QTableColumn } from 'quasar';
import { auth, type User } from '../../stores/auth';
import { saveColumns, savedColumns } from '../../settings';
import UserFormDialog from './UserFormDialog.vue';
import AdvancedSearchPanel from '../filter/AdvancedSearchPanel.vue';
import { cleanFilter, cloneFilter, newGroup, type FilterField, type FilterGroup } from '../filter/types';

// Rows kept in memory around the visible range, and the wait before fetching.
const GAP = 10;
const FETCH_DEBOUNCE_MS = 400;
const INITIAL_VISIBLE = { from: 0, to: 20 };

interface Range {
    from: number;
    to: number;
}

interface Pagination {
    sortBy: string;
    descending: boolean;
    page: number;
    rowsPerPage: number;
    rowsNumber?: number;
}

const columns: QTableColumn<User>[] = [
    { name: 'id', label: 'ID', field: 'id', align: 'left', sortable: true, style: 'width: 0', headerStyle: 'width: 0' },
    { name: 'name', label: 'Nome', field: 'name', align: 'left', sortable: true },
    { name: 'email', label: 'E-mail', field: 'email', align: 'left', sortable: true, classes: 'no-case' },
    { name: 'is_admin', label: 'Admin', field: 'is_admin', align: 'left', sortable: true },
    { name: 'roles', label: 'Cargos', field: 'roles', align: 'left' },
    { name: 'created_at', label: 'Criado em', field: 'created_at', align: 'left', sortable: true },
    { name: 'updated_at', label: 'Atualizado em', field: 'updated_at', align: 'left', sortable: true },
    { name: 'actions', label: '', field: 'id', align: 'right', classes: 'sticky-col', headerClasses: 'sticky-col', style: 'width: 0', headerStyle: 'width: 0', required: true },
];

const filterFields: FilterField[] = [
    { name: 'id', label: 'ID', type: 'number' },
    { name: 'name', label: 'Nome', type: 'text' },
    { name: 'email', label: 'E-mail', type: 'text' },
    { name: 'is_admin', label: 'Admin', type: 'boolean' },
    { name: 'created_at', label: 'Criado em', type: 'date' },
    { name: 'updated_at', label: 'Atualizado em', type: 'date' },
];

const toggleable = columns.filter((c) => !c.required);
const visibleColumns = ref(
    toggleable.map((c) => c.name).filter((name) => savedColumns('users')?.includes(name) ?? true),
);
watch(visibleColumns, (cols) => void saveColumns('users', cols).catch(() => undefined));

const table = useTemplateRef<QTable>('table');
const search = ref('');
const loading = ref(false);
const total = ref(0);
// Every registered user, regardless of search and filter.
const overall = ref(0);
// Only the window around the visible rows lives here, keyed by absolute row index.
const loaded = shallowRef(new Map<number, User>());
const pagination = ref<Pagination>({ sortBy: 'name', descending: false, page: 1, rowsPerPage: 0, rowsNumber: 0 });

// `filter` is the applied advanced filter; `draft` is what the dialog is editing.
const filter = ref<FilterGroup | null>(null);
const draft = ref<FilterGroup>(newGroup());
const filterOpen = ref(false);

const formOpen = ref(false);
const editing = ref<User | null>(null);

let visible: Range = { ...INITIAL_VISIBLE };
let requestSeq = 0;

// Rows not loaded yet are placeholders (negative id) rendered as skeletons.
const rows = computed(() =>
    Array.from({ length: total.value }, (_, i) => loaded.value.get(i) ?? ({ id: -(i + 1) } as User)),
);

async function fetchWindow({ from, to }: Range) {
    const seq = ++requestSeq;
    const offset = Math.max(0, from - GAP);
    loading.value = true;
    try {
        const { data } = await axios.get<{ data: User[]; total: number; overall: number }>('/api/users', {
            params: {
                search: search.value || undefined,
                filter: filter.value ? JSON.stringify(filter.value) : undefined,
                sort_by: pagination.value.sortBy,
                descending: pagination.value.descending ? 1 : 0,
                offset,
                limit: Math.min(200, to + GAP - offset + 1),
            },
        });
        if (seq !== requestSeq) return; // superseded by a newer request
        total.value = pagination.value.rowsNumber = data.total;
        overall.value = data.overall;
        loaded.value = new Map(data.data.map((user, i) => [offset + i, user]));
    } catch {
        if (seq === requestSeq) Notify.create({ type: 'negative', message: 'Não foi possível carregar os usuários.' });
    } finally {
        if (seq === requestSeq) loading.value = false;
    }
}

const scheduleFetch = debounce(() => fetchWindow(visible), FETCH_DEBOUNCE_MS);

function onVirtualScroll({ from, to }: Range) {
    visible = { from, to };
    let missing = false;
    for (let i = from; i <= to && !missing; i++) missing = !loaded.value.has(i);
    if (missing) scheduleFetch();
    else scheduleFetch.cancel();
}

// Search/sort changed: the old window is meaningless, start again from the top.
function restart() {
    scheduleFetch.cancel();
    visible = { ...INITIAL_VISIBLE };
    table.value?.scrollTo(0);
    fetchWindow(visible);
}

function onRequest({ pagination: next }: { pagination: Pagination }) {
    pagination.value.sortBy = next.sortBy;
    pagination.value.descending = next.descending;
    restart();
}

function openFilter() {
    draft.value = filter.value ? cloneFilter(filter.value) : newGroup();
    filterOpen.value = true;
}

function applyFilter() {
    filter.value = cleanFilter(draft.value);
    filterOpen.value = false;
}

function openForm(user: User | null) {
    editing.value = user;
    formOpen.value = true;
}

function confirmDelete(user: User) {
    Dialog.create({
        title: 'Excluir usuário',
        message: `Deseja excluir ${user.name}? Esta ação não pode ser desfeita.`,
        cancel: { flat: true, label: 'Cancelar' },
        ok: { color: 'negative', label: 'Excluir' },
        persistent: true,
    }).onOk(async () => {
        try {
            await axios.delete(`/api/users/${user.id}`);
            Notify.create({ type: 'positive', message: 'Usuário excluído.' });
            fetchWindow(visible);
        } catch (e) {
            const message = isAxiosError(e) ? e.response?.data?.errors?.user?.[0] : undefined;
            Notify.create({ type: 'negative', message: message ?? 'Não foi possível excluir o usuário.' });
        }
    });
}

function formatDate(iso: string | undefined): string {
    return iso ? new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' }) : '';
}

watch([search, filter], restart);
onMounted(() => fetchWindow(visible));
</script>

<template>
    <div class="users-table">
        <q-table
            ref="table"
            class="absolute-full users-table__table"
            flat
            square
            separator="none"
            title="Usuários"
            row-key="id"
            binary-state-sort
            virtual-scroll
            :virtual-scroll-item-size="48"
            :virtual-scroll-sticky-size-start="48"
            :rows="rows"
            :columns="columns"
            :visible-columns="visibleColumns"
            :loading="loading"
            v-model:pagination="pagination"
            :rows-per-page-options="[0]"
            no-data-label="Nenhum usuário encontrado"
            @virtual-scroll="onVirtualScroll"
            @request="onRequest"
        >
            <template #bottom>
                <div class="text-caption" role="status">
                    {{ total.toLocaleString('pt-BR') }} {{ total === 1 ? 'registro encontrado' : 'registros encontrados' }}
                    de {{ overall.toLocaleString('pt-BR') }}
                </div>
            </template>

            <template #top-right>
                <q-btn v-if="auth.can('users.store')" color="primary" icon="add" label="Novo" no-caps @click="openForm(null)" />
                <q-input
                    v-model="search"
                    dense
                    debounce="400"
                    placeholder="Localizar"
                    style="min-width: 260px"
                    class="q-mx-md"
                >
                    <template #prepend><q-icon name="search" /></template>
                    <template #append>
                        <q-icon name="info" aria-label="Campos da busca">
                            <q-tooltip>
                                <div class="text-weight-bold">Busca em</div>
                                <div>ID, Nome e E-mail</div>

                                <div class="text-weight-bold q-mt-sm">Dica</div>
                                <div>Use ?? onde pode haver qualquer texto.</div>
                                <div>Ex.: <b>ana??</b> começa com "ana"</div>
                                <div>Ex.: <b>??silva</b> termina com "silva"</div>
                                <div>Ex.: <b>ana??silva</b> começa com "ana" e termina com "silva"</div>
                                <div class="q-mt-sm"><b>??</b> significa "Qualquer coisa"</div>
                            </q-tooltip>
                        </q-icon>
                    </template>
                </q-input>
                <q-btn
                    :outline="!filter"
                    :unelevated="!!filter"
                    dense
                    no-caps
                    color="primary"
                    icon="filter_alt"
                    aria-label="Filtro"
                    @click="openFilter"
                >
                    <q-tooltip>Filtro</q-tooltip>
                </q-btn>
            </template>

            <template #header-cell-actions="props">
                <q-th :props="props">
                    <q-btn
                        flat
                        round
                        dense
                        icon="visibility"
                        :color="visibleColumns.length < toggleable.length ? 'warning' : undefined"
                        aria-label="Colunas visíveis"
                    >
                        <q-tooltip>Colunas visíveis</q-tooltip>
                        <q-menu>
                            <q-list style="min-width: 200px">
                                <q-item v-for="col in toggleable" :key="col.name" tag="label" v-ripple>
                                    <q-item-section side>
                                        <q-checkbox v-model="visibleColumns" :val="col.name" dense />
                                    </q-item-section>
                                    <q-item-section>{{ col.label }}</q-item-section>
                                </q-item>
                            </q-list>
                        </q-menu>
                    </q-btn>
                </q-th>
            </template>

            <template #body-cell="cell">
                <q-td :props="cell">
                    <q-skeleton v-if="cell.row.id < 0" type="text" :width="['id', 'actions'].includes(cell.col.name) ? '24px' : '70%'" />
                    <template v-else-if="cell.col.name === 'is_admin'">
                        <q-icon v-if="cell.row.is_admin" name="check" color="positive" size="sm" aria-label="Sim" />
                        <q-icon v-else name="close" color="grey" size="sm" aria-label="Não" />
                    </template>
                    <template v-else-if="cell.col.name === 'roles'">
                        <q-badge v-for="role in cell.row.roles" :key="role.id" outline color="primary" class="q-mr-xs">
                            {{ role.name }}
                        </q-badge>
                    </template>
                    <template v-else-if="['created_at', 'updated_at'].includes(cell.col.name)">{{ formatDate(cell.row[cell.col.name as 'created_at' | 'updated_at']) }}</template>
                    <q-btn
                        v-else-if="cell.col.name === 'actions'"
                        v-show="auth.can('users.update') || auth.can('users.destroy')"
                        flat
                        round
                        dense
                        icon="more_horiz"
                    >
                        <q-menu auto-close>
                            <q-list class="q-py-md" style="min-width: 160px">
                                <q-item v-if="auth.can('users.update')" clickable @click="openForm(cell.row)">
                                    <q-item-section avatar><q-icon name="edit" /></q-item-section>
                                    <q-item-section>Editar</q-item-section>
                                </q-item>
                                <q-item
                                    v-if="auth.can('users.destroy')"
                                    clickable
                                    class="text-negative"
                                    :disable="cell.row.id === auth.user?.id"
                                    @click="confirmDelete(cell.row)"
                                >
                                    <q-item-section avatar><q-icon name="delete" /></q-item-section>
                                    <q-item-section>Excluir</q-item-section>
                                </q-item>
                            </q-list>
                        </q-menu>
                    </q-btn>
                    <template v-else>{{ cell.value }}</template>
                </q-td>
            </template>
        </q-table>

        <q-dialog v-model="filterOpen" :maximized="$q.screen.lt.sm">
            <q-card style="width: 1000px; max-width: 100vw">
                <q-card-section>
                    <div class="text-h6">Filtro avançado</div>
                </q-card-section>

                <q-card-section class="scroll" :style="{ maxHeight: $q.screen.lt.sm ? 'calc(100vh - 150px)' : '65vh' }">
                    <AdvancedSearchPanel v-model="draft" resource="users" :fields="filterFields" />
                </q-card-section>

                <q-card-actions class="q-px-md q-pb-md">
                    <q-btn flat no-caps label="Limpar" @click="draft = newGroup()" />
                    <q-space />
                    <q-btn flat no-caps label="Cancelar" v-close-popup />
                    <q-btn color="primary" no-caps label="Aplicar" @click="applyFilter" />
                </q-card-actions>
            </q-card>
        </q-dialog>

        <UserFormDialog v-model="formOpen" :user="editing" @saved="fetchWindow(visible)" />
    </div>
</template>

<style lang="scss" scoped>
.users-table__table {
    // Row colours come from the active theme (resources/scss/_themes.scss).
    --row-odd: var(--t-row-odd);
    --row-even: var(--t-row-even);
    --row-head: var(--t-row-head);

    background: var(--row-odd);

    // Sticky header (and sticky last column) over the virtual-scroll viewport.
    :deep(thead tr th) {
        position: sticky;
        z-index: 1;
        background: var(--row-head);
        // Frosted glass: rows blur as they scroll underneath the header.
        backdrop-filter: blur(8px) saturate(1.4);
    }

    :deep(thead tr:first-child th) {
        top: 0;
    }

    &.q-table--loading :deep(thead tr:last-child th) {
        top: 48px;
    }

    :deep(tbody tr:nth-of-type(odd)) {
        --row-bg: var(--row-odd);
        background: var(--row-bg);
    }

    :deep(tbody tr:nth-of-type(even)) {
        --row-bg: var(--row-even);
        background: var(--row-bg);
    }

    // Sticky cell: its row colour, translucent, with the same frosted glass as the header.
    :deep(tbody .sticky-col) {
        position: sticky;
        right: 0;
        z-index: 1;
        background: color-mix(in srgb, var(--row-bg) 60%, transparent);
        backdrop-filter: blur(8px) saturate(1.4);
    }

    :deep(thead tr th.sticky-col) {
        position: sticky;
        right: 0;
        z-index: 2;
    }
}

</style>
