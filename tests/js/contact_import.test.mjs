import test from 'node:test';
import assert from 'node:assert/strict';
import { choose, doneRows, hasEmail, together } from '../../packages/hive-core/assets/admin/crm/import/importModel.js';

test('a column means one thing', () => {
  assert.deepEqual(choose(['email', '', 'city'], 1, 'email'), ['', 'email', 'city']);
  assert.deepEqual(choose(['', '', 'city'], 2, ''), ['', '', '']);
  assert.equal(hasEmail(['', 'city']), false);
});

test('the parts are added up', () => {
  const total = together(together(null, { counts: { added: 2, no_email: 1 }, without: [3] }), { counts: { known: 4 }, without: [] });

  assert.deepEqual(total, { counts: { added: 2, completed: 0, known: 4, no_email: 1 }, without: [3] });
  assert.equal(doneRows(total), 7);
  assert.equal(doneRows(null), 0);
});
