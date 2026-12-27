import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
  ALL_VIEW,
  appendPage,
  debounce,
  emptyStateOf,
  hasMore,
  listQuery,
  moveSelection,
  nextAfterRemoval,
  selectionFromAttribute,
  viewsOf,
} from '../../packages/hive-core/assets/admin/shared/workspace/workspaceState.js';

const ids = ['a', 'b', 'c'];

test('arrow keys move one row and stop at the edges', () => {
  assert.equal(moveSelection(ids, 'a', 1), 'b');
  assert.equal(moveSelection(ids, 'b', -1), 'a');
  assert.equal(moveSelection(ids, 'c', 1), 'c');
  assert.equal(moveSelection(ids, 'a', -1), 'a');
});

test('without a selection down starts at the top and up at the bottom', () => {
  assert.equal(moveSelection(ids, null, 1), 'a');
  assert.equal(moveSelection(ids, 'gone', -1), 'c');
  assert.equal(moveSelection([], null, 1), null);
});

test('the selection comes from the URL attribute only when it is an id', () => {
  assert.equal(selectionFromAttribute('a'), 'a');
  assert.equal(selectionFromAttribute(''), null);
  assert.equal(selectionFromAttribute(undefined), null);
  assert.equal(selectionFromAttribute(42), null);
});

test('a next page adds only rows that are not shown yet', () => {
  const rows = appendPage([{ id: 'a' }, { id: 'b' }], [{ id: 'b' }, { id: 'c' }]);

  assert.deepEqual(rows.map((row) => row.id), ['a', 'b', 'c']);
  assert.equal(hasMore(rows, 3), false);
  assert.equal(hasMore(rows, 4), true);
});

test('the list request leaves out the default chip and an empty search', () => {
  assert.equal(listQuery({ page: 1, limit: 30, chip: ALL_VIEW, search: '' }), 'page=1&limit=30');
  assert.equal(listQuery({ page: 2, limit: 30, chip: 'to_do', search: 'an@example.test' }), 'page=2&limit=30&chip=to_do&search=an%40example.test');
  assert.equal(
    listQuery({ page: 1, limit: 30, chip: ALL_VIEW, search: '', filters: [['filter[answers][s::ticket][]', 'adult'], ['filter[answers][s::ticket][]', 'child']] }),
    'page=1&limit=30&filter%5Banswers%5D%5Bs%3A%3Aticket%5D%5B%5D=adult&filter%5Banswers%5D%5Bs%3A%3Aticket%5D%5B%5D=child',
  );
});

test('an empty form and an empty filter get different empty states', () => {
  const none = [{ key: ALL_VIEW, count: 0 }];
  const some = [{ key: ALL_VIEW, count: 4 }];

  assert.equal(emptyStateOf({ rows: [], counts: none, chip: ALL_VIEW, search: '' }), 'none');
  assert.equal(emptyStateOf({ rows: [], counts: some, chip: 'refunded', search: '' }), 'filtered');
  assert.equal(emptyStateOf({ rows: [], counts: none, chip: 'to_do', search: '' }), 'none', 'A list that opens on another view than all.');
  assert.equal(emptyStateOf({ rows: [], counts: none, chip: ALL_VIEW, search: 'x' }), 'filtered');
  assert.equal(emptyStateOf({ rows: [], counts: none, chip: ALL_VIEW, search: '', filtering: true }), 'filtered');
  assert.equal(emptyStateOf({ rows: [{ id: 'a' }], counts: some, chip: ALL_VIEW, search: '' }), null);
});

test('the pane follows only after the keys pause, and a cancelled call never runs', () => {
  const pending = new Map();
  let next = 0;
  const timers = {
    setTimeout: (fn, ms) => {
      pending.set(++next, { fn, ms });
      return next;
    },
    clearTimeout: (handle) => pending.delete(handle),
  };
  const calls = [];
  const follow = debounce((id) => calls.push(id), 150, timers);

  follow('a');
  follow('b');
  follow('c');
  assert.equal(pending.size, 1);
  const [[handle, timer]] = pending;
  assert.equal(timer.ms, 150);
  pending.delete(handle);
  timer.fn();
  assert.deepEqual(calls, ['c']);

  follow('d');
  follow.cancel();
  assert.equal(pending.size, 0);
  assert.deepEqual(calls, ['c']);
});

test('debounce calls the timer functions without a receiver, as browsers require', () => {
  const calls = [];
  const timers = {
    setTimeout(callback) {
      assert.equal(this, undefined);
      calls.push('scheduled');
      callback();
      return 1;
    },
    clearTimeout() {
      assert.equal(this, undefined);
    },
  };
  const later = debounce(() => calls.push('ran'), 10, timers);

  later();
  later.cancel();

  assert.deepEqual(calls, ['scheduled', 'ran']);
});

test('after a removal the next row is chosen, or the one before at the end', () => {
  assert.equal(nextAfterRemoval(ids, 'a'), 'b');
  assert.equal(nextAfterRemoval(ids, 'c'), 'b');
  assert.equal(nextAfterRemoval(['a'], 'a'), null);
});

test('the counts become view chips', () => {
  assert.deepEqual(viewsOf([{ key: 'all', label: 'All', count: 3 }]), [{ id: 'all', label: 'All', count: 3 }]);
});

test('an ended login is told apart from any other failure', async () => {
  const { ListRequestError, failureOf, listJson } = await import('../../packages/hive-core/assets/admin/shared/workspace/listResponse.js');
  const answer = (status, body) => ({ ok: status < 400, status, json: () => Promise.resolve(body) });

  assert.equal(failureOf(new ListRequestError(401)), 'session');
  assert.equal(failureOf(new ListRequestError(500)), 'load');
  assert.equal(failureOf(new TypeError('Failed to fetch')), 'load');
  await assert.rejects(listJson(answer(401, { message: 'Unauthorized' })), (error) => error.status === 401 && error.message === 'Unauthorized');
  assert.deepEqual(await listJson(answer(200, { total: 1 })), { total: 1 });
});
