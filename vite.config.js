import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            // Memantau ~19 ribu file vendor/ membuat kompilasi CSS pertama di dev makan ~4 menit di Windows.
            ignored: ['**/storage/framework/views/**', '**/vendor/**'],
        },
    },
});
