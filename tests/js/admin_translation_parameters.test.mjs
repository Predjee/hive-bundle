import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { relative } from 'node:path';
import { test } from 'node:test';
import { ROOT, adminFiles } from './support/translateCalls.mjs';

// Sulu's admin formats messages as ICU: `{count}` takes the parameter `count`. A Symfony-style key such as
// `'{count}'` leaves the placeholder unfilled, and the message throws instead of rendering.
test('admin translations take their parameters by plain name', () => {
  const braced = adminFiles().flatMap((file) => {
    const source = readFileSync(file, 'utf8');

    return [...source.matchAll(/['"`]\{\w+\}['"`]\s*:/g)].map((match) => `${relative(ROOT, file)}: ${match[0]}`);
  });

  assert.deepEqual(braced, []);
});

// An ICU placeholder outside quotes: `'{sku}'` is literal text.
const MESSAGE_PARAMETER = /(?<!')\{(\w+)\}(?!')/g;

test('every placeholder an admin message has is filled where it is translated', async () => {
  const { translateCalls } = await import('./support/translateCalls.mjs');
  const { translationMessages } = await import('./support/translationKeys.mjs');
  const messages = translationMessages('admin', 'en');
  const unfilled = translateCalls()
    .filter((call) => call.parameters !== null)
    .flatMap((call) => (call.keys ?? []).flatMap((key) => [...String(messages[key] ?? '').matchAll(MESSAGE_PARAMETER)]
      .map((match) => match[1])
      .filter((name) => !call.parameters.includes(name))
      .map((name) => `${call.file}: ${key} needs ${name}`)));

  assert.deepEqual([...new Set(unfilled)], []);
});
