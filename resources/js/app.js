
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import PageLoadingScreen from './Components/PageLoadingScreen.vue';

createInertiaApp({
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({
            render: () => h('div', { class: 'contents' }, [
                h(App, props),
                h(PageLoadingScreen),
            ]),
        })
            .use(plugin)
            .mount(el);
    },
});
