import assert from 'node:assert/strict';
import { test } from 'node:test';
import { axisText, stockOf, variantName, withChange } from '../../assets/admin/catalog/variants/variantTableModel.js';

const form = {
  value_colour: { options: { values: { value: [{ name: 'r', title: 'Red' }, { name: 'b', title: 'Blue' }] } } },
  value_organic: {},
};
const words = { yes: 'Yes', no: 'No', none: '–' };

test('a variant reads as its values in axis order', () => {
  assert.equal(variantName(form, ['value_colour', 'value_organic'], { value_colour: 'b', value_organic: true }, words), 'Blue · Yes');
  assert.equal(axisText(form, 'value_colour', 'gone', words), '–');
});

test('stock is empty for not counted, a whole number otherwise, and refuses the rest', () => {
  assert.equal(stockOf(' '), null);
  assert.equal(stockOf('12'), 12);
  assert.equal(stockOf('-1'), undefined);
  assert.equal(stockOf('1.5'), undefined);
});

test('a change touches one variant only', () => {
  const variants = [{ sku: 'A' }, { sku: 'B' }];

  assert.deepEqual(withChange(variants, 1, 'sku', 'C'), [{ sku: 'A' }, { sku: 'C' }]);
  assert.deepEqual(variants, [{ sku: 'A' }, { sku: 'B' }]);
});
