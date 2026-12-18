import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { renderToString } from '@vue/server-renderer';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createPinia } from 'pinia';
import type { DefineComponent } from 'vue';
import { createSSRApp, h } from 'vue';
import { type Config, route as ziggyRoute } from 'ziggy-js';

const appName = import.meta.env.VITE_APP_NAME || 'ProManage';

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => `${title} - ${appName}`,
        resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
        setup({ App, props, plugin }) {
            const app = createSSRApp({ render: () => h(App, props) });
            const pinia = createPinia();

            const rawZiggy = page.props.ziggy as (Config & { location?: string }) | undefined;
            if (rawZiggy?.location) {
                const ziggyConfig = {
                    ...rawZiggy,
                    location: new URL(rawZiggy.location),
                };

                const boundRoute = (name?: string, params?: any, absolute?: boolean) =>
                    name ? ziggyRoute(name, params, absolute, ziggyConfig) : ziggyRoute(undefined, undefined, absolute, ziggyConfig);

                (app.config.globalProperties as Record<string, any>).route = boundRoute;

                if (typeof window === 'undefined') {
                    (globalThis as Record<string, any>).route = boundRoute;
                }
            }

            app.use(pinia);
            app.use(plugin);

            return app;
        },
    }),
);
