import assert from 'node:assert/strict';
import test from 'node:test';
import { labelOf } from '../../packages/hive-core/assets/admin/shared/help/screenTitle.js';

const menu = [{ label: 'Forms', view: 'forms' }, { label: 'Shop', items: [{ label: 'Delivery', view: 'delivery' }] }];

test('a screen of the menu has its name there as title', () => {
  assert.equal(labelOf(menu, 'forms'), 'Forms');
  assert.equal(labelOf(menu, 'delivery'), 'Delivery');
});

test('a screen that is not in the menu has none', () => {
  assert.equal(labelOf(menu, 'delivery_edit'), null);
  assert.equal(labelOf([], undefined), null);
  assert.equal(labelOf(menu, undefined), null);
});
