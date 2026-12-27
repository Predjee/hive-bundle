import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';

const ADMIN = new URL('../../packages/hive-core/assets/admin/', import.meta.url);

// Sulu's admin build reads .scss with PostCSS, which only knows /* */; a // comment breaks the build of every site.
test('stylesheets of the admin have no line comments', () => {
  const found = readdirSync(fileURLToPath(ADMIN), { recursive: true })
    .map((file) => file.split('\\').join('/'))
    .filter((file) => file.endsWith('.scss') && !file.includes('node_modules/'))
    .filter((file) => /^\s*\/\/|;\s*\/\//m.test(readFileSync(new URL(file, ADMIN), 'utf8')));

  assert.deepEqual(found, []);
});

// `minmax(280px, 1fr)` keeps its 280 pixels where the column is narrower, so on a phone the cards stick out of the page.
test('a grid that fits its columns never gets wider than its place', () => {
  const root = new URL('../../packages/hive-core/assets/', import.meta.url);
  const found = readdirSync(fileURLToPath(root), { recursive: true })
    .map((file) => file.split('\\').join('/'))
    .filter((file) => /\.s?css$/.test(file) && !file.includes('node_modules/'))
    .filter((file) => /auto-(?:fit|fill), minmax\(\d+px/.test(readFileSync(new URL(file, root), 'utf8')));

  assert.deepEqual(found, []);
});
