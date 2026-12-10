/** Resolve a game element's illustration from its stable English key. */
export function elementImage(kind, key) {
    if (!key) return '';

    if (kind === 'building') return `/images/buildings/${key}.webp`;
    if (kind === 'research') return `/images/laboratory/${key}.${['spy', 'computer'].includes(key) ? 'webp' : 'gif'}`;
    if (kind === 'ship') return `/images/ships/${key}.webp`;
    if (kind === 'defence') return `/images/defences/${key}.gif`;
    if (kind === 'officer') return `/images/officers/${key}.webp`;
    if (kind === 'artifact') return `/images/artifacts/${key}.webp`;

    return '';
}

/** Reference cards use their namespaced code to select the same image directories. */
export function referenceElementImage(item) {
    const kind = item.code?.split(':')[0];
    return elementImage(kind === 'moon' ? 'building' : kind, item.key);
}
