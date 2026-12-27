import assert from 'node:assert/strict';
import { test } from 'node:test';
import { minorUnits } from '../../packages/hive-core/assets/admin/shared/ui/money.js';
import {
  amountLimit, confirmation, DIFFERENCE, entryMode, entryRequest, PAY_BACK, paysInFull, RECEIVE,
} from '../../packages/hive-core/assets/admin/ordering/offlinePayment/paymentEntry.js';

const open = (amount, actions = {}) => ({ open: amount, actions: { settleDifference: false, payBack: false, ...actions } });

test('an amount typed in the currency becomes whole minor units', () => {
  assert.equal(minorUnits(12.5, 2), 1250);
  assert.equal(minorUnits(0.1 + 0.2, 2), 30);
  assert.equal(minorUnits(1500, 0), 1500);
  assert.equal(minorUnits(12.345, 2), null);
  assert.equal(minorUnits(undefined, 2), null);
});

test('money paid too much is paid back; otherwise it comes in or the rest is accepted', () => {
  assert.equal(entryMode(open(-500, { payBack: true }), true), PAY_BACK);
  assert.equal(entryMode(open(15, { settleDifference: true }), true), DIFFERENCE);
  assert.equal(entryMode(open(15, { settleDifference: false }), true), RECEIVE);
  assert.equal(entryMode(open(15, { settleDifference: true }), false), RECEIVE);
});

test('an amount is limited to what is open or what was paid too much', () => {
  assert.equal(amountLimit(open(1500), RECEIVE), 1500);
  assert.equal(amountLimit(open(-500, { payBack: true }), PAY_BACK), 500);
});

test('each mode posts to its own endpoint and needs its own input', () => {
  assert.deepEqual(entryRequest(RECEIVE, { day: '2026-12-17', amount: 600, sendInvoice: true }), {
    path: '', payload: { receivedOn: '2026-12-17', amount: 600, sendInvoice: true },
  });
  assert.deepEqual(entryRequest(PAY_BACK, { day: '2026-12-17', amount: 500 }), {
    path: '/pay-back', payload: { paidBackOn: '2026-12-17', amount: 500 },
  });
  assert.deepEqual(entryRequest(DIFFERENCE, { day: '2026-12-17', reason: '  Bank charges ' }), {
    path: '/difference', payload: { settledOn: '2026-12-17', reason: 'Bank charges' },
  });
  assert.equal(entryRequest(RECEIVE, { day: '2026-12-17', amount: 0 }), null);
  assert.equal(entryRequest(DIFFERENCE, { day: '2026-12-17', reason: '   ' }), null);
  assert.equal(entryRequest(DIFFERENCE, { day: '2026-12-17', reason: 'x'.repeat(256) }), null);
});

test('only an amount that covers what is open, or an accepted difference, pays the order', () => {
  assert.equal(paysInFull(open(1500), RECEIVE, 1500), true);
  assert.equal(paysInFull(open(1500), RECEIVE, 600), false);
  assert.equal(paysInFull(open(15), DIFFERENCE, undefined), true);
  assert.equal(paysInFull(open(-500), PAY_BACK, 500), false);
});

test('booking part of the open amount names that amount on the button; the full amount marks the order paid', () => {
  const choice = { invoice: false, sendInvoice: false };

  assert.deepEqual(confirmation(open(1250), RECEIVE, 500, choice), { consequences: ['part_paid', 'undo_possible'], action: 'confirm_part', namesAmount: true });
  assert.deepEqual(confirmation(open(1250), RECEIVE, 1250, choice), { consequences: ['paid', 'undo_possible'], action: 'confirm', namesAmount: false });
  assert.equal(confirmation(open(1250), RECEIVE, null, choice).namesAmount, false, 'An amount still being typed is not named.');
});

test('a full payment that makes an invoice says so, and cannot be undone', () => {
  assert.deepEqual(confirmation(open(1250), RECEIVE, 1250, { invoice: true, sendInvoice: true }).consequences, ['paid', 'invoice', 'invoice_mail']);
  assert.deepEqual(confirmation(open(1250), RECEIVE, 1250, { invoice: true, sendInvoice: false }).consequences, ['paid', 'invoice']);
  assert.equal(confirmation(open(-500, { payBack: true }), PAY_BACK, 500, { invoice: false }).action, 'confirm_pay_back');
  assert.equal(confirmation(open(15, { settleDifference: true }), DIFFERENCE, null, { invoice: false }).action, 'confirm_difference');
});
