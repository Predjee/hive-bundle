import assert from 'node:assert/strict';
import test from 'node:test';
import { counted, currentOf, done, firstRound, nextBox, percentOf, productOf, scanned, stateOf, toDo, unitsOf } from '../../packages/hive-core/assets/admin/picking/pickingModel.js';

const mug = { key: 'm', number: 'MUG-1', barcode: '0712345678904', units: 3, picked: 2, settled: false, label: 'Mug', boxes: [{ box: 1, units: 2, picked: 2 }, { box: 2, units: 1, picked: 0 }] };
const cap = { key: 'c', number: null, barcode: null, units: 1, picked: 1, settled: true, label: 'Cap', boxes: [{ box: 2, units: 1, picked: 1 }] };

test('a round starts with the oldest orders', () => {
  assert.deepEqual(firstRound([{ id: 'a' }, { id: 'b' }, { id: 'c' }], 2), ['a', 'b']);
});

test('a scanner finds a product by barcode, with or without its first zero, or article number', () => {
  assert.equal(productOf([cap, mug], '712345678904'), mug);
  assert.equal(productOf([cap, mug], '0712345678904'), mug);
  assert.equal(productOf([cap, mug], ' mug-1 '), mug);
  assert.equal(productOf([cap, mug], ''), null);
  assert.equal(productOf([cap, mug], '000'), null);
});

test('a scan adds one unit to the first box that lacks it', () => {
  assert.deepEqual(scanned([cap, mug], 'MUG-1'), { product: mug, refusal: null, box: 2, units: 3 });
  assert.equal(nextBox(cap), null);
  assert.equal(scanned([{ ...mug, picked: 3, boxes: [{ box: 1, units: 3, picked: 3 }] }], 'mug-1').refusal, 'enough');
  assert.equal(scanned([mug], 'other').refusal, 'unknown');
});

test('what somebody chose comes first, else the next one past the shelves', () => {
  assert.equal(currentOf([mug, cap], 'c'), cap);
  assert.equal(currentOf([mug, cap], 'gone'), mug);
  assert.equal(currentOf([], null), null);
});

test('what is done stands apart from what is to do', () => {
  assert.deepEqual(toDo([cap, mug]), [mug]);
  assert.deepEqual(done([cap, mug]), [cap]);
  assert.deepEqual(unitsOf([cap, mug]), { units: 4, picked: 3 });
  assert.equal(percentOf({ units: 4, picked: 3 }), 75);
  assert.equal(percentOf({ units: 0, picked: 0 }), 100);
});

test('a number somebody typed stays between nothing and what there should be', () => {
  assert.deepEqual(['2', '9', '-1', 'x', ''].map((value) => counted(value, 3)), [2, 3, 0, 0, 0]);
});

test('a box says what it waits for', () => {
  assert.equal(stateOf({ ended: true, picked: true, complete: true }), 'ended');
  assert.equal(stateOf({ ended: false, picked: false, complete: false }), 'picking');
  assert.equal(stateOf({ ended: false, picked: true, complete: false, goods: [{ picked: 0 }, { picked: 1 }] }), 'short');
  assert.equal(stateOf({ ended: false, picked: true, complete: false, goods: [{ picked: 0 }] }), 'empty');
  assert.equal(stateOf({ ended: false, picked: true, complete: true }), 'ready');
});
