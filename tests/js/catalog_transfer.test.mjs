import assert from 'node:assert/strict';
import { test } from 'node:test';
import { columnChoices, exportUrl, mappedCount, remap } from '../../packages/hive-core/assets/admin/catalog/transfer/transferModel.js';

test('a file column can be left out or fill one catalogue column', () => {
  assert.deepEqual(columnChoices([{ key: 'sku', label: 'Article number' }], 'Leave out'), [
    { value: '', label: 'Leave out' },
    { value: 'sku', label: 'Article number · sku' },
  ]);
});

test('a catalogue column is filled by one file column at most', () => {
  assert.deepEqual(remap(['sku', 'name@en', ''], 2, 'sku'), ['', 'name@en', 'sku']);
  assert.deepEqual(remap(['sku', 'name@en'], 1, ''), ['sku', '']);
});

test('the export asks for CSV of what the list shows', () => {
  assert.equal(exportUrl('locale=en&search=red'), '/admin/api/hive/catalog/export?locale=en&search=red&format=csv');
  assert.equal(mappedCount(['sku', '', 'name@en']), 2);
});
