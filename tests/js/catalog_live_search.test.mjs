import assert from 'node:assert/strict';
import { test } from 'node:test';
import { controlFor, focusKeyOf, timingOf } from '../../packages/hive-core/assets/controllers/catalog/live_search.js';

const control = (type, name, value = '') => ({ type, name, value, tagName: 'INPUT' });

test('a choice answers at once, typing waits, other controls do nothing', () => {
  assert.equal(timingOf(control('checkbox', 'filter[colour][]', 'red')), 'now');
  assert.equal(timingOf(control('search', 'q')), 'later');
  assert.equal(timingOf(control('number', 'range[weight][min]')), 'later');
  assert.equal(timingOf(control('range', '')), 'later', 'A slider handle filters once the visitor pauses.');
  assert.equal(timingOf(control('hidden', 'q')), 'none');
  assert.equal(timingOf(null), 'none');
});

test('a form that changes something is never sent by typing in it', () => {
  assert.equal(timingOf({ ...control('number', 'units', '2'), form: { method: 'post' } }), 'none');
  assert.equal(timingOf({ ...control('number', 'range[weight][min]'), form: { method: 'get' } }), 'later');
});

test('focus finds the same checkbox again by its name and value', () => {
  const red = control('checkbox', 'filter[colour][]', 'red');
  const blue = control('checkbox', 'filter[colour][]', 'blue');
  const root = { querySelectorAll: () => [red, blue] };

  assert.equal(focusKeyOf(blue), 'filter[colour][]=blue');
  assert.equal(controlFor(root, 'filter[colour][]=blue'), blue);
  assert.equal(controlFor(root, null), null);
});

test('a link is found again by its own focus key', () => {
  const red = { dataset: { focusKey: 'colour=Red' }, tagName: 'A' };
  const root = { querySelectorAll: () => [red] };

  assert.equal(focusKeyOf(red), 'colour=Red');
  assert.equal(controlFor(root, 'colour=Red'), red);
});
