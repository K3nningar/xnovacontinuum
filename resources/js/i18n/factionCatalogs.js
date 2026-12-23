export default import.meta.glob(
    ['./locales/*/factions/*/*.js', '!./locales/*/factions/0/*.js', '!./locales/*/factions/*/admin.js'],
    { eager: true, import: 'default' },
);
