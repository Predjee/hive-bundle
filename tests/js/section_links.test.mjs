import assert from 'node:assert/strict';
import { test } from 'node:test';
import { isOutsideLink } from '../../assets/admin/submission/sections/sectionRules.js';

test('only a web address with a label becomes a link', () => {
  assert.equal(isOutsideLink({ url: 'https://shop.example.test/orders/1', label: 'Open' }), true);
  assert.equal(isOutsideLink({ url: 'javascript:alert(1)', label: 'Open' }), false);
  assert.equal(isOutsideLink({ url: 'https://shop.example.test' }), false);
  assert.equal(isOutsideLink(undefined), false);
});
