import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { useIconPack } from './composables/useIconPack';
import { useTableDensity } from './composables/useTableDensity';
import { useTextScale } from './composables/useTextScale';
import { useTheme } from './composables/useTheme';

const appName = import.meta.env.VITE_APP_NAME || 'Adoublee';

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        useTheme('light');
        useIconPack('sticker');
        useTableDensity('compact');
        useTextScale();

        if (typeof document !== 'undefined') {
            document.documentElement.classList.add('table-striped');
        }

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#14532d',
    },
});
