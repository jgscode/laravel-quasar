<script setup lang="ts">
import { ref } from 'vue';
import ProfileSection from '../components/account/ProfileSection.vue';
import EmailSection from '../components/account/EmailSection.vue';
import PasswordSection from '../components/account/PasswordSection.vue';
import PasskeysSection from '../components/account/PasskeysSection.vue';
import DeleteAccountSection from '../components/account/DeleteAccountSection.vue';
import SessionsList from '../components/account/SessionsList.vue';

const sessionsOpen = ref(false);
</script>

<template>
    <q-page padding>
        <div class="column q-gutter-y-md" style="max-width: 640px; margin: 0 auto">
            <div class="text-h5">Minha conta</div>

            <ProfileSection />
            <EmailSection />
            <PasswordSection />
            <PasskeysSection />

            <q-card>
                <q-card-section>
                    <div class="text-h6">Sessões</div>
                    <div class="text-caption text-grey">Veja e encerre os dispositivos conectados à sua conta.</div>
                </q-card-section>
                <q-card-actions class="q-px-md q-pb-md">
                    <q-btn outline color="primary" icon="devices" label="Gerenciar sessões" @click="sessionsOpen = true" />
                </q-card-actions>
            </q-card>

            <DeleteAccountSection />
        </div>

        <q-dialog v-model="sessionsOpen">
            <q-card style="width: 560px; max-width: 95vw">
                <q-card-section class="row items-center q-pb-none">
                    <div class="text-h6">Sessões ativas</div>
                    <q-space />
                    <q-btn flat round dense icon="close" v-close-popup />
                </q-card-section>
                <q-card-section class="q-pa-none q-pt-md" style="position: relative; min-height: 96px">
                    <SessionsList />
                </q-card-section>
            </q-card>
        </q-dialog>
    </q-page>
</template>
