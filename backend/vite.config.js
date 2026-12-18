import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
        vue()],
                server: {
                host: '0.0.0.0',
                port: 5173,
                strictPort: true,
                watch: {
                usePolling: true,
                interval: 300,},
    hmr: {
      host: 'localhost',
      port: 5173,
    },
},
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
