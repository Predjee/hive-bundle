import assert from 'node:assert/strict';
import { test } from 'node:test';
import { countQuery, decodeScope, encodeScope, scopeFromList } from '../../assets/admin/catalog/bulk/bulkScope.js';
import { isFinished, progressOf } from '../../assets/admin/catalog/jobs/jobState.js';

test('ticked products win over the list filters', () => {
  assert.deepEqual(scopeFromList([3, 'a'], { productType: ['t'] }, 'red'), { ids: ['3', 'a'], filter: {}, search: null });
});

test('without ticked products the search and the set filters are taken', () => {
  assert.deepEqual(scopeFromList([], { productType: ['t'], enabled: undefined, category: '' }, '  red '), { ids: [], filter: { productType: ['t'] }, search: 'red' });
});

test('a scope survives the router and a broken one is empty', () => {
  const scope = { ids: [], filter: { enabled: ['no'] }, search: 'mug' };

  assert.deepEqual(decodeScope(encodeScope(scope)), scope);
  assert.deepEqual(decodeScope('{oops'), { ids: [], filter: {}, search: null });
});

test('the count asks for the same products the change will reach', () => {
  const query = new URLSearchParams(countQuery({ ids: [], filter: { productType: ['a', 'b'] }, search: 'red' }, 'nl'));

  assert.deepEqual(query.getAll('filter[productType][]'), ['a', 'b']);
  assert.equal(query.get('search'), 'red');
  assert.equal(query.get('locale'), 'nl');
});

test('progress runs from nothing to done', () => {
  assert.equal(progressOf({ total: 4, done: 1 }), 0.25);
  assert.equal(progressOf({ total: 0, done: 0 }), 1);
  assert.equal(isFinished({ status: 'running' }), false);
});
