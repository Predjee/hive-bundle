import test from 'node:test';
import assert from 'node:assert/strict';
import { slugOf, snippetOf } from '../../packages/hive-core/assets/admin/catalog/search/searchSnippet.js';

const fields = { titleField: 'value_name', descriptionField: 'value_description' };

test('an empty title and description fall back to the name and the description, as the page does', () => {
  const snippet = snippetOf({ value_name: 'Night tram', value_description: '<p>Printed on <b>matte</b> paper.</p>' }, fields);

  assert.equal(snippet.title, 'Night tram');
  assert.equal(snippet.description, 'Printed on matte paper.');
  assert.equal(snippet.path, 'night-tram');
  assert.equal(snippet.usesName, true);
});

test('the own texts win, and their length is measured against where search engines cut off', () => {
  const snippet = snippetOf({ value_name: 'Tram', seoTitle: 'x'.repeat(61), seoDescription: 'Short', seoSlug: 'My Tram!', seoNoIndex: true }, fields);

  assert.deepEqual([snippet.titleTooLong, snippet.descriptionTooLong, snippet.path, snippet.hidden, snippet.usesName], [true, false, 'my-tram', true, false]);
});

test('a page without a description field and an empty form give an empty result', () => {
  assert.equal(snippetOf({ name: 'Wall art' }, { titleField: 'name' }).description, '');
  assert.equal(snippetOf({ name: 'Wall art', slug: 'prints' }, { titleField: 'name', slugField: 'slug' }).path, 'prints');
  assert.equal(snippetOf(undefined, fields).title, '');
  assert.equal(slugOf('Café Élan'), 'cafe-elan');
});
