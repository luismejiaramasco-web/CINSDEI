import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

// 1. IMPORTAR Y EJECUTAR EL REGISTRO DE PWA (OBLIGATORIO)
import { registerSW } from 'virtual:pwa-register';
registerSW();

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// 3. INICIALIZAR TEMA (ELIMINADO - SOLO MODO CLARO)
document.documentElement.classList.remove('dark');
localStorage.removeItem('theme');

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        // Actualicé este color al Azul Corporativo (#0091DA) en lugar del gris
        color: '#0091DA',
    },
});