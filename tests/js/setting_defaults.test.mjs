import assert from 'node:assert/strict';
import { test } from 'node:test';
import { addField } from '../../assets/admin/form/builder/builderFields.js';
import { addRowField } from '../../assets/admin/form/builder/builderRows.js';
import { settingDefaults } from '../../assets/admin/form/builder/settingDefaults.js';

const on = { type: 'checkbox', options: { default_value: { value: true } } };

test('a new question shows its price and is in the mails, until the editor says otherwise', () => {
  const schema = { showPrice: on, required: { type: 'checkbox', options: {} }, mail: { type: 'section', items: { includeInAdminMail: on } }, rows: { type: 'number', options: { default_value: { value: '4' } } } };
  const defaults = settingDefaults(schema);

  assert.deepEqual(defaults, { showPrice: true, includeInAdminMail: true });
  const state = addField({ steps: [{ id: 's', type: 'step', title: 'A', fields: [] }], selectedStep: 0, selectedField: null, selectedRow: null }, 'checkbox_with_price', 'Wrap it', 'id-1', defaults);
  assert.equal(state.steps[0].fields[0].showPrice, true);
  assert.equal(state.steps[0].fields[0].includeInAdminMail, true);
});

test('so does a question in a group', () => {
  const group = { steps: [{ id: 's', type: 'step', title: 'A', fields: [{ id: 'g', type: 'repeatable_group', name: 'g', rowFields: [] }] }], selectedStep: 0, selectedField: 0, selectedRow: null };

  assert.equal(addRowField(group, 'checkbox_with_price', 'Wrap it', { showPrice: true }).steps[0].fields[0].rowFields[0].showPrice, true);
});

test('a new price starts at the rate most prices have', () => {
  const rate = { type: 'single_select', options: { values: { value: {} }, new_value: { value: 'standard' } } };

  assert.deepEqual(settingDefaults({ taxCategory: rate, width: { type: 'single_select', options: {} } }), { taxCategory: 'standard' });
});
