import assert from 'node:assert/strict';
import { test } from 'node:test';
import { generationCount, inAxisOrder, newCombinations } from '../../packages/hive-core/assets/admin/catalog/variants/variantsModel.js';

const axes = [
  { code: 'colour', values: [{ id: 'r', code: 'red', label: 'Red' }, { id: 'b', code: 'blue', label: 'Blue' }] },
  { code: 'size', values: [{ id: 's', code: 's', label: 'S' }, { id: 'm', code: 'm', label: 'M' }] },
];

test('the count says how many variants a choice makes and how many exist', () => {
  const variants = [{ axes: { colour: 'r', size: 's' } }];

  assert.deepEqual(generationCount(axes, { colour: ['red', 'blue'], size: ['s', 'm'] }, variants), { total: 4, existing: 1, made: 3 });
});

test('an axis without a choice makes nothing', () => {
  assert.deepEqual(generationCount(axes, { colour: ['red'] }, []), { total: 0, existing: 0, made: 0 });
});

test('chosen values keep the order of the axis', () => {
  assert.deepEqual(inAxisOrder(axes[0], { colour: ['blue', 'red'] }), { colour: ['red', 'blue'] });
});

test('unknown codes choose nothing, and a variant counts once whatever else it holds', () => {
  const variants = [{ axes: { colour: 'b', size: 'm', material: 'x' } }, { axes: { colour: 'b', size: 'gone' } }];

  assert.deepEqual(generationCount(axes, { colour: ['blue', 'green'], size: ['m'] }, variants), { total: 1, existing: 1, made: 0 });
});

test('the first new combinations are named by their codes, existing ones left out', () => {
  const variants = [{ axes: { colour: 'r', size: 's' } }];

  assert.deepEqual(newCombinations(axes, { colour: ['red', 'blue'], size: ['s', 'm'] }, variants, 2), [['red', 'm'], ['blue', 's']]);
});
