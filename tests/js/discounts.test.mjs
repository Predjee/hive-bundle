import assert from 'node:assert/strict';
import { test } from 'node:test';
import { factsOf, rowSummary, standingOf, usesLine } from '../../packages/hive-core/assets/admin/discount/codes/discountListState.js';

test('a row stands where the server says, and an unknown standing shows no badge', () => {
  assert.equal(standingOf({ standing: 'ended' }), 'ended');
  assert.equal(standingOf({ standing: 'archived' }), null);
  assert.equal(standingOf(null), null);
});

test('a row reads as its kind and discount, leaving out what is missing', () => {
  assert.equal(rowSummary({ kindLabel: 'One code for everyone', discount: '10%' }), 'One code for everyone · 10%');
  assert.equal(rowSummary({ kindLabel: '', discount: null }), null);
});

test('the pane lists only the facts a discount has, with dates as days', () => {
  const row = { kindLabel: 'A personal code per person', discount: '€ 5,00', validFrom: null, validUntil: '2027-01-31T23:59:59+01:00', uses: '20 codes: 3 used, 17 left', forms: 'All forms' };

  assert.deepEqual(factsOf(row, () => '31 Jan 2027'), [
    ['kind', 'A personal code per person'],
    ['discount', '€ 5,00'],
    ['valid_until', '31 Jan 2027'],
    ['uses', '20 codes: 3 used, 17 left'],
    ['forms', 'All forms'],
  ]);
  assert.deepEqual(factsOf(null, () => ''), []);
});

test('a single code names its uses; a series says them in its own sentence', () => {
  const t = (key, parameters) => `${key} ${parameters.uses}`;

  assert.equal(usesLine({ kind: 'code', uses: '0' }, t), 'uses_line 0');
  assert.equal(usesLine({ kind: 'series', uses: '20 codes: 3 used, 17 left' }, t), '20 codes: 3 used, 17 left');
  assert.equal(usesLine({ kind: 'code', uses: '' }, t), null);
});
