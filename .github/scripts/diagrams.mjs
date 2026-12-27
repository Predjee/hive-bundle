// Whether Mermaid, and so GitHub, can read every diagram in the documentation.
//   npm install --no-save --prefix /tmp/mermaid mermaid@11 jsdom && node .github/scripts/diagrams.mjs /tmp/mermaid
import { readdirSync, readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const modules = createRequire(join(resolve(process.argv[2] ?? '.'), 'index.js'));
const { JSDOM } = modules('jsdom');
const { window } = new JSDOM('');
Object.assign(globalThis, { window, document: window.document });
const { default: mermaid } = await import(pathToFileURL(modules.resolve('mermaid')).href);

const pages = (folder) => readdirSync(folder, { withFileTypes: true }).flatMap((entry) => {
  const path = join(folder, entry.name);
  if (entry.isDirectory()) {
    return entry.name === 'tickets' ? [] : pages(path);
  }

  return entry.name.endsWith('.md') ? [path] : [];
});

let count = 0;
for (const page of ['README.md', ...pages('docs')]) {
  for (const [, diagram] of readFileSync(page, 'utf8').matchAll(/^```mermaid\n(.*?)^```/gms)) {
    count += 1;
    try {
      await mermaid.parse(diagram);
    } catch (error) {
      process.exitCode = 1;
      console.error(`${page}: ${diagram.split('\n', 1)[0]}\n${error.message}\n`);
    }
  }
}
console.log(`${count} diagrams read.`);
