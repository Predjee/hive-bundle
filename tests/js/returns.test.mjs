import assert from 'node:assert/strict';
import { test } from 'node:test';
import { planUrl, receiveRequest, registerRequest, toggled } from '../../assets/admin/returns/returnRequests.js';

const goods = [{ id: 7, units: 3 }, { id: 8, units: 1 }];

test('everything arrived and can be sold again, until the editor says otherwise', () => {
  assert.deepEqual(receiveRequest(goods, {}, {}, true), { received: { 7: 3, 8: 1 }, sellable: { 7: 3, 8: 1 }, tellCustomer: true });
});

test('what came back broken is not for sale, unless the editor says so', () => {
  assert.deepEqual(receiveRequest(goods, {}, { 8: '1' }, true, true).sellable, { 7: 0, 8: 1 });
});

test('never more for sale than arrived', () => {
  assert.deepEqual(receiveRequest(goods, { 7: '2' }, { 7: '3', 8: '0' }, false), { received: { 7: 2, 8: 1 }, sellable: { 7: 2, 8: 0 }, tellCustomer: false });
});

test('a return starts empty, unless there is one product only', () => {
  assert.deepEqual(registerRequest(goods, { 8: '9' }, { reason: '', tell: true }).units, { 7: 0, 8: 1 });
  assert.deepEqual(registerRequest([goods[0]], {}, { reason: 'too_small', tell: true }), { units: { 7: 3 }, reason: 'too_small', tellCustomer: true });
});

test('the server proposes what goes back beside the goods, until the editor chooses', () => {
  assert.equal(planUrl('/x', null), '/x');
  assert.equal(planUrl('/x', []), '/x?with=');
  assert.equal(planUrl('/x', toggled([3, 4], 3)), '/x?with=4');
});
