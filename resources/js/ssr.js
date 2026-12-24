import { createSSRApp, h } from 'vue';
import { renderToString } from '@vue/server-renderer';
import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

import pageTitle from './pageTitle';

createServer((page) =>
    createInertiaApp({
        page,
        // Inertia 2 insère le rendu de la page dans innerHTML. Vue 3.5.42+
        // convertit les promesses en texte, il faut résoudre la page avant le conteneur.
        render: app => typeof app === 'string' ? app : renderToString(app),
        title: pageTitle,
        resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
        setup({ App, props, plugin }) {
            const app = createSSRApp({ render: () => h(App, props) })
                .use(plugin)
                .use(ZiggyVue, {
                    ...page.props.ziggy,
                    location: new URL(page.props.ziggy.location),
                });
            return renderToString(app);
        },
    }),
    // Inertia 2 transmet cette option à server.listen(). Le processus PHP et le
    // moteur SSR partagent le même hôte, y compris dans l’image de production.
    { port: { host: '127.0.0.1', port: 13714 } },
);
