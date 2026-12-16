const colors = require('tailwindcss/colors');

const gray = {
    50: 'var(--ink)',
    100: 'var(--ink)',
    200: 'var(--second)',
    300: 'var(--muted)',
    400: 'var(--muted)',
    500: 'var(--muted)',
    600: 'var(--hover)',
    700: 'var(--surface)',
    800: 'var(--bg)',
    900: 'var(--bg)',
};

module.exports = {
    content: ['./resources/scripts/**/*.{js,ts,tsx}'],
    theme: {
        extend: {
            fontFamily: {
                header: ['var(--sans)'],
                sans: ['var(--sans)'],
                mono: ['"Geist Mono Variable"', 'monospace'],
            },
            colors: {
                black: '#09090b',
                // "primary" and "neutral" are deprecated, prefer the use of "blue" and "gray"
                // in new code.
                primary: colors.blue,
                gray: gray,
                neutral: gray,
                cyan: colors.cyan,
            },
            fontSize: {
                '2xs': '0.625rem',
            },
            transitionDuration: {
                250: '250ms',
            },
            borderColor: (theme) => ({
                default: theme('colors.neutral.600', 'currentColor'),
            }),
        },
    },
    plugins: [
        require('@tailwindcss/forms')({
            strategy: 'class',
        }),
    ],
};
