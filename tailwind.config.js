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
                coffee: {
                    primary: '#7B3F00',
                    surface: '#FAF0DC',
                    bg:      '#FFF8EF',
                    text:    '#2C1A0E',
                    accent:  '#A0522D',
                    muted:   '#D2A679',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                serif: ['Georgia', 'ui-serif', 'serif'],
            },
        },
    },
    plugins: [forms],
};
