import test from 'node:test';
import assert from 'node:assert/strict';
import { percent, resultsUrl, stepsOf } from '../../packages/hive-core/assets/admin/submission/results/resultsModel.js';

test('shares are whole percents of who answered', () => {
  assert.equal(percent(1, 3), 33);
  assert.equal(percent(0, 0), 0);
});

test('questions are grouped per step in the order of the form', () => {
  assert.deepEqual(stepsOf([{ key: 'a', step: 'One' }, { key: 'b', step: 'One' }, { key: 'c', step: 'Two' }]).map((step) => step.questions.length), [2, 1]);
  assert.deepEqual(stepsOf(undefined), []);
});

test('only a period is sent along', () => {
  assert.equal(resultsUrl('a b', 0), '/admin/api/hive/forms/a%20b/results');
  assert.equal(resultsUrl('x', 30), '/admin/api/hive/forms/x/results?days=30');
});
