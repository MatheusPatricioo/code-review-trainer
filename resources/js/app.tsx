import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Code Review Trainer';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent<ComponentType>(
            `./Pages/${name}.tsx`,
            import.meta.glob<ComponentType>('./Pages/**/*.tsx', { import: 'default' }),
        ),
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
