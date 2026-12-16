import adminIcons from './admin-icons.mjs';
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { transformAsync } from '@babel/core';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';

const scripts = fileURLToPath(new URL('./resources/scripts', import.meta.url));

export default defineConfig({
    // Reaptcha's UMD bundle still expects the Node-style global alias.
    define: { global: 'globalThis' },
    plugins: [
        adminIcons(),
        laravel({ input: ['resources/scripts/index.tsx', 'resources/styles/admin.css'], refresh: ['resources/views/**/*.blade.php'] }),
        {
            name: 'panel-styles',
            enforce: 'pre',
            transform: {
                filter: { id: /\.tsx?$/, code: /twin\.macro|styled-components/ },
                async handler(code, id) {
                    const result = await transformAsync(code, { filename: id, sourceMaps: true });
                    return { code: result.code, map: result.map };
                },
            },
        },
        react(),
        {
            name: 'panel-integrity',
            apply: 'build',
            enforce: 'post',
            writeBundle: {
                order: 'post',
                handler({ dir }) {
                    const path = join(dir, 'manifest.json');
                    const manifest = JSON.parse(readFileSync(path, 'utf8'));
                    for (const chunk of Object.values(manifest)) {
                        const bytes = readFileSync(join(dir, chunk.file));
                        chunk.integrity = 'sha384-' + createHash('sha384').update(bytes).digest('base64');
                    }
                    writeFileSync(path, JSON.stringify(manifest, null, 2));
                },
            },
        },
    ],
    resolve: {
        alias: {
            '@': scripts,
            '@definitions': scripts + '/api/definitions',
            '@feature': scripts + '/components/server/features',
        },
    },
});
