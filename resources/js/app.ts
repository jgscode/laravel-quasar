import { createApp } from 'vue';
import { Quasar, Notify } from 'quasar';
import quasarLang from 'quasar/lang/pt-BR';
import '@quasar/extras/material-icons/material-icons.css';
import 'quasar/dist/quasar.css';
import '../scss/app.scss';

import './bootstrap';
import App from './App.vue';
import router from './router';
import { initTheme } from './theme';

createApp(App)
    .use(Quasar, { plugins: { Notify }, lang: quasarLang })
    .use(router)
    .mount('#app');

initTheme();
