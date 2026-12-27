import assert from 'node:assert/strict';
import test from 'node:test';
import { MOST_AT_ONCE, questions } from '../../packages/hive-core/assets/controllers/shop/own_prices.js';

test('one question asks for every price once', () => {
  assert.deepEqual(questions('/own-prices', ['a||card', 'b||card', 'a||card']), ['/own-prices?of[]=a%7C%7Ccard&of[]=b%7C%7Ccard']);
});

test('a long page asks in parts', () => {
  const keys = Array.from({ length: MOST_AT_ONCE + 1 }, (_, index) => `p${index}`);

  assert.equal(questions('/own-prices', keys).length, 2);
});
