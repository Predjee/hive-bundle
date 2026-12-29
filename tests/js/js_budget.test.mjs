import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';

// What a visitor's browser loads per kind of page, as controllers load only where they are used. AssetMapper serves these modules
// unchanged apart from import paths, so the sources are the measure.
const CART_ONLY = ['shop/cart_controller.js', 'shop/cart_fit_controller.js'];
const CHOOSING_ONLY = ['submission/calendar_controller.js', 'submission/count_controller.js', 'submission/count.js'];
const BUDGETS = {
  form: { uses: (file) => ['submission', 'pricing'].includes(folderOf(file)) && !CHOOSING_ONLY.includes(file), bytes: 15 * 1024 },
  // On top of the form, where people choose a day in a calendar or a number of each.
  choosing: { uses: (file) => CHOOSING_ONLY.includes(file), bytes: 2 * 1024 },
  list: { uses: (file) => folderOf(file) === 'list', bytes: 3 * 1024 },
  catalogue: { uses: (file) => ['catalog', 'shop'].includes(folderOf(file)) && !CART_ONLY.includes(file), bytes: 8 * 1024 },
  cart: { uses: (file) => [...CART_ONLY, 'shop/cart_count_controller.js', 'shop/cart_units.js', 'catalog/live_search.js', 'catalog/fit_memory.js'].includes(file), bytes: 4 * 1024 },
};
const ASSETS = new URL('../../assets/', import.meta.url);
const CONTROLLERS = new URL('controllers/', ASSETS);

const modules = (directory) =>
  readdirSync(fileURLToPath(directory), { recursive: true }).filter((file) => file.endsWith('.js'));

const folderOf = (file) => file.split(/[\\/]/)[0];

for (const [page, { uses, bytes }] of Object.entries(BUDGETS)) {
  test(`the website JavaScript of the bundle stays within ${bytes / 1024} kB gzip per ${page} page`, () => {
    const sizes = modules(CONTROLLERS).filter(uses).map((file) => ({
      file,
      gzip: gzipSync(readFileSync(new URL(file, CONTROLLERS)), { level: 9 }).length,
    }));
    const total = sizes.reduce((sum, { gzip }) => sum + gzip, 0);

    assert.ok(total <= bytes, `${total} bytes gzip exceeds ${bytes}: ${sizes.map(({ file, gzip }) => `${file} ${gzip}`).join(', ')}`);
  });
}

test('every website controller has a budget', () => {
  assert.deepEqual(modules(CONTROLLERS).filter((file) => !Object.values(BUDGETS).some(({ uses }) => uses(file))), []);
});

test('every website controller loads lazily', () => {
  const { controllers } = JSON.parse(readFileSync(new URL('package.json', ASSETS), 'utf8')).symfony;

  for (const [name, controller] of Object.entries(controllers)) {
    assert.equal(controller.fetch, 'lazy', `${name} must use "fetch": "lazy"`);
  }
});
