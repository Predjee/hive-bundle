import assert from 'node:assert/strict';
import { test } from 'node:test';
import { addedColumns, addedValueOf, axisText, countsStock, isSourced, stockOf, variantName, withChange } from '../../packages/hive-core/assets/admin/catalog/variants/variantTableModel.js';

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

test('what another slice adds is a column when its value is typed', () => {
  const added = { price: { type: 'text_line', label: 'Price', disabledCondition: 'true' }, weight: { type: 'number' }, tax: { type: 'single_select', label: 'Tax' } };

  assert.deepEqual(addedColumns(added, ['price', 'weight', 'tax', 'gone']), [
    { name: 'price', label: 'Price', type: 'text_line', locked: true },
    { name: 'weight', label: 'weight', type: 'number', locked: false },
  ]);
  assert.deepEqual(addedColumns({}, []), []);
});

test('an added field is empty for the value of the product', () => {
  assert.equal(addedValueOf({ type: 'text_line' }, '  '), null);
  assert.equal(addedValueOf({ type: 'text_line' }, ' 12,50 '), '12,50');
  assert.equal(addedValueOf({ type: 'number' }, '3'), 3);
});

test('variants that come from another system are named there', () => {
  assert.equal(isSourced({ sku: { type: 'text_line', disabledCondition: 'true' } }), true);
  assert.equal(isSourced({ sku: { type: 'text_line' } }), false);
  assert.equal(isSourced(undefined), false);
});

test('the stock column goes when another system counts', () => {
  assert.equal(countsStock({ stock: { type: 'number', visibleCondition: 'false' } }), false);
  assert.equal(countsStock({ stock: { type: 'number' } }), true);
});
