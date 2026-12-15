import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { Toaster } from 'vue-sonner';
import 'vue-sonner/style.css';
import { registerServiceWorker } from './lib/pwa';

const appName = import.meta.env.VITE_APP_NAME || 'TRANSPRO';

void createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob<DefineComponent>('./pages/**/*.vue');
        const page = pages[`./pages/${name}.vue`];
        if (!page) throw new Error(`Page Inertia introuvable : ${name}`);
        return page();
    },
    setup({ el, App, props, plugin }) {
        if (!el) return;
        createApp({ render: () => [h(App, props), h(Toaster, { position: 'top-right', richColors: true, closeButton: true })] })
            .use(plugin)
            .mount(el);
    },
    progress: { color: '#047857', showSpinner: false },
});

// PWA : service worker uniquement sur un build de production (jamais avec le serveur Vite).
registerServiceWorker(import.meta.env.PROD);
