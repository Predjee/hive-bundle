import assert from 'node:assert/strict';
import test from 'node:test';
import { bodyOf, differenceOf, factsOf, startOf, unitsFrom, withPage } from '../../packages/hive-core/assets/admin/warehouse/warehouseModel.js';

const mug = { item: 'm', label: 'Mug', places: [{ id: '1', code: 'A1-14', units: 6 }], onShelves: 6, forSale: 9, toSend: 1, withoutPlace: 4 };

test('a number is a whole one, and not less than there can be', () => {
  assert.deepEqual(['3', ' 3 ', '0', '-1', '1.5', '', 'x', null].map((value) => unitsFrom(value)), [3, 3, null, null, null, null, null, null]);
  assert.equal(unitsFrom('0', 0), 0);
});

test('nothing is sent while a place or a number is missing', () => {
  assert.equal(bodyOf('put-in', 'm', { place: ' ', units: '2', isNew: true }), null);
  assert.equal(bodyOf('put-in', 'm', { place: 'A1', units: '0', isNew: true }), null);
  assert.equal(bodyOf('move', 'm', { from: 'A1', to: '', units: '2' }), null);
  assert.deepEqual(bodyOf('put-in', 'm', { place: ' a1 ', units: '2', isNew: false }), { item: 'm', units: 2, place: 'a1', new: false });
  assert.deepEqual(bodyOf('move', 'm', { from: 'A1', to: 'A2', units: '2' }), { item: 'm', units: 2, from: 'A1', to: 'A2' });
  assert.deepEqual(bodyOf('count', 'm', { place: 'A1', units: '0' }), { item: 'm', units: 0, place: 'A1' });
});

test('goods that lie nowhere yet are what is put away first', () => {
  assert.deepEqual(startOf('put-in', mug), { place: 'A1-14', units: '4', isNew: false });
  assert.deepEqual(startOf('put-in', { ...mug, places: [], withoutPlace: 0 }), { place: '', units: '', isNew: true });
  assert.deepEqual(startOf('put-in', { ...mug, withoutPlace: null }), { place: 'A1-14', units: '', isNew: true });
  assert.deepEqual(startOf('move', mug, mug.places[0]), { from: 'A1-14', to: '', units: '6' });
  assert.deepEqual(startOf('count', mug, mug.places[0]), { place: 'A1-14', units: '6' });
});

test('a product says what is there, and what does not add up', () => {
  assert.deepEqual(factsOf(mug), [['on_shelves', 6], ['for_sale', 9], ['to_send', 1]]);
  assert.deepEqual(factsOf({ ...mug, forSale: null, toSend: 0 }), [['on_shelves', 6]]);
  assert.deepEqual([4, -2, 0, null].map((withoutPlace) => differenceOf({ withoutPlace })), [['without_place', 4], ['too_many', 2], null, null]);
});

test('a next page never shows a place twice', () => {
  assert.deepEqual(withPage([{ id: '1' }, { id: '2' }], [{ id: '2' }, { id: '3' }]).map(({ id }) => id), ['1', '2', '3']);
});
