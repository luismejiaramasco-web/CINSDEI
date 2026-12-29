import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

// 1. REGISTRAR SERVICE WORKER DESDE LA RAÍZ ("/sw.js") CON SCOPE "/"
if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
        try {
            // Limpiar registros viejos atrapados en /build/sw.js
            const regs = await navigator.serviceWorker.getRegistrations();
            for (const reg of regs) {
                const scriptUrl = reg.active?.scriptURL || reg.installing?.scriptURL || reg.waiting?.scriptURL || '';
                if (scriptUrl.includes('/build/sw.js')) {
                    await reg.unregister();
                }
            }
            const registration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
            registration.update().catch(() => {});
        } catch (err) {
            console.warn('No se pudo registrar el Service Worker PWA:', err);
        }
    });
}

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
        color: '#465FFF',
    },
});