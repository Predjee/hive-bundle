import assert from 'node:assert/strict';
import { test } from 'node:test';
import { deliveryRequest, dialogKind, rowBadge, rowSummary } from '../../assets/admin/shop/orders/orderListState.js';

test('an order shows its payment until it is paid, then where the goods are', () => {
  assert.deepEqual(rowBadge({ stateKey: 'paid', fulfilmentKey: 'send_sent', notPassedOn: true }), { kind: 'delivery', status: 'not_passed_on' });
  assert.deepEqual(rowBadge({ stateKey: 'placed', fulfilmentKey: 'send_open' }), { kind: 'order', status: 'placed' });
  assert.deepEqual(rowBadge({ stateKey: 'paid', fulfilmentKey: 'send_open' }), { kind: 'delivery', status: 'send_open' });
  assert.deepEqual(rowBadge({ stateKey: 'refunded', fulfilmentKey: 'send_open' }), { kind: 'order', status: 'refunded' });
  assert.deepEqual(rowBadge({ stateKey: 'paid', fulfilmentKey: null }), { kind: 'order', status: 'paid' });
});

test('the summary leaves out what is missing', () => {
  assert.equal(rowSummary({ method: 'Home delivery', reference: 'A1' }), 'Home delivery · A1');
  assert.equal(rowSummary({ method: null, reference: 'A1' }), 'A1');
  assert.equal(rowSummary(null), null);
});

test('only a parcel takes a link, and an empty one is left out', () => {
  assert.equal(dialogKind('/admin/api/hive/shop/orders/1/ready'), 'ready');
  assert.equal(dialogKind('/admin/api/hive/shop/orders/1/sent'), 'sent');
  assert.deepEqual(deliveryRequest('sent', { link: ' https://t.test/1 ', tell: true }), { tellCustomer: true, trackingUrl: 'https://t.test/1' });
  assert.deepEqual(deliveryRequest('sent', { link: ' ', tell: false }), { tellCustomer: false });
  assert.deepEqual(deliveryRequest('ready', { link: 'https://t.test/1', tell: true }), { tellCustomer: true });
});
