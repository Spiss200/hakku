import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    future: {
        hoverOnlyWhenSupported: true,
    },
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
                // Aksen artistik editorial (selaras kertas hangat, ink teal, & kuningan)
                terracotta: '#B8523B',
                verdigris: '#2D6E64',
                burgundy: '#7D2E35',
                parchment: '#EAE0C8',
                'ink-blue': '#365578',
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
                display: ['Newsreader', 'Source Serif 4', 'Georgia', 'serif'],
                sans: ['IBM Plex Sans', 'system-ui', '-apple-system', 'sans-serif'],
                mono: ['IBM Plex Mono', 'ui-monospace', 'Courier New', 'monospace'],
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
                soft: '0 6px 20px -8px rgba(12, 33, 41, 0.12), 0 1px 2px rgba(12, 33, 41, 0.06)',
                lift: '0 18px 38px -14px rgba(12, 33, 41, 0.22), 0 3px 8px rgba(12, 33, 41, 0.08)',
                hero: '0 22px 46px -18px rgba(12, 33, 41, 0.52), 0 4px 12px -4px rgba(12, 33, 41, 0.28), inset 0 1px 0 rgba(240, 212, 138, 0.24)',
                'brass-glow': '0 10px 24px -10px rgba(169, 126, 34, 0.45), 0 2px 6px rgba(42, 31, 8, 0.12)',
            },
            // HOTFIX-2.UI (U1) — Token gerak resmi
            transitionDuration: {
                120: '120ms',
                180: '180ms',
                240: '240ms',
                420: '420ms',
                700: '700ms',
            },
            transitionTimingFunction: {
                'hakku-standard': 'cubic-bezier(0.22, 1, 0.36, 1)',
                'hakku-entrance': 'cubic-bezier(0.16, 1, 0.3, 1)',
                'hakku-exit': 'cubic-bezier(0.4, 0, 1, 1)',
            },
        },
    },

    plugins: [forms],
};
