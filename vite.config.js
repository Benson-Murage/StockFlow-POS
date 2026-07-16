import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ mode }) => ({
    server: {
        host: '0.0.0.0',
        port: 5173,
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.jsx',
            ],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    esbuild: {
        jsx: 'automatic',
        // Strip stray console.* and debugger statements from production builds only.
        // They remain available during local development (npm run dev).
        drop: mode === 'production' ? ['console', 'debugger'] : [],
    },
    build: {
        rollupOptions: {
            external: [
                'laravel-vite-plugin',
            ],
        },
    },
}));
