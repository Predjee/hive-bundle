import assert from 'node:assert/strict';
import { test } from 'node:test';
import { readFileSync } from 'node:fs';
import { previewValues } from '../../assets/admin/shared/brand/brandPreview.js';
import { inheritedValue } from '../../assets/admin/shared/brand/inheritedValue.js';
import { asText, textOn } from '../../assets/admin/shared/brand/readable.js';

const preview = {
  beneath: {
    primaryColor: '#f5a524',
    textColor: '#0f172a',
    smallRadius: 6,
    mediumRadius: 12,
    largeRadius: 16,
    bodyFont: 'system',
    headingFont: 'system',
  },
  fonts: { system: 'system-ui, sans-serif', classic: '"DejaVu Serif", serif' },
};

test('an empty field shows the value beneath the house style', () => {
  const values = previewValues({ primaryColor: '', textColor: '#111111', mediumRadius: 0, headingFont: 'classic', _preview: preview });

  assert.equal(values.colors.primary, '#f5a524');
  assert.equal(values.colors.text, '#111111');
  assert.equal(values.radii.medium, '0px');
  assert.equal(values.radii.large, '16px');
  assert.equal(values.bodyFont, 'system-ui, sans-serif');
  assert.equal(values.headingFont, '"DejaVu Serif", serif');
});

test('before the resource loads the preview stays neutral', () => {
  const values = previewValues(undefined);

  assert.equal(values.colors.primary, undefined);
  assert.equal(values.radii.small, '0px');
  assert.equal(values.bodyFont, 'inherit');
});

test('what reads on a colour is what the site makes of it', () => {
  for (const { primary, text, surface, onPrimary, primaryText } of JSON.parse(readFileSync(new URL('../Fixtures/brand-cases.json', import.meta.url)))) {
    assert.deepEqual([textOn(primary, text), asText(primary, surface)], [onPrimary, primaryText], primary);
  }
});

test('a lighter primary turns the letters on it dark, unless somebody chose their colour', () => {
  const data = (extra) => ({ primaryColor: '#f2c94c', ...extra, _preview: { beneath: { primaryColor: '#2340a8', onPrimaryColor: '#ffffff', primaryTextColor: '#2340a8', textColor: '#0f172a', surfaceColor: '#ffffff' }, follows: ['onPrimaryColor', 'primaryTextColor'] } });
  const field = { name: 'onPrimaryColor', options: { inherited_from: '_preview.beneath.onPrimaryColor' } };

  assert.equal(previewValues(data()).colors.onPrimary, '#0f172a');
  assert.equal(inheritedValue(field, data()).text, '#0f172a', 'And the empty field says so.');
  assert.equal(previewValues(data({ onPrimaryColor: '#ffffff' })).colors.onPrimary, '#ffffff');
  assert.equal(previewValues({ ...data(), primaryColor: '#f2c' }).colors.onPrimary, '#ffffff', 'Half a colour changes nothing.');
});
