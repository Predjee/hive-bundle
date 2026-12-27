import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const CSS = readFileSync(new URL('../../packages/hive-core/assets/styles/hive.css', import.meta.url), 'utf8');

// A colour written in a rule stays as it is when a site sets its own. Black for a shadow is fine; the banner of a preview is for editors.
test('every colour of the website comes from the house style', () => {
  const rules = CSS.slice(CSS.indexOf('@layer yiggle.base {')).replace(/\.hive-preview-banner \{[^}]*\}/g, '');
  const found = [...rules.matchAll(/^.*?(#[0-9a-f]{3,8}\b|rgba?\((?!0, 0, 0)[^)]*\)).*$/gim)].map(([line]) => line.trim());

  assert.deepEqual(found, []);
});
