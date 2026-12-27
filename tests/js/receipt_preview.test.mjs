import assert from 'node:assert/strict';
import test from 'node:test';
import { changedSinceRender } from '../../packages/hive-core/assets/controllers/pricing/receipt_preview.js';

const radio = (checked, defaultChecked) => ({ tagName: 'INPUT', type: 'radio', checked, defaultChecked });
const text = (value, defaultValue) => ({ tagName: 'INPUT', type: 'text', value, defaultValue });
const select = (selectedIndex, defaults) => ({
  tagName: 'SELECT',
  type: 'select-one',
  selectedIndex,
  multiple: false,
  options: defaults.map((defaultSelected, index) => ({ selected: index === selectedIndex, defaultSelected })),
});

test('an answer given before the script was there counts as changed', () => {
  assert.equal(changedSinceRender([radio(false, false), radio(true, false)]), true);
  assert.equal(changedSinceRender([text('2', '')]), true);
  assert.equal(changedSinceRender([select(1, [false, false])]), true);
  assert.equal(changedSinceRender([select(0, [false, true])]), true);
});

test('a form as the server rendered it asks for no new total', () => {
  assert.equal(changedSinceRender([radio(true, true), radio(false, false), text('2', '2')]), false);
  assert.equal(changedSinceRender([select(0, [false, false]), select(1, [false, true])]), false);
  assert.equal(changedSinceRender([{ tagName: 'INPUT', type: 'hidden', value: 'token', defaultValue: '' }, { tagName: 'BUTTON', type: 'submit' }]), false);
});
