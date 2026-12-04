<script setup lang="ts">
import { reactive, watch } from 'vue';
import { Notify } from 'quasar';
import type { User } from '../../stores/auth';
import { useSubmit } from '../../composables/useSubmit';

// `user` null = create; otherwise edit that user.
const props = defineProps<{ user: User | null }>();
const open = defineModel<boolean>({ required: true });
const emit = defineEmits<{ saved: [] }>();

const form = reactive({ name: '', email: '', password: '', is_admin: false });

const { errors, loading, submit } = useSubmit(async () => {
    if (props.user) await window.axios.put(`/api/users/${props.user.id}`, form);
    else await window.axios.post('/api/users', form);

    Notify.create({ type: 'positive', message: props.user ? 'Usuário atualizado' : 'Usuário criado' });
    open.value = false;
    emit('saved');
});

watch(open, (isOpen) => {
    if (!isOpen) return;
    Object.assign(form, {
        name: props.user?.name ?? '',
        email: props.user?.email ?? '',
        password: '',
        is_admin: props.user?.is_admin ?? false,
    });
    errors.value = {};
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
                    <div>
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
