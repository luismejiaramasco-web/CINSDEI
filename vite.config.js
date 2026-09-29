import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa'; // <--- Importamos el plugin PWA

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        
        // === CONFIGURACIÓN PWA ===
        VitePWA({
            strategies: 'injectManifest',
            srcDir: 'resources/js',
            filename: 'sw.js',
            registerType: 'autoUpdate', // La app se actualiza sola si detecta cambios
            outDir: 'public/build',     // Donde Laravel guarda los archivos compilados
            manifest: {
                name: 'AgendaSipNet',
                short_name: 'SipNet',
                description: 'Sistema de Gestión de Clientes y Bitácora',
                theme_color: '#0091DA', // Tu azul corporativo (Barra de estado en Android)
                background_color: '#ffffff',
                display: 'standalone',  // Modo App Nativa (sin barra de navegador)
                orientation: 'portrait', // Bloquear en vertical (opcional)
                scope: '/',
                start_url: '/',
                icons: [
                    {
                        src: '/images/icons/icon-192x192.png', // Icono para pantalla de inicio (Android/iOS)
                        sizes: '192x192',
                        type: 'image/png'
                    },
                    {
                        src: '/images/icons/icon-512x512.png', // Icono para Splash Screen (Carga)
                        sizes: '512x512',
                        type: 'image/png'
                    },
                    {
                        src: '/images/icons/icon-512x512.png',
                        sizes: '512x512',
                        type: 'image/png',
                        purpose: 'any maskable' // Para iconos redondos en Android modernos
                    }
                ]
            },
            workbox: {
                // Aumentamos el límite de caché a 4MB por si algún JS es grande
                maximumFileSizeToCacheInBytes: 4 * 1024 * 1024,
                // Archivos que se guardarán en el celular para funcionar Offline
                globPatterns: ['**/*.{js,css,html,ico,png,svg,woff2}'],
                navigateFallback: null, 
                cleanupOutdatedCaches: true
            }
        })
    ],
});