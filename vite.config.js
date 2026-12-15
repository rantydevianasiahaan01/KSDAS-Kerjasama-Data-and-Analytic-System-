import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ command }) => ({
    base: command === 'build' ? '/build/' : '',
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.jsx', 'resources/js/partnership-map-public.js'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    build: {
        target: 'es2022',
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/react/') || id.includes('node_modules/react-dom/') || id.includes('node_modules/scheduler/')) {
                        return 'vendor-react';
                    }
                    if (id.includes('node_modules/@floating-ui/')) {
                        return 'vendor-floating';
                    }
                    if (id.includes('node_modules/leaflet/')) {
                        return 'vendor-leaflet';
                    }
                },
            },
        },
    },
}));
