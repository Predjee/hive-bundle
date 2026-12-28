import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
  NO_FILTERS, filterParameters, filterTokens, isFiltering, rowBadges, rowSummary, scopeOf, stockText, toggleOption, withinGroups, withoutToken,
} from '../../assets/admin/catalog/products/productListState.js';

const GROUPS = [
  { key: 'productType', label: 'Product type', options: [{ value: 't1', label: 'Poster' }, { value: 't2', label: 'Mug' }] },
  { key: 'property_colour', label: 'Colour', options: [{ value: 'red', label: 'Red' }] },
];

test('no filters send nothing and show no token', () => {
  assert.equal(isFiltering(NO_FILTERS), false);
  assert.deepEqual(filterParameters(NO_FILTERS), []);
  assert.deepEqual(filterTokens(NO_FILTERS, GROUPS), []);
});

test('options are ticked per group and go into the request as the list reads them', () => {
  let filters = toggleOption(toggleOption(NO_FILTERS, 'productType', 't1'), 'productType', 't2');
  filters = toggleOption(filters, 'property_colour', 'red');

  assert.deepEqual(filterParameters(filters), [['filter[productType][]', 't1'], ['filter[productType][]', 't2'], ['filter[property_colour][]', 'red']]);
  assert.deepEqual(toggleOption(toggleOption(filters, 'property_colour', 'red'), 'productType', 't1'), { productType: ['t2'] });
  assert.deepEqual(NO_FILTERS, {}, 'The empty filters are never changed.');
});

test('each group is one token, and removing it clears that group only', () => {
  const filters = { productType: ['t1', 't2'], property_colour: ['red'] };

  assert.deepEqual(filterTokens(filters, GROUPS), [
    { id: 'productType', label: 'Product type: Poster, Mug' },
    { id: 'property_colour', label: 'Colour: Red' },
  ]);
  assert.deepEqual(withoutToken(filters, 'productType'), { property_colour: ['red'] });
});

test('an option the panel no longer offers is no filter', () => {
  assert.deepEqual(withinGroups({ productType: ['gone', 't1'], category: ['c'] }, GROUPS), { productType: ['t1'] });
});

test('changing many and exporting reach what the view, the filters and the search show', () => {
  assert.deepEqual(scopeOf({ chip: 'incomplete', filters: { productType: ['t1'] }, search: 'mug' }), { ids: [], filter: { productType: ['t1'], complete: 'no' }, search: 'mug' });
  assert.deepEqual(scopeOf({ chip: 'disabled', filters: {}, search: '' }), { ids: [], filter: { enabled: 'no' }, search: null });
  assert.deepEqual(scopeOf({ chip: 'all', filters: {}, search: '' }), { ids: [], filter: {}, search: null });
  assert.deepEqual(scopeOf({ chip: 'sold_out', filters: {}, search: '' }), { ids: [], filter: { stock: ['sold_out'] }, search: null });
});

test('a product shows switched off and incomplete as flags, and nothing when fine', () => {
  assert.deepEqual(rowBadges({ enabled: false, complete: false, filled: 8, required: 10 }), [{ kind: 'disabled' }, { kind: 'incomplete', filled: 8, required: 10 }]);
  assert.deepEqual(rowBadges({ enabled: true, complete: true, filled: 10, required: 10 }), []);
  assert.deepEqual(rowBadges({ enabled: true, complete: true, stock: 'sold_out', onHand: 0 }), [{ kind: 'sold_out' }]);
  assert.deepEqual(rowBadges({ enabled: true, complete: true, stock: 'sold_out', onHand: 0, comesLater: true }), [{ kind: 'later' }], 'sold with a delivery time');
  assert.deepEqual(rowBadges({ enabled: true, complete: true, stock: 'low', onHand: 40, lowLeft: 2 }), [{ kind: 'low', left: 2 }]);
  assert.deepEqual(scopeOf({ chip: 'low', filters: {}, search: '' }).filter, { stock: ['low'] });
  assert.deepEqual(rowBadges({ enabled: true, complete: true, stock: null, onHand: 40 }), []);
});

test('an incomplete product names what it lacks, or that no variant is complete yet', () => {
  assert.deepEqual(rowBadges({ complete: false, filled: 1, required: 2, missing: ['Description'] }), [{ kind: 'missing', names: 'Description', more: 0 }]);
  assert.deepEqual(rowBadges({ complete: false, filled: 0, required: 4, missing: ['A', 'B', 'C', 'D'] }), [{ kind: 'missing', names: 'A, B', more: 2 }]);
  assert.deepEqual(rowBadges({ complete: false, filled: 2, required: 2, missing: [] }), [{ kind: 'no_variant' }]);
});

test('a row reads as article number, type and variants, leaving out what is missing', () => {
  const variants = (count) => `${count} variants`;

  assert.equal(rowSummary({ sku: 'P-1', productType: 'Poster', variants: 3 }, variants), 'P-1 · Poster · 3 variants');
  assert.equal(rowSummary({ sku: null, productType: 'Mug', variants: 0 }, variants), 'Mug');
  assert.equal(rowSummary({}, variants), null);
});

test('a row says how many are left, unless nobody counts or its flag says it already', () => {
  const inStock = (count) => `${count} in stock`;

  assert.equal(stockText({ onHand: 12, stock: null }, inStock), '12 in stock');
  assert.equal(stockText({ onHand: null, stock: null }, inStock), null);
  assert.equal(stockText({ onHand: 0, stock: 'sold_out' }, inStock), null);
  assert.equal(stockText({ onHand: 2, stock: 'low', lowLeft: 2 }, inStock), null);
});
