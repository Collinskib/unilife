import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                uni: {
                    teal: '#0B3D3A',
                    tealdeep: '#08302E',
                    teallight: '#11504C',
                    gold: '#F5B800',
                    golddark: '#D9A100',
                    cream: '#F7F4E8',
                    ink: '#1A2E2C',
                },
                brand: {
                    DEFAULT: '#6755E8',
                    dark: '#4C3BC4',
                    deep: '#17152B',
                    soft: '#F5F3FF',
                    accent: '#FFB84D',
                    accentdark: '#E89B1F',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
