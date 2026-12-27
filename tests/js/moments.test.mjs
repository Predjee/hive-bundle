import assert from 'node:assert/strict';
import test from 'node:test';
import { dateText, dateTimeText, momentOf } from '../../packages/hive-core/assets/admin/shared/moments.js';

test('a moment reads in the language of the admin, not in that of the browser', () => {
  assert.equal(dateText('2026-01-02', 'nl'), '2 jan 2026');
  assert.equal(dateText('2026-01-02', 'en-GB'), '2 Jan 2026');
  assert.match(dateTimeText('2026-01-02T14:05:00', 'nl'), /^2 jan 2026.*14:05$/);
});

test('a bare day stays that day in every time zone', () => {
  assert.equal(momentOf('2026-01-02').getDate(), 2);
});

test('nothing, or what is no moment, reads as nothing', () => {
  assert.equal(dateText(null, 'nl'), '');
  assert.equal(dateText('soon', 'nl'), '');
});
