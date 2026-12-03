import { createInertiaApp } from '@inertiajs/vue3';

const appName = import.meta.env.VITE_APP_NAME || 'مساحة';

void createInertiaApp({
    // WHY: A title that already contains " — " is a full Blade/SEO title.
    // Pages that pass a short name still get the app name appended.
    // A page with no title keeps whatever the server rendered.
    title: (title) => {
        if (!title) {
            return typeof document !== 'undefined' && document.title
                ? document.title
                : appName;
        }

        return title.includes(' — ') ? title : `${title} — ${appName}`;
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#FF5A1F',
    },
});
