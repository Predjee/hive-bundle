import assert from 'node:assert/strict';
import { test } from 'node:test';
import { boxesOf, handlesOf, percentOf } from '../../packages/hive-core/assets/controllers/catalog/range_slider.js';

test('the handles start at the ends, follow the boxes and stay within the values found', () => {
  assert.deepEqual(handlesOf('', '', 96, 320), [96, 320]);
  assert.deepEqual(handlesOf('150', '', 96, 320), [150, 320]);
  assert.deepEqual(handlesOf('10', '999', 96, 320), [96, 320]);
  assert.deepEqual(handlesOf('300', '200', 96, 320), [200, 300], 'Crossed boxes do not cross the handles.');
  assert.deepEqual(handlesOf('abc', '', 96, 320), [96, 320]);
});

test('a box stays empty while its handle sits at the end, so the filter only narrows once moved', () => {
  assert.deepEqual(boxesOf(96, 320, 96, 320), ['', '']);
  assert.deepEqual(boxesOf(120, 300, 96, 320), ['120', '300']);
});

test('the track colours between the handles', () => {
  assert.equal(percentOf(96, 96, 320), 0);
  assert.equal(percentOf(320, 96, 320), 100);
  assert.equal(percentOf(208, 96, 320), 50);
  assert.equal(percentOf(5, 5, 5), 0);
});
