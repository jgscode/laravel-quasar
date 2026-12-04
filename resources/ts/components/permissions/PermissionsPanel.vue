<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { Dialog, Notify } from 'quasar';
import { useSubmit } from '../../composables/useSubmit';

// Roles editor. Despite the name, permissions themselves are read-only here: they come from the
// routes (`php artisan permissions:sync`); what is edited is which ones each role has.

interface Role {
    id: number;
    name: string;
    description: string | null;
    users_count: number;
    permission_ids: number[];
}

interface Permission {
    id: number;
    name: string;
    label: string;
    group: string;
    group_label: string;
}

interface Group {
    key: string;
    label: string;
    items: Permission[];
}

const roles = ref<Role[]>([]);
const permissions = ref<Permission[]>([]);
const loading = ref(true);
const search = ref('');

// `null` nothing open, 'new' a role being created, otherwise the id of the role being edited.
const selectedId = ref<number | 'new' | null>(null);
const draft = reactive({ name: '', description: '', permission_ids: [] as number[] });
// Snapshot of the draft as it was loaded, to know whether there is anything to save.
const original = ref('');

const snapshot = () =>
    JSON.stringify([draft.name, draft.description, [...draft.permission_ids].sort((a, b) => a - b)]);
const dirty = computed(() => selectedId.value !== null && snapshot() !== original.value);

const current = computed(() => roles.value.find((role) => role.id === selectedId.value) ?? null);
const picked = computed(() => new Set(draft.permission_ids));

const byName = (a: Role, b: Role) => a.name.localeCompare(b.name, 'pt-BR', { sensitivity: 'base' });

// Permissions grouped by resource, narrowed by the search box.
const groups = computed<Group[]>(() => {
    const term = search.value.trim().toLowerCase();
    const result: Group[] = [];

    for (const permission of permissions.value) {
        const text = `${permission.label} ${permission.name} ${permission.group_label}`.toLowerCase();
        if (term && !text.includes(term)) continue;

        let group = result.find((g) => g.key === permission.group);
        if (!group) result.push((group = { key: permission.group, label: permission.group_label, items: [] }));
        group.items.push(permission);
    }

    return result;
});

const visible = computed(() => groups.value.flatMap((group) => group.items));

function setPicked(items: Permission[], on: boolean) {
    const ids = new Set(draft.permission_ids);
    for (const { id } of items) on ? ids.add(id) : ids.delete(id);
    draft.permission_ids = [...ids];
}

// true: all ticked, false: none, null: some (the checkbox's "indeterminate" look).
function stateOf(items: Permission[]): boolean | null {
    const count = items.filter((p) => picked.value.has(p.id)).length;
    return count === 0 ? false : count === items.length ? true : null;
}

const { errors, loading: saving, submit } = useSubmit(async () => {
    const payload = {
        name: draft.name,
        description: draft.description.trim() || null,
        permission_ids: draft.permission_ids,
    };
    const { data } =
        selectedId.value === 'new'
            ? await window.axios.post<Role>('/api/roles', payload)
            : await window.axios.put<Role>(`/api/roles/${selectedId.value}`, payload);

    roles.value = [...roles.value.filter((role) => role.id !== data.id), data].sort(byName);
    edit(data);
    Notify.create({ type: 'positive', message: 'Cargo salvo' });
});

function edit(role: Role) {
    selectedId.value = role.id;
    Object.assign(draft, { name: role.name, description: role.description ?? '', permission_ids: [...role.permission_ids] });
    original.value = snapshot();
    errors.value = {};
}

function blank() {
    selectedId.value = 'new';
    Object.assign(draft, { name: '', description: '', permission_ids: [] });
    original.value = snapshot();
    errors.value = {};
}

// Leaving a role with unsaved changes asks first.
function guarded(action: () => void) {
    if (!dirty.value) return action();

    Dialog.create({
        title: 'Descartar alterações?',
        message: 'Há alterações não salvas neste cargo.',
        cancel: { label: 'Continuar editando', flat: true },
        ok: { label: 'Descartar', color: 'negative', flat: true },
        persistent: true,
    }).onOk(action);
}

const open = (role: Role) => guarded(() => edit(role));
const create = () => guarded(blank);
const discard = () => (current.value ? edit(current.value) : blank());

function remove() {
    const role = current.value;
    if (!role) return;

    const users = role.users_count;
    Dialog.create({
        title: 'Excluir cargo',
        message: users
            ? `"${role.name}" será retirado de ${users} ${users === 1 ? 'usuário' : 'usuários'}, que perdem o que ele concedia.`
            : `Excluir o cargo "${role.name}"?`,
        cancel: { label: 'Cancelar', flat: true },
        ok: { label: 'Excluir', color: 'negative', flat: true },
        persistent: true,
    }).onOk(async () => {
        await window.axios.delete(`/api/roles/${role.id}`);
        roles.value = roles.value.filter((r) => r.id !== role.id);
        selectedId.value = null;
        original.value = '';
        Notify.create({ type: 'positive', message: 'Cargo excluído' });
    });
}

const countLabel = (n: number, one: string, many: string) => `${n} ${n === 1 ? one : many}`;

onMounted(async () => {
    try {
        const [roleList, permissionList] = await Promise.all([
            window.axios.get<Role[]>('/api/roles'),
            window.axios.get<Permission[]>('/api/permissions'),
        ]);
        roles.value = roleList.data;
        permissions.value = permissionList.data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="row q-col-gutter-md">
        <!-- Roles -->
        <div class="col-12 col-md-4">
            <q-card>
                <q-card-section class="row items-center q-pb-none">
                    <div class="text-h6">Cargos</div>
                    <q-space />
                    <q-btn color="primary" icon="add" label="Novo cargo" no-caps unelevated @click="create" />
                </q-card-section>

                <q-card-section class="q-px-none relative-position" style="min-height: 80px">
                    <q-inner-loading :showing="loading" />

                    <q-list v-if="roles.length">
                        <q-item
                            v-for="role in roles"
                            :key="role.id"
                            clickable
                            v-ripple
                            :active="selectedId === role.id"
                            active-class="role-item--active"
                            @click="open(role)"
                        >
                            <q-item-section avatar>
                                <q-icon name="badge" />
                            </q-item-section>
                            <q-item-section>
                                <q-item-label>{{ role.name }}</q-item-label>
                                <q-item-label caption>
                                    {{ countLabel(role.permission_ids.length, 'permissão', 'permissões') }}
                                    · {{ countLabel(role.users_count, 'usuário', 'usuários') }}
                                </q-item-label>
                            </q-item-section>
                        </q-item>
                    </q-list>

                    <div v-else-if="!loading" class="text-grey q-pa-md text-center">
                        Nenhum cargo ainda. Crie o primeiro com "Novo cargo".
                    </div>
                </q-card-section>
            </q-card>
        </div>

        <!-- Editor -->
        <div class="col-12 col-md-8">
            <q-card v-if="selectedId === null" class="flex flex-center text-grey q-pa-xl" style="min-height: 280px">
                <div class="text-center">
                    <q-icon name="admin_panel_settings" size="48px" />
                    <div class="q-mt-sm">Selecione um cargo para editar ou crie um novo.</div>
                </div>
            </q-card>

            <q-card v-else>
                <q-form @submit.prevent="submit">
                    <q-card-section class="q-gutter-md">
                        <div class="text-h6">{{ selectedId === 'new' ? 'Novo cargo' : 'Editar cargo' }}</div>

                        <q-input
                            v-model="draft.name"
                            label="Nome do cargo"
                            maxlength="60"
                            autofocus
                            :error="!!errors.name"
                            :error-message="errors.name?.[0]"
                        />
                        <q-input
                            v-model="draft.description"
                            label="Descrição (opcional)"
                            maxlength="255"
                            :error="!!errors.description"
                            :error-message="errors.description?.[0]"
                        />
                    </q-card-section>

                    <q-card-section class="q-pt-none">
                        <div class="row items-center q-gutter-sm q-mb-sm">
                            <div class="text-subtitle1">Permissões</div>
                            <q-badge outline color="primary">
                                {{ draft.permission_ids.length }} de {{ permissions.length }}
                            </q-badge>
                            <q-space />
                            <q-btn flat dense no-caps icon="done_all" label="Marcar todas" :disable="!visible.length" @click="setPicked(visible, true)" />
                            <q-btn flat dense no-caps icon="remove_done" label="Limpar" :disable="!visible.length" @click="setPicked(visible, false)" />
                        </div>

                        <q-input v-model="search" dense clearable placeholder="Filtrar permissões" class="q-mb-md">
                            <template #prepend><q-icon name="search" /></template>
                        </q-input>

                        <div v-if="errors.permission_ids" class="text-negative text-caption q-mb-sm">
                            {{ errors.permission_ids[0] }}
                        </div>

                        <div v-if="!permissions.length && !loading" class="text-grey q-pa-md text-center">
                            Nenhuma permissão cadastrada. Execute
                            <span class="no-case text-weight-medium">php artisan permissions:sync</span>.
                        </div>
                        <div v-else-if="!groups.length" class="text-grey q-pa-md text-center">
                            Nenhuma permissão encontrada para "{{ search }}".
                        </div>

                        <q-card v-for="group in groups" :key="group.key" flat class="permission-group q-mb-md">
                            <q-item class="permission-group__head">
                                <q-item-section side>
                                    <q-checkbox
                                        :model-value="stateOf(group.items)"
                                        :aria-label="`Marcar todas de ${group.label}`"
                                        @update:model-value="(on: boolean | null) => setPicked(group.items, on === true)"
                                    />
                                </q-item-section>
                                <q-item-section>
                                    <q-item-label class="text-weight-medium">{{ group.label }}</q-item-label>
                                </q-item-section>
                                <q-item-section side>
                                    <q-item-label caption>
                                        {{ group.items.filter((p) => picked.has(p.id)).length }}/{{ group.items.length }}
                                    </q-item-label>
                                </q-item-section>
                            </q-item>

                            <q-list>
                                <q-item v-for="permission in group.items" :key="permission.id" tag="label" v-ripple dense>
                                    <q-item-section side>
                                        <q-checkbox
                                            :model-value="picked.has(permission.id)"
                                            @update:model-value="(on: boolean) => setPicked([permission], on)"
                                        />
                                    </q-item-section>
                                    <q-item-section>
                                        <q-item-label>{{ permission.label }}</q-item-label>
                                        <q-item-label caption class="no-case">{{ permission.name }}</q-item-label>
                                    </q-item-section>
                                </q-item>
                            </q-list>
                        </q-card>
                    </q-card-section>

                    <q-card-actions class="q-px-md q-pb-md">
                        <q-btn
                            v-if="selectedId !== 'new'"
                            flat
                            no-caps
                            color="negative"
                            icon="delete"
                            label="Excluir cargo"
                            @click="remove"
                        />
                        <q-space />
                        <q-btn v-if="dirty" flat no-caps label="Descartar" @click="discard" />
                        <q-btn
                            type="submit"
                            color="primary"
                            unelevated
                            label="Salvar"
                            :loading="saving"
                            :disable="!dirty || !draft.name.trim()"
                        />
                    </q-card-actions>
                </q-form>
            </q-card>
        </div>
    </div>
</template>

<style scoped>
.role-item--active {
    background: color-mix(in srgb, var(--q-primary) 14%, transparent);
}

.permission-group {
    background: rgba(128, 128, 128, 0.07);
}

.permission-group__head {
    background: rgba(128, 128, 128, 0.07);
}
</style>
