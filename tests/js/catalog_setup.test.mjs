import assert from 'node:assert/strict';
import { test } from 'node:test';
import { TOP, destinationsOf, subtreeOf } from '../../packages/hive-core/assets/admin/catalog/categories/categoryOutline.js';
import { flagsOf, setupDescribers, summaryOf } from '../../packages/hive-core/assets/admin/catalog/setup/setupKinds.js';
import { describe, describeRecords } from '../../packages/hive-core/assets/admin/shared/records/recordRows.js';

const ROWS = [
  { id: 'clothing', path: 'Clothing', depth: 0, parentId: null },
  { id: 'tees', path: 'Clothing › T-shirts', depth: 1, parentId: 'clothing' },
  { id: 'long', path: 'Clothing › T-shirts › Long', depth: 2, parentId: 'tees' },
  { id: 'art', path: 'Wall art', depth: 0, parentId: null },
];

test('a branch is the category and everything below it, until the next one at its depth', () => {
  assert.deepEqual(subtreeOf(ROWS, 'tees'), ['tees', 'long']);
  assert.deepEqual(subtreeOf(ROWS, 'art'), ['art']);
  assert.deepEqual(subtreeOf(ROWS, 'gone'), []);
});

test('a category moves to the top or outside its own branch, never to where it already is', () => {
  assert.deepEqual(destinationsOf(ROWS, 'tees', 'Top').map((one) => one.value), [TOP, 'art']);
  assert.deepEqual(destinationsOf(ROWS, 'art', 'Top').map((one) => one.value), ['clothing', 'tees', 'long']);
  assert.equal(destinationsOf(ROWS, 'long', 'Top').find((one) => one.value === 'clothing').label, 'Clothing');
});

test('each setup list tells its rows in its own words', () => {
  const t = (key, parameters) => `${key} ${JSON.stringify(parameters)}`;

  assert.equal(summaryOf('product-types', { properties: 12, variesIn: 'Colour' }, t), 'properties_count_text {"count":12} · varies_in_text {"properties":"Colour"}');
  assert.equal(summaryOf('properties', { kind: 'Choice', tab: 'Specifications' }, t), 'Choice · Specifications');
  assert.equal(summaryOf('tabs', { properties: 0 }, t), 'properties_count_text {"count":0}');
  assert.deepEqual(flagsOf('properties', { translatable: true, filterable: false }), ['translatable']);
  assert.deepEqual(flagsOf('tabs', { translatable: true }), []);
});

test('a record is told by its part, or by the server', () => {
  const row = { id: 1, label: 'Colour', kind: 'Choice', filterable: true, sub: 'from the server' };
  assert.deepEqual(describe('hive_catalog_properties', row), { title: 'Colour', sub: 'from the server', badges: [] });
  describeRecords('hive_catalog_properties', setupDescribers((key) => key).hive_catalog_properties);
  assert.deepEqual(describe('hive_catalog_properties', row), { title: 'Colour', sub: 'Choice', badges: [{ text: 'column.filterable' }] });
});
