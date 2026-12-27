import assert from 'node:assert/strict';
import { test } from 'node:test';
import { narrowed, remember, remembered } from '../../packages/hive-core/assets/controllers/catalog/fit_memory.js';

function storage(content = {}) {
  const kept = { ...content };

  return { getItem: (key) => kept[key] ?? null, setItem: (key, value) => { kept[key] = value; } };
}

test('what a visitor has is remembered per property and can be forgotten', () => {
  const kept = storage();
  remember(kept, 'fits', 'golf');
  remember(kept, 'cartridge_for', 'laser');
  assert.equal(remembered(kept, 'fits'), 'golf');
  remember(kept, 'fits', null);
  assert.equal(remembered(kept, 'fits'), null);
  assert.equal(remembered(kept, 'cartridge_for'), 'laser');
});

test('a browser that keeps nothing, or something else, asks again', () => {
  assert.equal(remembered(undefined, 'fits'), null);
  assert.equal(remembered(storage({ hive_fit: '{broken' }), 'fits'), null);
  assert.equal(remembered(storage({ hive_fit: '[1]' }), 'fits'), null);
  assert.equal(remembered(storage({ hive_fit: '{"fits":{"a":1}}' }), 'fits'), null);
  const full = { getItem: () => null, setItem: () => { throw new Error('full'); } };
  assert.doesNotThrow(() => remember(full, 'fits', 'golf'));
});

test('a list is narrowed once and never against the visitor', () => {
  assert.equal(narrowed('https://shop.test/brakes?sort=name&page=3', 'fits', 'golf'), 'https://shop.test/brakes?sort=name&fit%5Bfits%5D=golf');
  assert.equal(narrowed('https://shop.test/brakes', 'fits', null), null);
  assert.equal(narrowed('https://shop.test/brakes?fit%5Bfits%5D=all', 'fits', 'golf'), null);
});
