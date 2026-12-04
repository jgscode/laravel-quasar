<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { Dialog, Notify, type QTableColumn } from 'quasar';
import { auth, type User } from '../stores/auth';
import UserFormDialog from '../components/users/UserFormDialog.vue';

interface Paginated<T> {
    data: T[];
    total: number;
}

interface Pagination {
    sortBy: string;
    descending: boolean;
    page: number;
    rowsPerPage: number;
    rowsNumber?: number;
}

const columns: QTableColumn<User>[] = [
    { name: 'name', label: 'Nome', field: 'name', align: 'left', sortable: true },
    { name: 'email', label: 'E-mail', field: 'email', align: 'left', sortable: true },
    { name: 'is_admin', label: 'Perfil', field: 'is_admin', align: 'left', sortable: true },
    { name: 'created_at', label: 'Criado em', field: 'created_at', align: 'left', sortable: true },
    { name: 'actions', label: '', field: 'id', align: 'right' },
];

const rows = ref<User[]>([]);
const loading = ref(false);
const search = ref('');
const pagination = ref<Pagination>({ sortBy: 'name', descending: false, page: 1, rowsPerPage: 15, rowsNumber: 0 });

const formOpen = ref(false);
const editing = ref<User | null>(null);

async function load(next: Pagination = pagination.value) {
    loading.value = true;
    try {
        const { data } = await window.axios.get<Paginated<User>>('/api/users', {
            params: {
                page: next.page,
                per_page: next.rowsPerPage,
                sort_by: next.sortBy,
                descending: next.descending ? 1 : 0,
                search: search.value || undefined,
            },
        });
        rows.value = data.data;
        pagination.value = { ...next, rowsNumber: data.total };
    } finally {
        loading.value = false;
    }
}

function onRequest({ pagination: next }: { pagination: Pagination }) {
    load(next);
}

function openForm(user: User | null) {
    editing.value = user;
    formOpen.value = true;
}

function confirmDelete(user: User) {
    Dialog.create({
        title: 'Excluir usuário',
        message: `Excluir ${user.name} (${user.email})? Esta ação não pode ser desfeita.`,
        cancel: { label: 'Cancelar', flat: true },
        ok: { label: 'Excluir', color: 'negative' },
        persistent: true,
    }).onOk(async () => {
        await window.axios.delete(`/api/users/${user.id}`);
        Notify.create({ type: 'positive', message: 'Usuário excluído' });
        // Step back a page when the last row of the current page was removed.
        const lastPage = rows.value.length === 1 && pagination.value.page > 1;
        load({ ...pagination.value, page: lastPage ? pagination.value.page - 1 : pagination.value.page });
    });
}

function formatDate(iso: string | undefined): string {
    return iso ? new Date(iso).toLocaleDateString('pt-BR') : '';
}

watch(search, () => load({ ...pagination.value, page: 1 }));
onMounted(() => load());
</script>

<template>
    <q-page padding>
        <div class="text-h5 q-mb-md">Usuários</div>

        <q-table
            flat
            bordered
            row-key="id"
            :rows="rows"
            :columns="columns"
            :loading="loading"
            v-model:pagination="pagination"
            :rows-per-page-options="[10, 15, 25, 50]"
            rows-per-page-label="Linhas por página"
            no-data-label="Nenhum usuário encontrado"
            @request="onRequest"
        >
            <template #top>
                <q-input
                    v-model="search"
                    dense
                    debounce="400"
                    placeholder="Buscar por nome ou e-mail"
                    style="min-width: 260px"
                >
                    <template #prepend><q-icon name="search" /></template>
                </q-input>
                <q-space />
                <q-btn color="primary" icon="add" label="Novo usuário" @click="openForm(null)" />
            </template>

            <template #body-cell-is_admin="cell">
                <q-td :props="cell">
                    <q-badge v-if="cell.row.is_admin" color="primary">Administrador</q-badge>
                    <span v-else class="text-grey">Usuário</span>
                </q-td>
            </template>

            <template #body-cell-created_at="cell">
                <q-td :props="cell">{{ formatDate(cell.row.created_at) }}</q-td>
            </template>

            <template #body-cell-actions="cell">
                <q-td :props="cell">
                    <q-btn flat round dense icon="edit" @click="openForm(cell.row)">
                        <q-tooltip>Editar</q-tooltip>
                    </q-btn>
                    <q-btn
                        flat
                        round
                        dense
                        icon="delete"
                        color="negative"
                        :disable="cell.row.id === auth.user?.id"
                        @click="confirmDelete(cell.row)"
                    >
                        <q-tooltip>{{ cell.row.id === auth.user?.id ? 'Você não pode excluir a si mesmo' : 'Excluir' }}</q-tooltip>
                    </q-btn>
                </q-td>
            </template>
        </q-table>

        <UserFormDialog v-model="formOpen" :user="editing" @saved="load()" />
    </q-page>
</template>
