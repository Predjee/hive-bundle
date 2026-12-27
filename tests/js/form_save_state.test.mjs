import assert from 'node:assert/strict';
import { test } from 'node:test';
import { formSaveState } from '../../packages/hive-core/assets/admin/form/formSaveState.js';

test('a form that is not online has one way to save', () => {
  assert.deepEqual(formSaveState({ status: 'draft', changesWaiting: false }, true), { publishes: false, label: null, waiting: false });
});

test('an online form publishes, and what waits can go live without another change', () => {
  assert.deepEqual(formSaveState({ status: 'online', changesWaiting: false }, true), { publishes: true, label: 'yiggle_hive.form.save_bar.publish', waiting: false });
  assert.deepEqual(formSaveState({ status: 'online', changesWaiting: true }, false), { publishes: true, label: 'yiggle_hive.form.save_bar.publish_only', waiting: true });
  assert.equal(formSaveState({ status: 'online', changesWaiting: true }, true).waiting, false);
});
