import assert from 'node:assert/strict';
import { test } from 'node:test';
import { unitsIn } from '../../packages/hive-core/assets/controllers/shop/cart_units.js';

test('the number of units comes from its own cookie only', () => {
  assert.equal(unitsIn('a=1; hive_cart_units=12; b=2', 'hive_cart_units'), 12);
  assert.equal(unitsIn('my_hive_cart_units=3', 'hive_cart_units'), 0);
  assert.equal(unitsIn('', 'hive_cart_units'), 0);
});

test('anything that is no number counts as an empty cart', () => {
  assert.equal(unitsIn('hive_cart_units=<b>', 'hive_cart_units'), 0);
  assert.equal(unitsIn('hive_cart_units=-4', 'hive_cart_units'), 0);
});
