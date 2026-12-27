import assert from 'node:assert/strict';
import test from 'node:test';
import { productSaveState } from '../../packages/hive-core/assets/admin/catalog/product/productSaveState.js';

const P = 'yiggle_hive.catalog.draft.';

test('who may publish chooses between saving and going live', () => {
  const state = productSaveState({ id: '1', draftSavedAt: null, mayPublish: true }, true);
  assert.deepEqual([state.primary.action, state.secondary.action, state.state], ['publish', 'draft', null]);
});

test('what was prepared goes live or away without another change', () => {
  const state = productSaveState({ id: '1', draftSavedAt: '2026-12-27T10:00:00+01:00', mayPublish: true }, false);
  assert.deepEqual([state.primary.label, state.secondary.action, state.state, state.canSave], [`${P}publish_only`, 'discard', `${P}waiting`, true]);
});

test('who may not publish only prepares', () => {
  assert.deepEqual(productSaveState({ id: '1', mayPublish: false }, true).primary, { label: `${P}prepare`, action: 'draft' });
  assert.equal(productSaveState({ id: '1', mayPublish: false, draftSavedAt: 'x' }, false).state, `${P}waits_for_approval`);
  assert.equal(productSaveState({}, true).primary.label, null);
});
