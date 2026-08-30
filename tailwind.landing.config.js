import base from './tailwind.config.js';

/** @type {import('tailwindcss').Config} */
export default {
    ...base,
    content: [
        './resources/views/layouts/landing.blade.php',
        './resources/views/layouts/landing/**/*.blade.php',
        './resources/views/components/landing/**/*.blade.php',
        './resources/views/components/event-poster.blade.php',
        './resources/views/components/seo.blade.php',
        './resources/views/components/favicons.blade.php',
        './resources/views/components/brand-motto.blade.php',
        './resources/views/events.blade.php',
        './resources/views/welcome.blade.php',
        './resources/views/contact.blade.php',
        './resources/views/legal/**/*.blade.php',
        './resources/js/landing.js',
        './resources/js/theme.js',
        './resources/js/landing-page.js',
    ],
};
