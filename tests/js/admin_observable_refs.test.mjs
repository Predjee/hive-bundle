import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { relative } from 'node:path';
import { test } from 'node:test';
import { ROOT, adminFiles } from './support/translateCalls.mjs';

// Sulu runs MobX 4, whose deep observable arrays fail Array.isArray, so a Hive component given one (a pill choice, a
// select) shows nothing as chosen. State that holds an array or object is kept by reference.
// Lists changed in place (splice, push) need deep observation; none of them reaches a component that checks
// Array.isArray.
const CHANGED_IN_PLACE = new Set([
  'assets/admin/shared/settings/SaveFeedback.js: errors',
  'assets/admin/shared/settings/SaveFeedback.js: finished',
  'assets/admin/shared/settings/SettingsDocument.js: saved',
  'assets/admin/submission/inbox/InboxStore.js: rows',
  'assets/admin/submission/inbox/InboxStore.js: counts',
  'assets/admin/submission/inbox/InboxStore.js: pages',
]);

test('state that starts as an array or object is observed by reference', () => {
  const deep = adminFiles().flatMap((file) => {
    const source = readFileSync(file, 'utf8');

    return [...source.matchAll(/extendObservable\(this,\s*\{([^}]*(?:\{\}[^}]*)*)\}(?:,\s*\{([^}]*)\})?\)/g)].flatMap(([, state, decorators = '']) => (
      [...state.matchAll(/(\w+):\s*(\[\]|\{\})/g)]
        .map((match) => match[1])
        .filter((name) => !new RegExp(`\\b${name}:\\s*observable\\.ref`).test(decorators))
        .map((name) => `${relative(ROOT, file)}: ${name}`)
    ));
  });

  assert.deepEqual(deep.filter((site) => !CHANGED_IN_PLACE.has(site)), []);
});
