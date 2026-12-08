// @ts-check
import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
  site: 'https://www.proxygirls.fr',
  trailingSlash: 'ignore',
  integrations: [sitemap({ filter: (page) => !page.includes('/contact/merci') })],
  // Scripts toujours en fichiers externes : permet une CSP stricte (script-src 'self', sans 'unsafe-inline').
  vite: { plugins: [tailwindcss()], build: { assetsInlineLimit: 0 } },
});
