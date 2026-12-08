import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                'amerta-primary': '#A43369',
                'amerta-primary-hover': '#882652',
                'amerta-bg': '#FFFFFF',
                'amerta-surface': '#FCF8FA',
                'amerta-navy': '#153373',
                'amerta-border': '#EAE8E4',
                'amerta-muted': '#757781',
                'amerta-pink': '#A43369',
                'amerta-secondary-text': '#444650',
                'amerta-soft': '#F8EDF3',
                'brand-navy': '#153373',
                'brand-navy-dark': '#153373',
                'brand-yellow': '#F8EDF3',
                'surface-muted': '#F8EDF3',
                'bgSecondary': '#FCF8FA',
                'navy': '#153373',
                'navyDark': '#153373',
                'pink': '#A43369',
                'pinkLight': '#FCF8FA',
                'yellow': '#F8EDF3',
            },
            fontFamily: {
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
                display: ['Syne', 'Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
            borderWidth: {
                3: '1px',
                brutal: '1px',
                'brutal-thick': '1px',
            },
            boxShadow: {
                'brutal-sm': '0 2px 8px rgb(21 51 115 / 7%)',
                'brutal-md': '0 8px 24px rgb(21 51 115 / 8%)',
                'brutal-lg': '0 16px 40px rgb(21 51 115 / 12%)',
                'card-hover': '0 14px 30px -6px rgb(21 51 115 / 14%), 0 0 0 1px rgb(164 51 105 / 22%)',
            },
            transitionTimingFunction: {
                'amerta-spring': 'cubic-bezier(0.22, 1, 0.36, 1)',
            },
        },
    },
    plugins: [forms],
};
