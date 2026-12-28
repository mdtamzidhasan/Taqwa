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
                // Admin page background; the rest of the admin palette is Tailwind's stone + orange.
                canvas: '#F8F7F5',
                primary: {
                    50: '#f0f7f3',
                    100: '#dbebe1',
                    200: '#b8d7c6',
                    300: '#8cbba5',
                    400: '#5f9a81',
                    500: '#3f7d64',
                    600: '#2f634f',
                    700: '#264f41',
                    800: '#1f4035',
                    900: '#0f2b21',
                    950: '#081a14',
                },
                sand: {
                    50: '#fbf9f4',
                    100: '#f6f1e6',
                    200: '#ede2cb',
                    300: '#e0cda4',
                    400: '#cdb078',
                    500: '#bb9757',
                    600: '#a37f45',
                    700: '#84663a',
                    800: '#6b5333',
                    900: '#59452c',
                },
            },
            fontFamily: {
                sans: ['Noto Sans', 'Figtree', ...defaultTheme.fontFamily.sans],
                bengali: ['"Noto Sans Bengali"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                DEFAULT: '0.5rem',
                lg: '0.75rem',
                xl: '1rem',
            },
            boxShadow: {
                sm: '0 1px 2px 0 rgb(15 43 33 / 0.05)',
                DEFAULT: '0 1px 3px 0 rgb(15 43 33 / 0.08), 0 1px 2px -1px rgb(15 43 33 / 0.06)',
                md: '0 4px 6px -1px rgb(15 43 33 / 0.08), 0 2px 4px -2px rgb(15 43 33 / 0.06)',
            },
        },
    },

    plugins: [forms],
};
