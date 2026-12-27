import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { blank } from '../Support/jsSource.mjs';

// Admin styles live in SCSS modules. A style object may only pass values known at runtime, as CSS custom properties.
// The allowlist counts what was there when the rule became hard; a count only goes down.
const ADMIN = new URL('../../packages/hive-core/assets/admin/', import.meta.url);
const ALLOWLIST = new URL('../Fixtures/admin-inline-styles-allowlist.json', import.meta.url);
const CSS_RULE = /(?:^|[\s};])[.#@:*\[a-z][^{};]*\{[^{}]*?[a-z-]+\s*:[^{}]*\}/i;
const REACT = "import React from 'react';\n";
const CUSTOM_PROPERTIES_ONLY = /^\s*(?:['"]--[\w-]+['"]\s*:\s*[^,]+,?\s*)*$/;

function closingBrace(code, open) {
  let depth = 0;
  for (let i = open; i < code.length; i++) {
    depth += code[i] === '{' ? 1 : code[i] === '}' ? -1 : 0;
    if (depth === 0) {
      return i;
    }
  }

  return code.length;
}

// A `style` key outside a React module is data, such as the style section of an invoice layout.
function styleObjects(source, code) {
  let count = 0;
  const keys = /from\s+['"]react['"]/.test(source) ? code.matchAll(/\bstyle\s*:\s*/g) : [];
  for (const match of keys) {
    const at = match.index + match[0].length;
    if (code[at] === "'" || code[at] === '"') {
      continue;
    }
    const runtimeOnly = code[at] === '{' && CUSTOM_PROPERTIES_ONLY.test(source.slice(at + 1, closingBrace(code, at)));
    count += runtimeOnly ? 0 : 1;
  }

  const shorthands = /from\s+['"]react['"]/.test(source) ? [...code.matchAll(/[{,]\s*style\s*(?=[,}])(?![^{}]*\}\s*=(?![=>]))/g)].length : 0;

  return count + shorthands + [...code.matchAll(/\.style\.(?!setProperty\b)\w+\s*=(?!=)/g)].length;
}

export function inlineStyles(source) {
  const { code, templates } = blank(source);
  const found = {
    ensureStylesheet: [...code.matchAll(/\bensureStylesheet\s*\(/g)].length,
    cssStrings: templates.filter((text) => CSS_RULE.test(text.replace(/\$\{[^}]*\}/g, '0'))).length,
    styleObjects: styleObjects(source, code),
  };

  return Object.fromEntries(Object.entries(found).filter(([, count]) => count > 0));
}

export function offenders() {
  return Object.fromEntries(
    readdirSync(fileURLToPath(ADMIN), { recursive: true })
      .map((file) => file.split('\\').join('/'))
      .filter((file) => file.endsWith('.js') && !file.includes('node_modules/'))
      .sort()
      .map((file) => [file, inlineStyles(readFileSync(new URL(file, ADMIN), 'utf8'))])
      .filter(([, found]) => Object.keys(found).length > 0),
  );
}

test('admin styles come from SCSS modules beyond the allowlist', () => {
  assert.deepEqual(
    offenders(),
    JSON.parse(readFileSync(ALLOWLIST, 'utf8')),
    'Put the styles in the component\'s SCSS module; pass a runtime value as one CSS custom property. '
      + 'When a count went down, lower it in tests/Fixtures/admin-inline-styles-allowlist.json.',
  );
});

test('finds stylesheets, CSS strings and style objects', () => {
  assert.deepEqual(inlineStyles("ensureStylesheet('id', CSS);"), { ensureStylesheet: 1 });
  assert.deepEqual(inlineStyles('const CSS = `.a { color: ${color.ink}; }`;'), { cssStrings: 1 });
  assert.deepEqual(inlineStyles(`${REACT}h('div', { style: { margin: 0 } });`), { styleObjects: 1 });
  assert.deepEqual(inlineStyles(`${REACT}h('div', { style: styles.row });`), { styleObjects: 1 });
  assert.deepEqual(inlineStyles(`${REACT}h('span', { role: 'alert', style }, text);`), { styleObjects: 1 });
  assert.deepEqual(inlineStyles('element.style.width = `${x}px`;'), { styleObjects: 1 });
});

test('a runtime value as a CSS custom property and ordinary templates pass', () => {
  assert.deepEqual(inlineStyles(`${REACT}h('div', { style: { '--hive-width': \`\${width}px\` } });`), {});
  assert.deepEqual(inlineStyles("element.style.setProperty('--hive-width', value);"), {});
  assert.deepEqual(inlineStyles(`${REACT}new Intl.NumberFormat(locale, { style: 'currency', currency });`), {});
  assert.deepEqual(inlineStyles('return { ...definition, style: { ...definition.style, [name]: value } };'), {});
  assert.deepEqual(inlineStyles(`${REACT}const { style } = definition;`), {});
  assert.deepEqual(inlineStyles('const url = `/admin/api/hive/forms/${id}`;'), {});
  assert.deepEqual(inlineStyles("const label = `${count} items: ${names.join(', ')}`;"), {});
});
