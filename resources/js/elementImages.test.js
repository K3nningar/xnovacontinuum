import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import test from 'node:test';
import { elementImage } from './elementImages.js';
import { unitNameKeys } from './unitNames.js';

test('playable elements resolve to English-named image files', () => {
    const catalogs = {
        research: ['spy', 'computer', 'weapons', 'shield', 'defence', 'energy', 'hyperspace', 'combustion', 'impulse', 'hyperspace_drive', 'laser', 'ion', 'plasma', 'intergalactic', 'expedition', 'graviton'],
        ship: Object.values(unitNameKeys),
        defence: ['rocket_launcher', 'light_laser', 'heavy_laser', 'gauss_cannon', 'ion_cannon', 'plasma_turret', 'small_shield_dome', 'large_shield_dome', 'planetary_protector', 'anti_ballistic_missile', 'interplanetary_missile'],
        officer: ['geologist', 'admiral', 'engineer', 'technocrat', 'constructor', 'scientist', 'stockman', 'defender', 'bunker', 'spy', 'commander', 'destroyer', 'general', 'raider', 'emperor', 'merchant'],
    };

    for (const [kind, keys] of Object.entries(catalogs)) {
        for (const key of keys) {
            const path = elementImage(kind, key);
            assert.ok(existsSync(new URL(`../../public${path}`, import.meta.url)), `Missing ${kind} image: ${key}`);
            if (kind === 'research') {
                assert.ok(path.endsWith('.webp'), `Research image is not WebP: ${key}`);
            }
        }
    }
    assert.equal(elementImage('ship', undefined), '');
});
