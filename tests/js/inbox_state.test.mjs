import assert from 'node:assert/strict';
import { test } from 'node:test';
import { relativeTime, rowBadge, rowSummary, rowTitle } from '../../packages/hive-core/assets/admin/submission/inbox/inboxState.js';

test('times read relative to now', () => {
  const now = Date.parse('2026-12-04T12:00:00Z');

  assert.equal(relativeTime('2026-12-04T09:00:00Z', now, 'en'), '3 hours ago');
  assert.equal(relativeTime('2026-12-04T11:59:40Z', now, 'en'), 'now');
  assert.equal(relativeTime('not a date', now, 'en'), '');
});

test('a row is called by the title the server worked out, else by its reference', () => {
  assert.equal(rowTitle({ title: ' Anna de Vries ', reference: 'K7M4-Q2XP' }), 'Anna de Vries');
  assert.equal(rowTitle({ title: '', reference: 'K7M4-Q2XP' }), 'K7M4-Q2XP');
  assert.equal(rowTitle({}), '');
});

test('a row shows its short answers only when there are any', () => {
  assert.equal(rowSummary({ summary: '10 km · 2' }), '10 km · 2');
  assert.equal(rowSummary({ summary: ' ' }), null);
  assert.equal(rowSummary({ summary: null }), null);
});

test('a row shows only its most urgent badge', () => {
  assert.equal(rowBadge({ submissionStatus: 'completed', status: 'Completed', handled: true }), null);
  assert.deepEqual(rowBadge({ submissionStatus: 'awaiting_payment', status: 'Awaiting payment' }), { kind: 'status', label: 'Awaiting payment' });
  assert.deepEqual(
    rowBadge({ submissionStatus: 'cancelled', status: 'Cancelled', paymentStatus: 'completed', overLimit: 2, handled: false }, true),
    { kind: 'status', label: 'Cancelled' },
  );
  assert.deepEqual(
    rowBadge({ submissionStatus: 'completed', status: 'Completed', paymentStatus: 'completed', overLimit: 1, handled: false }, true),
    { kind: 'over_limit' },
  );
  assert.deepEqual(
    rowBadge({ submissionStatus: 'cancelled', status: 'Cancelled', paymentStatus: 'completed', extraPayment: 'paid_after_cancelling' }),
    { kind: 'extra_payment', reason: 'paid_after_cancelling' },
  );
  assert.deepEqual(
    rowBadge({ submissionStatus: 'completed', status: 'Completed', paymentStatus: 'completed', overLimit: 1, extraPayment: 'paid_twice' }, true),
    { kind: 'extra_payment', reason: 'paid_twice' },
  );
  assert.equal(rowBadge({ submissionStatus: 'completed', status: 'Completed', extraPayment: 'other', handled: true }), null);
  assert.deepEqual(
    rowBadge({ submissionStatus: 'completed', status: 'Completed', paymentStatus: 'refunded', handled: false }, true),
    { kind: 'payment', status: 'refunded' },
  );
  assert.deepEqual(
    rowBadge({ submissionStatus: 'completed', status: 'Completed', paymentStatus: 'completed', handled: false }, true),
    { kind: 'not_handled' },
  );
  assert.deepEqual(
    rowBadge({ submissionStatus: 'completed', status: 'Completed', paymentStatus: 'completed', handled: true }, true),
    { kind: 'payment', status: 'completed' },
  );
});

test('a form that does not follow up its submissions never shows a row as not handled', () => {
  assert.equal(rowBadge({ submissionStatus: 'completed', status: 'Completed', handled: false }), null);
  assert.equal(rowBadge({ submissionStatus: 'completed', status: 'Completed', handled: false }, false), null);
});
