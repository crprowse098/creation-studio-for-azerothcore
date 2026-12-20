import { defineConfig, defaultClientConditions } from 'vite';
import solid from '@solidjs/vite-plugin';
import { fileURLToPath } from 'node:url';
export default defineConfig({base:'/contacts/character-viewer/',plugins:[solid()],resolve:{conditions:['wotlk-source',...defaultClientConditions]},build:{outDir:'dist-armory',emptyOutDir:true,manifest:true,rollupOptions:{input:fileURLToPath(new URL('./armory.html',import.meta.url))}}});
