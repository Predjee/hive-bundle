import assert from 'node:assert/strict';
import { test } from 'node:test';
import { factsOf, helpUrl, helpViewOf, introOf, outlineOf, topicsOf } from '../../packages/hive-core/assets/admin/shared/help/helpModel.js';

test('the help of a screen is asked with the id it was opened for', () => {
  assert.equal(helpUrl('yiggle_hive.form_edit.details', { id: 'a b' }), '/admin/api/hive/help/yiggle_hive.form_edit.details?id=a%20b');
  assert.equal(helpUrl('yiggle_hive.invoices', {}), '/admin/api/hive/help/yiggle_hive.invoices');
});

test('the outline lists the sections that have a title, in order', () => {
  const sections = [{ key: 'a', title: 'General', help: 'What it is' }, { key: 'b' }, { key: 'c', title: 'Appearance' }];

  assert.deepEqual(outlineOf(sections, (section) => `section-${section.key}`), [
    { id: 'section-a', title: 'General', help: 'What it is' },
    { id: 'section-c', title: 'Appearance', help: '' },
  ]);
  assert.deepEqual(outlineOf(undefined, () => ''), []);
});

test('a fact keeps a link only when it names a view', () => {
  const facts = factsOf({ facts: [
    { key: 'one', parameters: { color: '#e61e50' }, swatch: '#e61e50', link: { view: 'yiggle_hive.house_style', attributes: {} } },
    { key: 'two', link: null },
    { nokey: true },
  ] });

  assert.equal(facts.length, 2);
  assert.equal(facts[0].link.view, 'yiggle_hive.house_style');
  assert.equal(facts[1].link, null);
  assert.equal(facts[1].swatch, null);
});

test('topics need a title and steps', () => {
  assert.deepEqual(topicsOf({ topics: [{ title: 't', steps: ['a'] }, { title: 'x' }] }), [{ title: 't', steps: ['a'] }]);
});

test('a view that draws its own toolbar finds its help in the route options', () => {
  assert.equal(helpViewOf([{ type: 'sulu_admin.save' }, { type: 'yiggle_hive.help', options: { view: 'v' } }], 'yiggle_hive.help'), 'v');
  assert.equal(helpViewOf(undefined, 'yiggle_hive.help'), null);
});

test('a screen says what it is for when the route names an intro', () => {
  const translate = (key) => (key === 'known' ? 'Every form.' : key);

  assert.equal(introOf({ intro: 'known' }, translate), 'Every form.');
  assert.equal(introOf({ intro: 'yiggle_hive.help.views.of_the_project' }, translate), null, 'A key is never shown.');
  assert.equal(introOf({ intro: '' }, translate), null);
  assert.equal(introOf({}, translate), null);
  assert.equal(introOf(null, translate), null);
});
