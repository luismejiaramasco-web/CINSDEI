import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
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
            fontFamily: {
                // 2. Definimos 'Inter' como la fuente principal según tu CSS global.
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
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
                'tailadmin-primary': '#3C50E0',

                // 3. Paleta de colores Agendasipnet (CiberWin)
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
            }
        },
    },

    plugins: [forms],
};