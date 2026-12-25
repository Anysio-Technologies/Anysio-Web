import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
        // Shared Anysio components (package anysio/ui): beside this project, or installed in vendor.
        '../anysio-ui/resources/views/**/*.blade.php',
        './vendor/anysio/ui/resources/views/**/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: { sans: ['Figtree', ...defaultTheme.fontFamily.sans] },
            // Same page width as Anysio Hub: the whole screen on large monitors.
            maxWidth: { page: '100%' },
        },
    },
    plugins: [forms],
};
