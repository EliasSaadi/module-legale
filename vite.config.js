import { defineConfig } from 'vite';

export default defineConfig({
  base: '/build/',
  publicDir: false,
  build: {
    outDir: 'public/build',
    emptyOutDir: true,
    rollupOptions: {
      input: 'assets/admin.tsx',
      output: { entryFileNames: 'admin.js', chunkFileNames: 'chunks/[name]-[hash].js' },
    },
  },
});
