import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './app/Enums/**/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        fontWeight: {
            normal: '400',
            medium: '500',
            semibold: '600',
            bold: '700',
            extrabold: '800',
        },
        extend: {
            colors: {
                brand: {
                    50: '#eef7f4',
                    100: '#d8ece6',
                    500: '#0f5c4d',
                    600: '#0b4f42',
                    700: '#083d33',
                },
                ink: '#17211f',
                canvas: '#f6f8f7',
                pending: '#b45309',
                stamp: '#3b3f9e',
            },
            fontSize: {
                sm: ['0.875rem', { lineHeight: '1.5' }],
                base: ['1rem', { lineHeight: '1.6' }],
            },
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'system-ui', '-apple-system', '"Segoe UI"', 'Roboto', 'sans-serif'],
            },
        },
    },

    plugins: [forms],
};
