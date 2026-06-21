import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { useBrandingStore } from './stores/branding';

const pinia = createPinia();
const app = createApp(App).use(pinia).use(router);

// Load public site branding before/while mounting so the tab + auth pages
// reflect the configured name and favicon as early as possible.
useBrandingStore(pinia).load();

app.mount('#app');
