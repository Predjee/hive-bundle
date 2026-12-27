import assert from 'node:assert/strict';
import test from 'node:test';
import { fieldsFor } from '../../packages/hive-core/assets/controllers/shop/own_texts.js';

test('each unit has a field, and many units share one', () => {
  assert.equal(fieldsFor('3', 20), 3);
  assert.equal(fieldsFor('20', 20), 20);
  assert.equal(fieldsFor('21', 20), 1);
});

test('while the number is being typed the fields stay', () => {
  assert.equal(fieldsFor('', 20), null);
  assert.equal(fieldsFor('0', 20), null);
  assert.equal(fieldsFor('-2', 20), null);
});
