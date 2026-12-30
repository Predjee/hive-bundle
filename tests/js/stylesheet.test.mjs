import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { imports, INDEX, stylesheet, STYLESHEET } from '../../tools/css.mjs';

const MOST_LINES = 250;
// A link that looks like a button: the rule of a site for its links is outside every layer, and would give it the colour of its background.
const IMPORTANT = { 'forms/buttons.css': 4, 'catalog/controls.css': 2 };

const parts = readdirSync(fileURLToPath(new URL('.', INDEX)), { recursive: true })
  .map((file) => file.replaceAll('\\', '/'))
  .filter((file) => file.endsWith('.css') && file !== 'index.css');
const read = (file) => readFileSync(new URL(file, INDEX), 'utf8');

test('the stylesheet a site loads is made from the parts', () => {
  assert.equal(readFileSync(STYLESHEET, 'utf8'), stylesheet(), 'Run `composer css`.');
});

test('every part is in the stylesheet once', () => {
  const imported = imports().map(({ file }) => file.href.slice(new URL('.', INDEX).href.length));

  assert.deepEqual(imported.toSorted(), parts.toSorted());
});

test('a part stays small enough to be about one thing', () => {
  assert.deepEqual(parts.filter((file) => read(file).split('\n').length > MOST_LINES), []);
});

test('the site has the last word: in a layer !important wins from every rule of the site', () => {
  const found = Object.fromEntries(parts.map((file) => [file, read(file).split('!important').length - 1]).filter(([, times]) => times > 0));

  assert.deepEqual(found, IMPORTANT);
});

test('no part styles what nothing shows any more', () => {
  const root = new URL('../../', import.meta.url);
  const used = ['modules', 'assets/controllers', 'packages']
    .flatMap((folder) => readdirSync(new URL(`${folder}/`, root), { recursive: true }).map((file) => `${folder}/${file}`))
    .filter((file) => /\.(php|twig|js)$/.test(file) && !/\/(vendor|node_modules)\//.test(file))
    .map((file) => readFileSync(new URL(file, root), 'utf8'))
    .join('\n');
  // The grid writes the number of its columns behind it.
  const known = (name) => used.includes(name) || used.includes(`'${name.slice('hive-'.length).replaceAll(/_+|-/g, '_')}'`) || /^hive-col-\d+$/.test(name);

  assert.deepEqual(parts.flatMap((file) => [...new Set(read(file).match(/(?<=\.)hive-[\w-]+/g))].filter((name) => !known(name)).map((name) => `${file}: ${name}`)), []);
});

const channels = (hex) => [1, 3, 5].map((at) => parseInt(hex.slice(at, at + 2), 16));
const luminance = (rgb) => rgb.map((channel) => channel / 255).map((part) => (part <= 0.03928 ? part / 12.92 : ((part + 0.055) / 1.055) ** 2.4)).reduce((sum, part, at) => sum + part * [0.2126, 0.7152, 0.0722][at], 0);
const contrast = (one, other) => {
  const [light, dark] = [luminance(one), luminance(other)].sort((a, b) => b - a);

  return (light + 0.05) / (dark + 0.05);
};

// The browser measures it on real pages at night; this says so before a push.
test('good and bad news can be read on its own wash of colour', () => {
  const tokens = Object.fromEntries([...read('shared/tokens.css').matchAll(/--hive-([\w-]+): ([^;]+);/g)].map(([, name, value]) => [name, value]));
  for (const news of ['success', 'danger']) {
    const [red, green, blue, opacity] = tokens[`${news}-bg`].match(/[\d.]+/g).map(Number);
    for (const behind of ['card', 'bg']) {
      const wash = channels(tokens[behind]).map((channel, at) => [red, green, blue][at] * opacity + channel * (1 - opacity));
      const found = contrast(channels(tokens[news]), wash);
      assert.ok(found >= 4.5, `--hive-${news} on --hive-${news}-bg over --hive-${behind} is ${found.toFixed(2)}, and has to be 4.5.`);
    }
  }
});
