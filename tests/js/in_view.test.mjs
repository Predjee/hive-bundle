import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import test from 'node:test';

const ADMIN = new URL('../../packages/hive-core/assets/admin/', import.meta.url).pathname;
const files = (extension) => fs.readdirSync(ADMIN, { recursive: true }).filter((file) => file.endsWith(extension));
const read = (file) => fs.readFileSync(path.join(ADMIN, file), 'utf8');

/** A bar at the bottom of a scrolling page hides what the browser scrolls to, unless it asks for room. */
test('every bar that sticks to the bottom keeps room for what is scrolled to', () => {
  const bars = files('.scss').filter((file) => /position: sticky;[^}]*?\n\s+bottom:/.test(read(file)));

  assert.ok(bars.length > 0);
  for (const bar of bars) {
    assert.match(read(bar.replace(/\.scss$/, '.js')), /useRoomAbove\(/, bar);
  }
});

test('panels that open in the page scroll themselves into view', () => {
  for (const panel of ['form/builder/FieldPalette.js', 'shared/ui/Popover.js']) {
    assert.match(read(panel), /useShownOnOpen\(/, panel);
  }
});
