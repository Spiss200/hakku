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
                paper: '#F6F1E6',
                paper2: '#EFE7D6',
                card: '#FFFDF6',
                card2: '#FBF7EC',
                ink: '#152830',
                ink2: '#3D5560',
                ink3: '#6B7F88',
                line: '#D8CDB6',
                line2: '#E7DECB',
                deep: '#0C2129',
                deep2: '#123642',
                deep3: '#1B4A56',
                brass: '#A97E22',
                brass2: '#D9B45B',
                brass3: '#F0D48A',
                brassInk: '#2A1F08',
                emerald: '#177E5B',
                red: '#C0392B',
                indigo: '#2F54C9',
                amber: '#B26A05',
                plum: '#8E4585',
            },
            fontFamily: {
                display: ['Fraunces', ...defaultTheme.fontFamily.serif],
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
            },
            borderRadius: {
                hakku: '14px',
            },
            boxShadow: {
                soft: '0 2px 10px -2px rgba(12, 33, 41, 0.06), 0 1px 3px rgba(12, 33, 41, 0.04)',
                lift: '0 10px 28px -8px rgba(12, 33, 41, 0.14), 0 2px 6px rgba(12, 33, 41, 0.06)',
            },
        },
    },

    plugins: [forms],
};
