import {execFileSync} from 'node:child_process';
import {readdirSync} from 'node:fs';

for(const directory of ['models','repositories','components']) for(const file of readdirSync(new URL(`../js/${directory}`,import.meta.url))) execFileSync('node',['--check',new URL(`../js/${directory}/${file}`,import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',['--check',new URL('../js/main.js',import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',['--check',new URL('../js/admin.js',import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',['--check',new URL('../js/admin-access.js',import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',['--check',new URL('../js/permission-settings.js',import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',['--check',new URL('../js/settings-tabs.js',import.meta.url).pathname],{stdio:'inherit'});
for(const file of readdirSync(new URL('../js/shared',import.meta.url))) if(file.endsWith('.js')) execFileSync('node',['--check',new URL(`../js/shared/${file}`,import.meta.url).pathname],{stdio:'inherit'});
// l10n-JS wird von Nextcloud als Script-Tag geladen; ein Syntaxfehler verwirft die gesamte Katalogdatei.
for(const file of readdirSync(new URL('../l10n',import.meta.url))) if(file.endsWith('.js')) execFileSync('node',['--check',new URL(`../l10n/${file}`,import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',['--check',new URL('../js/room-management-settings.js',import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',['--check',new URL('../js/retention-policy.js',import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',[new URL('./js/frontend-smoke.mjs',import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',[new URL('./js/settings-controls-smoke.mjs',import.meta.url).pathname],{stdio:'inherit'});
execFileSync(process.execPath,[new URL('./js/category-a-bundle-smoke.mjs',import.meta.url).pathname],{stdio:'inherit'});
execFileSync('node',[new URL('./js/runtime-behavior-tests.mjs',import.meta.url).pathname],{stdio:'inherit'});
console.log('Filzmann Rooms JavaScript tests passed');
