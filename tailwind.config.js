import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    // 1. IMPORTANTE: Activa el control por clase para que tu CSS global 
    // con la clase .dark y el fondo back.jpg funcionen en todo el sitio.
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],
    theme: {
        extend: {
            screens: {
                '3xl': '1920px',
                '4xl': '2560px',
            },
            fontFamily: {
                // TailAdmin v2 official font Outfit with Inter fallback
                sans: ['Outfit', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // TailAdmin v2 Brand Colors
                brand: {
                    50: '#ECF3FF',
                    100: '#DDE9FF',
                    200: '#C2D6FF',
                    300: '#9CB9FF',
                    400: '#7592FF',
                    500: '#465FFF',
                    600: '#3641F5',
                    700: '#2A31D8',
                    800: '#252DAE',
                    900: '#262E89',
                    950: '#0C1024',
                },
                // TailAdmin Design Tokens
                stroke: '#E2E8F0',
                'stroke-dark': '#2E3A47',
                boxdark: '#24303F',
                'boxdark-2': '#1A222C',
                bodydark: '#AEB7C0',
                bodydark1: '#DEE4EE',
                bodydark2: '#8A99AD',
                graydark: '#333A48',
                whiten: '#F1F5F9',
                'tailadmin-black': '#1C2434',
                'tailadmin-primary': '#465FFF',

                // 3. Paleta de colores CINSDEI (CiberWin)
                // Estos nombres los puedes usar como 'text-ciber-gold' o 'bg-ciber-wine'
                ciber: {
                    wine: '#6F1132',    // Rojo Vino (Botón principal)
                    gold: '#C09B57',    // Dorado/Naranja (Focus y acentos)
                    red: '#D32F2F',     // Rojo Sistemas
                    blue: '#1976D2',    // Azul Logo
                    green: '#388E3C',   // Verde Logo
                    yellow: '#FBC02D',  // Amarillo Logo
                    neon: '#0ea5e9',    // Resplandor azul
                }
            },
            // 4. Añadimos soporte para desenfoque más profundo (útil para Glassmorphism)
            backdropBlur: {
                xs: '2px',
            },
            boxShadow: {
                'theme-xs': '0px 1px 2px 0px rgba(16, 24, 40, 0.05)',
                'theme-sm': '0px 1px 3px 0px rgba(16, 24, 40, 0.1), 0px 1px 2px 0px rgba(16, 24, 40, 0.06)',
                'theme-md': '0px 4px 8px -2px rgba(16, 24, 40, 0.1), 0px 2px 4px -2px rgba(16, 24, 40, 0.06)',
                'theme-lg': '0px 12px 16px -4px rgba(16, 24, 40, 0.08), 0px 4px 6px -2px rgba(16, 24, 40, 0.03)',
            }
        },
    },

    plugins: [forms],
};