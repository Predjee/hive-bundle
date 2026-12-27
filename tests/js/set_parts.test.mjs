import assert from 'node:assert/strict';
import { test } from 'node:test';
import { partsOf, textOf, withPart, withUnits } from '../../packages/hive-core/assets/admin/catalog/fields/setPartsText.js';

test('a line without a number is one of it', () => {
  assert.deepEqual(partsOf('2 x MUG-1\n\nTEA; 3× X-1'), [{ units: 2, sku: 'MUG-1' }, { units: 1, sku: 'TEA' }, { units: 3, sku: 'X-1' }]);
  assert.deepEqual(partsOf(null), []);
  assert.equal(textOf(partsOf('TEA\n2 x MUG-1')), '1 x TEA\n2 x MUG-1');
});

test('adding what is in the set makes it one more', () => {
  assert.equal(textOf(withPart(partsOf('2 x MUG-1'), 'mug-1')), '3 x MUG-1');
  assert.equal(textOf(withPart([], 'TEA')), '1 x TEA');
  assert.equal(textOf(withUnits(partsOf('TEA'), 'TEA', '0')), '1 x TEA');
});
