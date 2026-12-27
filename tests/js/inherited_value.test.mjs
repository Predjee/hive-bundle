import assert from 'node:assert/strict';
import { test } from 'node:test';
import { inheritedValue } from '../../packages/hive-core/assets/admin/shared/brand/inheritedValue.js';

const data = {
  primaryColor: '',
  mediumRadius: null,
  bodyFont: null,
  _preview: { beneath: { primaryColor: '#E61E50', mediumRadius: 8, bodyFont: 'open_sans' } },
};
const field = (name, options = {}) => ({ name, options: { inherited_from: `_preview.beneath.${name}`, inherited_source: 'source', ...options } });

test('an empty colour shows the colour beneath it with a swatch', () => {
  assert.deepEqual(inheritedValue(field('primaryColor'), data), { text: '#e61e50', swatch: '#e61e50', source: 'source' });
});

test('an empty choice shows the label of the choice beneath it', () => {
  const choices = [{ value: 'open_sans', label: 'Open Sans' }];

  assert.equal(inheritedValue(field('bodyFont'), data, choices).text, 'Open Sans');
});

test('an empty number shows its unit', () => {
  assert.equal(inheritedValue(field('mediumRadius', { inherited_unit: 'px' }), data).text, '8 px');
});

test('a value of its own, or nothing beneath, shows nothing', () => {
  assert.equal(inheritedValue(field('primaryColor'), { ...data, primaryColor: '#000000' }), null);
  assert.equal(inheritedValue(field('largeRadius'), data), null);
  assert.equal(inheritedValue({ name: 'primaryColor', options: {} }, data), null);
});

test('the path may name a top-level property of the form data', () => {
  const own = { name: 'brandPrimaryColor', options: { inherited_from: 'brandPrimaryColorInherited' } };

  assert.equal(inheritedValue(own, { brandPrimaryColor: null, brandPrimaryColorInherited: '#0f766e' }).swatch, '#0f766e');
});
