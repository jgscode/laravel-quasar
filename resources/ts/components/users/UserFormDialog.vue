<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { Notify } from 'quasar';
import { auth, type User } from '../../stores/auth';
import { useSubmit } from '../../composables/useSubmit';

interface RoleOption {
    id: number;
    name: string;
    disable?: boolean;
}

// `user` null = create; otherwise edit that user.
const props = defineProps<{ user: User | null }>();
const open = defineModel<boolean>({ required: true });
const emit = defineEmits<{ saved: [] }>();

const form = reactive({ name: '', email: '', password: '', is_admin: false, role_ids: [] as number[] });

// Roles the signed-in user may hand out (admins: all; others: their own).
const assignable = ref<RoleOption[]>([]);

// A user may already hold roles the editor cannot manage: shown, locked and left as they are.
const roleOptions = computed<RoleOption[]>(() => {
    const known = new Set(assignable.value.map((role) => role.id));
    const locked = (props.user?.roles ?? []).filter((role) => !known.has(role.id)).map((role) => ({ ...role, disable: true }));
    return [...assignable.value, ...locked];
});

const { errors, loading, submit } = useSubmit(async () => {
    const manageable = new Set(assignable.value.map((role) => role.id));
    const { is_admin, ...rest } = form;
    const payload = {
        ...rest,
        role_ids: auth.user?.is_admin ? form.role_ids : form.role_ids.filter((id) => manageable.has(id)),
        // Only admins decide who is an admin.
        ...(auth.user?.is_admin && { is_admin }),
    };

    if (props.user) await window.axios.put(`/api/users/${props.user.id}`, payload);
    else await window.axios.post('/api/users', payload);

    Notify.create({ type: 'positive', message: props.user ? 'Usuário atualizado' : 'Usuário criado' });
    open.value = false;
    emit('saved');
});

watch(open, async (isOpen) => {
    if (!isOpen) return;
    Object.assign(form, {
        name: props.user?.name ?? '',
        email: props.user?.email ?? '',
        password: '',
        is_admin: props.user?.is_admin ?? false,
        role_ids: (props.user?.roles ?? []).map((role) => role.id),
    });
    errors.value = {};
    assignable.value = (await window.axios.get<RoleOption[]>('/api/users/roles')).data;
});
</script>

<template>
    <q-dialog v-model="open">
        <q-card style="width: 460px; max-width: 95vw">
            <q-form @submit.prevent="submit">
                <q-card-section>
                    <div class="text-h6">{{ user ? 'Editar usuário' : 'Novo usuário' }}</div>
                </q-card-section>

                <q-card-section class="q-gutter-md">
                    <q-input
                        v-model="form.name"
                        label="Nome"
                        autocomplete="off"
                        :error="!!errors.name"
                        :error-message="errors.name?.[0]"
                    />
                    <q-input
                        v-model="form.email"
                        type="email"
                        label="E-mail"
                        autocomplete="off"
                        :error="!!errors.email"
                        :error-message="errors.email?.[0]"
                    />
                    <q-input
                        v-model="form.password"
                        type="password"
                        :label="user ? 'Nova senha' : 'Senha'"
                        :hint="user ? 'Deixe em branco para manter a atual' : undefined"
                        autocomplete="new-password"
                        :error="!!errors.password"
                        :error-message="errors.password?.[0]"
                    />
                    <q-select
                        v-model="form.role_ids"
                        :options="roleOptions"
                        option-value="id"
                        option-label="name"
                        emit-value
                        map-options
                        multiple
                        use-chips
                        label="Cargos"
                        :hint="auth.user?.is_admin ? undefined : 'Você só pode atribuir os cargos que você possui'"
                        :error="!!errors.role_ids"
                        :error-message="errors.role_ids?.[0]"
                    >
                        <template #no-option>
                            <q-item><q-item-section class="text-grey">Nenhum cargo disponível</q-item-section></q-item>
                        </template>
                    </q-select>
                    <div v-if="auth.user?.is_admin">
                        <q-checkbox v-model="form.is_admin" label="Administrador" />
                        <div v-if="errors.is_admin" class="text-negative text-caption">{{ errors.is_admin[0] }}</div>
                    </div>
                </q-card-section>

                <q-card-actions align="right" class="q-px-md q-pb-md">
                    <q-btn flat label="Cancelar" v-close-popup />
                    <q-btn type="submit" color="primary" label="Salvar" :loading="loading" />
                </q-card-actions>
            </q-form>
        </q-card>
    </q-dialog>
</template>
