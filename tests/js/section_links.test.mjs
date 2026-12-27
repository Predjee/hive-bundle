import assert from 'node:assert/strict';
import { test } from 'node:test';
import { linkAttributes } from '../../packages/hive-core/assets/admin/submission/sections/sectionRules.js';

test('a web address opens in a new tab, a path in the admin here', () => {
  assert.equal(linkAttributes({ url: 'https://shop.example.test/orders/1', label: 'Open' }).target, '_blank');
  assert.deepEqual(linkAttributes({ url: '#/contacts/1/activity', label: 'Open' }), { href: '#/contacts/1/activity' });
});

test('the page the editor is on is no link', () => {
  assert.equal(linkAttributes({ url: '#/contacts/1/activity', label: 'Open' }, '#/contacts/1/activity?submission=2'), null);
});

test('anything else is no link', () => {
  assert.equal(linkAttributes({ url: 'javascript:alert(1)', label: 'Open' }), null);
  assert.equal(linkAttributes({ url: 'https://shop.example.test' }), null);
  assert.equal(linkAttributes(undefined), null);
});
