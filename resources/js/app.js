import { createApp } from 'vue';
import { Quasar, Notify } from 'quasar';
import quasarLang from 'quasar/lang/pt-BR';
import '@quasar/extras/material-icons/material-icons.css';
import 'quasar/dist/quasar.css';

import './bootstrap';
import App from './App.vue';
import router from './router';

createApp(App)
    .use(Quasar, { plugins: { Notify }, lang: quasarLang })
    .use(router)
    .mount('#app');
