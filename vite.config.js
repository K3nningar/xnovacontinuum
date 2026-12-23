/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.5.0-alpha
 * Revision : 34ddc84
 * Description : Configures the Vite asset build process.
 */

import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { gzipSync } from 'node:zlib';
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

function precompressAssets() {
    return {
        name: 'precompress-assets',
        apply: 'build',
        async writeBundle({ dir }, bundle) {
            const assets = Object.keys(bundle).filter((file) => /^assets\/.*\.(css|js)$/.test(file));

            await Promise.all(assets.map(async (asset) => {
                const path = join(dir, asset);
                const source = await readFile(path);
                if (source.length < 1024) return;

                await writeFile(`${path}.gz`, gzipSync(source));
            }));

            const hudOutput = join(dir, 'hud');
            await mkdir(hudOutput, { recursive: true });
            await Promise.all(['vendor.min.css', 'app.min.css'].map(async (stylesheet) => {
                const source = await readFile(join('public/vendor/hud/css', stylesheet));
                await writeFile(join(hudOutput, `${stylesheet}.gz`), gzipSync(source));
            }));
        },
    };
}

/** Bundle the Inertia/Vue entry points with Laravel refresh, font provisioning, and Tailwind v4. */
export default defineConfig({
    plugins: [
        vue(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
        precompressAssets(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    build: {
        rolldownOptions: {
            checks: {
                bundlerTimings: false,
            },
            output: {
                codeSplitting: {
                    groups: [
                        {
                            name: 'vendor',
                            test: /[\\/]node_modules[\\/]/,
                            tags: ['$initial'],
                        },
                    ],
                },
            },
        },
    },
});
