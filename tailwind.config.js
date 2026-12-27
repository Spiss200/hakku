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
                hairline: 'rgba(21, 40, 48, 0.08)',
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
                // H17.2 — Token fungsional (adopsi Primer; memetakan palet yang sudah ada)
                fg: {
                    default: '#152830',
                    muted: '#3D5560',
                    subtle: '#6B7F88',
                },
                border: {
                    default: '#D8CDB6',
                    muted: '#E7DECB',
                },
                bg: {
                    canvas: '#F6F1E6',
                    subtle: '#FFFDF6',
                    inset: '#FBF7EC',
                },
                accent: {
                    fg: '#2A1F08',
                    bg: '#D9B45B',
                },
                danger: {
                    fg: '#C0392B',
                    muted: 'rgba(192, 57, 43, 0.12)',
                    emphasis: '#C0392B',
                },
                success: {
                    fg: '#177E5B',
                    muted: 'rgba(23, 126, 91, 0.12)',
                    emphasis: '#177E5B',
                },
                warning: {
                    fg: '#B26A05',
                    muted: 'rgba(178, 106, 5, 0.12)',
                    emphasis: '#B26A05',
                },
            },
            fontFamily: {
                display: ['Bitter', 'Zilla Slab', 'Roboto Slab', 'Georgia', 'serif'],
                sans: ['Public Sans', 'IBM Plex Sans', 'system-ui', 'sans-serif'],
                mono: ['Courier Prime', 'IBM Plex Mono', 'Courier New', 'monospace'],
            },
            fontSize: {
                display: ['3.5rem', { lineHeight: '1.05', letterSpacing: '-0.02em', fontWeight: '600' }],
                'display-sm': ['3rem', { lineHeight: '1.05', letterSpacing: '-0.02em', fontWeight: '600' }],
                h1: ['2.125rem', { lineHeight: '1.1', fontWeight: '600' }],
                h2: ['1.375rem', { lineHeight: '1.25', fontWeight: '600' }],
                body: ['0.90625rem', { lineHeight: '1.6' }],
                label: ['0.65625rem', { lineHeight: '1.2', letterSpacing: '0.14em', fontWeight: '800' }],
            },
            spacing: {
                bento: '20px',
                section: '32px',
                sp1: '4px',
                sp2: '8px',
                sp3: '12px',
                sp4: '16px',
                sp6: '24px',
                sp8: '32px',
                sp10: '40px',
            },
            borderRadius: {
                hakku: '16px',
                card: '16px',
                ctrl: '11px',
                pill: '999px',
            },
            boxShadow: {
                soft: '0 2px 12px -2px rgba(12, 33, 41, 0.06), 0 1px 3px rgba(12, 40, 48, 0.04)',
                lift: '0 14px 32px -10px rgba(12, 33, 41, 0.16), 0 2px 6px rgba(12, 33, 41, 0.06)',
                hero: '0 18px 40px -16px rgba(12, 33, 41, 0.45), inset 0 1px 0 rgba(240, 212, 138, 0.18)',
            },
        },
    },

    plugins: [forms],
};
