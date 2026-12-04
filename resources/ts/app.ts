import { createApp } from 'vue';
import { Quasar, Notify, Dialog } from 'quasar';
import quasarLang from 'quasar/lang/pt-BR';
import '@quasar/extras/material-icons/material-icons.css';
import 'quasar/dist/quasar.css';
import '@fontsource/roboto-condensed/400.css';
import '@fontsource/roboto-condensed/500.css';
import '@fontsource/roboto-condensed/700.css';
import '../scss/app.scss';

import './bootstrap';
import App from './App.vue';
import router from './router';
import { initTheme } from './theme';
import { initSettings } from './settings';

createApp(App)
    .use(Quasar, { plugins: { Notify, Dialog }, lang: quasarLang })
    .use(router)
    .mount('#app');

initTheme();
initSettings();
