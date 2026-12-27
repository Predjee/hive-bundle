import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';

// What a visitor's browser loads per kind of page, as controllers load only where they are used. AssetMapper serves these modules
// unchanged apart from import paths, so the sources are the measure.
const BUDGETS = {
  form: { folders: ['submission', 'pricing'], bytes: 15 * 1024 },
  catalogue: { folders: ['catalog', 'shop'], bytes: 8 * 1024 },
};
const ASSETS = new URL('../../packages/hive-core/assets/', import.meta.url);
const CONTROLLERS = new URL('controllers/', ASSETS);

const modules = (directory) =>
  readdirSync(fileURLToPath(directory), { recursive: true }).filter((file) => file.endsWith('.js'));

const folderOf = (file) => file.split(/[\\/]/)[0];

for (const [page, { folders, bytes }] of Object.entries(BUDGETS)) {
  test(`the website JavaScript of the bundle stays within ${bytes / 1024} kB gzip per ${page} page`, () => {
    const sizes = modules(CONTROLLERS).filter((file) => folders.includes(folderOf(file))).map((file) => ({
      file,
      gzip: gzipSync(readFileSync(new URL(file, CONTROLLERS)), { level: 9 }).length,
    }));
    const total = sizes.reduce((sum, { gzip }) => sum + gzip, 0);

    assert.ok(total <= bytes, `${total} bytes gzip exceeds ${bytes}: ${sizes.map(({ file, gzip }) => `${file} ${gzip}`).join(', ')}`);
  });
}

test('every website controller has a budget', () => {
  const counted = Object.values(BUDGETS).flatMap(({ folders }) => folders);

  assert.deepEqual(modules(CONTROLLERS).filter((file) => !counted.includes(folderOf(file))), []);
});

test('every website controller loads lazily', () => {
  const { controllers } = JSON.parse(readFileSync(new URL('package.json', ASSETS), 'utf8')).symfony;

  for (const [name, controller] of Object.entries(controllers)) {
    assert.equal(controller.fetch, 'lazy', `${name} must use "fetch": "lazy"`);
  }
});
