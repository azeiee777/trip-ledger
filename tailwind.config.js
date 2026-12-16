import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // Every place class names are written. Views inside Modules/ used to be
    // missing here, which left their styles out of clean production builds.
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './Modules/*/resources/views/**/*.blade.php',
        './app/View/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                // Deep navy: primary actions, active navigation, the ledger panel
                navy: {
                    50: '#F1F3FB', 100: '#E1E6F6', 200: '#C3CDED', 300: '#97A7DD', 400: '#647AC8',
                    500: '#3D55AE', 600: '#2B3F8F', 700: '#213172', 800: '#182457', 900: '#101A40', 950: '#0A102B',
                },
                // Blue: links, focus rings, the group series on charts
                accent: { 50: '#EFF4FF', 100: '#DCE7FE', 500: '#4A74E8', 600: '#3557C8', 700: '#2A46A6' },
                // Teal: the "your share" series on charts only
                share: { 100: '#D3F1EA', 500: '#0E9F85' },
                success: { 50: '#ECFDF4', 100: '#D1FAE3', 200: '#A7F0C8', 500: '#12B76A', 600: '#078550', 700: '#056B42' },
                warning: { 50: '#FFF8EB', 100: '#FEECC7', 200: '#FDDA8C', 500: '#F59E0B', 600: '#B85C00', 700: '#934708' },
                danger: { 50: '#FEF3F2', 100: '#FEE4E2', 200: '#FDCDC9', 500: '#E5484D', 600: '#CA2A30', 700: '#A61F25' },
                canvas: '#F6F7F9',
                line: { DEFAULT: '#E3E7ED', soft: '#EEF1F5', strong: '#CDD4DE' },
            },
            fontFamily: {
                sans: ['"Geist Variable"', ...defaultTheme.fontFamily.sans],
            },
            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
            },
            borderRadius: {
                // Two steps: controls and containers
                control: '8px',
                card: '12px',
            },
            boxShadow: {
                card: '0 1px 2px 0 rgb(16 26 64 / 0.04)',
                pop: '0 12px 32px -8px rgb(16 26 64 / 0.18), 0 2px 6px -2px rgb(16 26 64 / 0.08)',
            },
            keyframes: {
                'toast-in': { from: { opacity: 0, transform: 'translateY(8px)' }, to: { opacity: 1, transform: 'none' } },
            },
            animation: { 'toast-in': 'toast-in .18s ease-out' },
        },
    },

    plugins: [forms({ strategy: 'class' })],
};
