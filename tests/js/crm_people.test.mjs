import assert from 'node:assert/strict';
import { test } from 'node:test';
import { activityBadge } from '../../packages/hive-core/assets/admin/crm/activityState.js';
import { canSearch, choicesOf, peopleEndpoint } from '../../packages/hive-core/assets/admin/crm/people.js';

test('a search starts at two letters', () => {
  assert.equal(canSearch(' j '), false);
  assert.equal(canSearch('ja'), true);
  assert.equal(peopleEndpoint(' jan & co '), '/admin/api/hive/people?search=jan%20%26%20co');
});

test('a contact is never merged with itself', () => {
  assert.deepEqual(choicesOf({ people: [{ id: '1' }, { id: '2' }] }, '1'), [{ id: '2' }]);
  assert.deepEqual(choicesOf({ people: [{ id: '1' }, { id: '2' }] }, 1), [{ id: '2' }]);
  assert.deepEqual(choicesOf(null), []);
});

test('only money and cancelling get a badge', () => {
  assert.deepEqual(activityBadge({ status: 'completed', orderState: 'paid' }), { kind: 'order', status: 'paid' });
  assert.deepEqual(activityBadge({ status: 'cancelled', orderState: null }), { kind: 'order', status: 'cancelled' });
  assert.equal(activityBadge({ status: 'completed', orderState: null }), null);
});
