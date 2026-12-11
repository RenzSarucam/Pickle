import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { randomBytes } from 'node:crypto';

export default defineConfig({
    plugins: [
        {
            name: 'pickle-release',
            apply: 'build',
            generateBundle() {
                this.emitFile({ type: 'asset', fileName: 'release.json', source: JSON.stringify({ version: randomBytes(16).toString('hex') }) });
            },
        },
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
