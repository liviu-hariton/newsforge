import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.js', 'resources/scss/admin/admin.scss', 'resources/js/admin/admin.js', 'resources/js/admin/editor.js', 'resources/scss/public/public.scss', 'resources/js/public.js', 'resources/scss/website/docs.scss', 'resources/scss/website/home.scss'],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                // Tabler's own sources: keep the build output about our code.
                quietDeps: true,
                // The public theme picks Bootstrap partials with @import (resources/scss/public/public.scss):
                // Bootstrap 5.3 has no module entry points per component.
                silenceDeprecations: ['import'],
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
