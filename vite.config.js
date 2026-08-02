import path from 'path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ mode }) => ({
    resolve: {
        alias: {
            '@mui/x/data-grid': path.resolve(__dirname, 'node_modules/@mui/x-data-grid/esm/index.js'),
        },
    },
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
        drop: mode === 'production' ? ['console', 'debugger'] : [],
    },
    build: {
        rollupOptions: {
            external: [
                'laravel-vite-plugin',
            ],
            output: {
                manualChunks: {
                    'vendor-mui': ['@mui/material', '@mui/icons-material', '@mui/x-data-grid', '@mui/x-charts', '@mui/x-date-pickers'],
                    'vendor-charts': ['recharts'],
                    'vendor-inertia': ['@inertiajs/react', '@inertiajs/progress'],
                },
            },
        },
    },
}));
