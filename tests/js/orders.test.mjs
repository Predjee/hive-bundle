import assert from 'node:assert/strict';
import { test } from 'node:test';
import { deliveryRequest, dialogKind, parcelRequest, rowBadge, rowSummary, labelsUrl, shipEndpoint, viewFor } from '../../assets/admin/shop/orders/orderListState.js';

test('an order shows its payment until it is paid, then where the goods are', () => {
  assert.deepEqual(rowBadge({ stateKey: 'paid', fulfilmentKey: 'send_sent', notPassedOn: true }), { kind: 'delivery', status: 'not_passed_on' });
  assert.deepEqual(rowBadge({ stateKey: 'placed', fulfilmentKey: 'send_open' }), { kind: 'order', status: 'placed' });
  assert.deepEqual(rowBadge({ stateKey: 'paid', fulfilmentKey: 'send_open' }), { kind: 'delivery', status: 'send_open' });
  assert.deepEqual(rowBadge({ stateKey: 'placed', mayGoOut: true, fulfilmentKey: 'send_partly' }), { kind: 'delivery', status: 'send_partly' });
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

test('a parcel is only told apart when something stays behind', () => {
  const goods = [{ id: 1, units: 2 }, { id: 2, units: 1 }];
  assert.deepEqual(parcelRequest(goods, {}, true), {});
  assert.deepEqual(parcelRequest(goods, { 1: '2', 2: '1' }, true), {});
  assert.deepEqual(parcelRequest(goods, { 1: '1', 2: '9' }, false), { units: { 1: 1, 2: 1 }, restFollows: false });
  assert.deepEqual(deliveryRequest('sent', { link: '', tell: true, parcel: parcelRequest(goods, { 2: '' }, true) }), { tellCustomer: true, units: { 1: 2, 2: 0 }, restFollows: true });
});

test('the label of an order is asked for at its own address', () => {
  assert.equal(shipEndpoint('/admin/api/hive/shop/orders/u-1/sent'), '/admin/api/hive/shop/orders/u-1/shipped');
  assert.equal(labelsUrl(['/admin/api/hive/shop/orders/u-1/sent']), '/admin/api/hive/shop/labels?ids=u-1');
  assert.equal(labelsUrl(['a', 'b']), '/admin/api/hive/shop/labels?ids=a,b');
});

test('a search looks in every order until the editor chooses a view', () => {
  assert.equal(viewFor('', null), 'to_do');
  assert.equal(viewFor('karin', null), 'all');
  assert.equal(viewFor('karin', 'unpaid'), 'unpaid');
});
