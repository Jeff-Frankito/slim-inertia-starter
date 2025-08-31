import { defineConfig } from 'vite';
import { fileURLToPath, URL } from 'node:url';
import react from '@vitejs/plugin-react';
import tailwind from '@tailwindcss/vite';

// Use '/build/' only for production builds so dev runs at '/'
export default defineConfig(({ command }) => ({
  plugins: [tailwind(), react()],
  base: command === 'build' ? '/build/' : '/',
  publicDir: false,
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
      '@Components': fileURLToPath(new URL('./resources/js/Components', import.meta.url)),
      '@Layouts': fileURLToPath(new URL('./resources/js/Layouts', import.meta.url)),
      '@Pages': fileURLToPath(new URL('./resources/js/Pages', import.meta.url)),
    },
  },
  build: {
    outDir: 'public/build',
    manifest: true,
    rollupOptions: {
      input: 'resources/js/app.tsx',
    },
  },
  server: {
    port: 5173,
    strictPort: true,
    origin: 'http://localhost:5173',
  },
}));
