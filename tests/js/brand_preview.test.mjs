import assert from 'node:assert/strict';
import { test } from 'node:test';
import { previewValues } from '../../packages/hive-core/assets/admin/shared/brand/brandPreview.js';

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
