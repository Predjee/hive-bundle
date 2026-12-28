// Puts the parts of the stylesheet in assets/css together in assets/styles/hive.css, the one file a site loads. AssetMapper leaves
// `@import` in place, so a site that loaded the parts would ask for every one of them apart.
import { readFileSync, realpathSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

export const INDEX = new URL('../assets/css/index.css', import.meta.url);
export const STYLESHEET = new URL('../assets/styles/hive.css', import.meta.url);

const IMPORT = /^@import "(\.\/[^"]+)" layer\(([\w.]+)\);$/gm;
const NOTICE = '/* Yiggle Hive. Made from assets/css by `composer css`: change it there, not here. */';

export const imports = () => [...readFileSync(INDEX, 'utf8').matchAll(IMPORT)].map(([, file, layer]) => ({ file: new URL(file, INDEX), layer }));

export function stylesheet() {
  const order = readFileSync(INDEX, 'utf8').match(/^@layer [^;{]+;$/m)[0];
  const parts = imports().map(({ file, layer }) => `@layer ${layer} {\n${readFileSync(file, 'utf8').trim()}\n}`);

  return `${[NOTICE, order, ...parts].join('\n\n')}\n`;
}

if (process.argv[1] && realpathSync(process.argv[1]) === fileURLToPath(import.meta.url)) {
  writeFileSync(STYLESHEET, stylesheet());
}
