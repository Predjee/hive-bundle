import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';

const ADMIN = new URL('../../assets/admin/', import.meta.url);

// Sulu's admin build reads .scss with PostCSS, which only knows /* */; a // comment breaks the build of every site.
test('stylesheets of the admin have no line comments', () => {
  const found = readdirSync(fileURLToPath(ADMIN), { recursive: true })
    .map((file) => file.split('\\').join('/'))
    .filter((file) => file.endsWith('.scss') && !file.includes('node_modules/'))
    .filter((file) => /^\s*\/\/|;\s*\/\//m.test(readFileSync(new URL(file, ADMIN), 'utf8')));

  assert.deepEqual(found, []);
});
