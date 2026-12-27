import assert from 'node:assert/strict';
import { test } from 'node:test';
import { parseScore, scoreTone } from '../../packages/hive-core/assets/admin/catalog/list/completeness.js';

test('a score reads as filled and required', () => {
  assert.deepEqual(parseScore('8/10'), { filled: 8, required: 10 });
  assert.equal(parseScore('8 of 10'), null);
  assert.equal(parseScore(null), null);
});

test('complete is green, anything missing is amber', () => {
  assert.equal(scoreTone({ filled: 10, required: 10 }), 'success');
  assert.equal(scoreTone({ filled: 3, required: 10 }), 'warning');
});
