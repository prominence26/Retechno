import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwind from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
  plugins: [laravel({input: 'resources/js/app.tsx', refresh: true}), react(), tailwind()],
  resolve: {alias: {'@': fileURLToPath(new URL('./resources/js', import.meta.url))}},
  server: {host: '127.0.0.1'},
});
