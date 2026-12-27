import assert from 'node:assert/strict';
import { test } from 'node:test';
import { isPeriod, mayMissOrders, periodOf, PERIODS, reportQuery } from '../../packages/hive-core/assets/admin/ordering/report/salesPeriods.js';

test('a period runs from its first to its last day, also over the turn of a year', () => {
  const january = new Date(2027, 0, 15);

  assert.deepEqual(periodOf('this_month', january), { from: '2027-01-01', until: '2027-01-31' });
  assert.deepEqual(periodOf('last_month', january), { from: '2026-12-01', until: '2026-12-31' });
  assert.deepEqual(periodOf('this_quarter', january), { from: '2027-01-01', until: '2027-03-31' });
  assert.deepEqual(periodOf('last_quarter', january), { from: '2026-10-01', until: '2026-12-31' });
  assert.deepEqual(periodOf('last_year', january), { from: '2026-01-01', until: '2026-12-31' });
  assert.deepEqual(periodOf('last_month', new Date(2028, 2, 31)), { from: '2028-02-01', until: '2028-02-29' });
  assert.ok(PERIODS.every((key) => isPeriod(periodOf(key, january))));
  assert.equal(periodOf('custom'), null);
});

test('nothing is asked while a day is missing or the end comes first', () => {
  assert.equal(isPeriod({ from: '2026-01-01', until: '' }), false);
  assert.equal(isPeriod({ from: '2026-02-01', until: '2026-01-01' }), false);
  assert.equal(reportQuery({ from: '2026-01-01', until: '2026-01-31', basis: 'paid' }), 'from=2026-01-01&until=2026-01-31&basis=paid');
});

test('only an older period of a site that deletes paid orders may miss some', () => {
  const today = new Date(2026, 11, 26);

  assert.equal(mayMissOrders({ keepsPaid: false, from: '2026-01-01' }, today), true);
  assert.equal(mayMissOrders({ keepsPaid: false, from: '2026-12-01' }, today), false);
  assert.equal(mayMissOrders({ keepsPaid: true, from: '2020-01-01' }, today), false);
});
