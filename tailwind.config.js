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
        './app/**/*.php', // TripScene draws SVG with its own classes
    ],

    theme: {
        extend: {
            colors: {
                // Navy: the frame around the app, the balance panel, headings
                navy: {
                    50: '#F0F2FB', 100: '#DFE4F6', 200: '#BFC8EC', 300: '#93A0DA', 400: '#6473C2',
                    500: '#4250A4', 600: '#303C86', 700: '#232D69', 800: '#18204F', 900: '#0E1638', 950: '#090E27',
                },
                // Electric blue: what you can act on, and the group series on charts
                accent: { 50: '#EDF1FF', 100: '#DCE3FF', 200: '#BCC9FF', 500: '#4F6BFF', 600: '#3353F4', 700: '#2440CF' },
                // Teal: the "your share" series on charts only
                share: { 100: '#D3F1EA', 500: '#0E9F85' },
                success: { 50: '#E9FAF1', 100: '#CFF3E0', 200: '#A2E6C3', 500: '#12B76A', 600: '#07804C', 700: '#05663D' },
                warning: { 50: '#FFF6E5', 100: '#FFE9BF', 200: '#FFD88F', 500: '#F59E0B', 600: '#A85400', 700: '#8A4503' },
                danger: { 50: '#FFF0F0', 100: '#FFDFE0', 200: '#FFC4C6', 500: '#EC4C52', 600: '#CA2A30', 700: '#A61F25' },
                canvas: '#F2F4FB',
                line: { DEFAULT: '#DFE3F0', soft: '#EBEEF7', strong: '#C9D0E4' },
                // Neutrals carry a little of the navy, so greys and frame belong together
                slate: {
                    50: '#F7F8FD', 100: '#EEF0F8', 200: '#DEE2EF', 300: '#C3C9DD', 400: '#757E9D',
                    500: '#656E8C', 600: '#4A5270', 700: '#353D5A', 800: '#1F2745', 900: '#0E1638',
                },
            },
            fontFamily: {
                sans: ['"Geist Variable"', ...defaultTheme.fontFamily.sans],
                display: ['Anek', '"Geist Variable"', ...defaultTheme.fontFamily.sans],
            },
            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
            },
            borderRadius: {
                control: '11px',
                card: '18px',
                sheet: '26px',
            },
            boxShadow: {
                card: '0 1px 2px rgb(14 22 56 / 0.04), 0 10px 28px -18px rgb(14 22 56 / 0.18)',
                lift: '0 2px 4px rgb(14 22 56 / 0.05), 0 22px 44px -20px rgb(14 22 56 / 0.32)',
                pop: '0 24px 60px -18px rgb(9 14 39 / 0.38), 0 4px 14px -6px rgb(9 14 39 / 0.14)',
            },
            transitionTimingFunction: {
                // Leaves fast, settles slowly
                glide: 'cubic-bezier(0.22, 1, 0.36, 1)',
            },
        },
    },

    plugins: [forms({ strategy: 'class' })],
};
