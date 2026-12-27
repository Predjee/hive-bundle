import assert from 'node:assert/strict';
import { test } from 'node:test';
import { formListQuery } from '../../packages/hive-core/assets/admin/form/list/formListRequests.js';

test('the forms list asks the columns it shows, by title, and searches titles only when searching', () => {
  const all = new URLSearchParams(formListQuery('page=1&limit=30', null));
  assert.equal(all.get('fields'), 'id,title,places,status');
  assert.equal(all.get('sortBy'), 'title');
  assert.equal(all.has('searchFields'), false);
  assert.equal(all.has('kind'), false);

  const found = new URLSearchParams(formListQuery('page=1&limit=30&search=walk', 'event'));
  assert.equal(found.get('searchFields'), 'title');
  assert.equal(found.get('kind'), 'event');
});
