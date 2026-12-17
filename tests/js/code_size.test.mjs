import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { functionSizes, moduleLines } from '../Support/jsSource.mjs';

// The baseline holds the modules that were over a limit when the limits became hard. An entry only goes down: a
// module that grows fails, and one that shrinks must lower or drop its entry.
const MODULE_LINES = 250;
const FUNCTION_LINES = 60;
const ADMIN = new URL('../../assets/admin/', import.meta.url);
const BASELINE = new URL('../Fixtures/admin-code-size-baseline.json', import.meta.url);

export function offence(source) {
  const lines = moduleLines(source);
  const functions = Object.fromEntries(
    Object.entries(functionSizes(source)).filter(([, size]) => size > FUNCTION_LINES).sort(([a], [b]) => a.localeCompare(b)),
  );

  return {
    ...(lines > MODULE_LINES ? { lines } : {}),
    ...(Object.keys(functions).length > 0 ? { functions } : {}),
  };
}

export function offenders() {
  return Object.fromEntries(
    readdirSync(fileURLToPath(ADMIN), { recursive: true })
      .map((file) => file.split('\\').join('/'))
      .filter((file) => file.endsWith('.js') && !file.includes('node_modules/'))
      .sort()
      .map((file) => [file, offence(readFileSync(new URL(file, ADMIN), 'utf8'))])
      .filter(([, found]) => Object.keys(found).length > 0),
  );
}

test('no admin module goes over a limit beyond the baseline', () => {
  assert.deepEqual(
    offenders(),
    JSON.parse(readFileSync(BASELINE, 'utf8')),
    `A module grew past a limit (module ${MODULE_LINES} lines, function ${FUNCTION_LINES}): split it by responsibility. `
      + 'Or it shrank: lower or drop its entry in tests/Fixtures/admin-code-size-baseline.json.',
  );
});

const body = (statements) => Array.from({ length: statements }, () => '  run();').join('\n');

test('measures modules, functions, methods and arrows', () => {
  assert.deepEqual(offence(`function small() {\n${body(3)}\n}\n`), {});
  assert.deepEqual(offence(`function long() {\n${body(59)}\n}\n`), { functions: { long: 61 } });
  assert.deepEqual(offence(`class A {\n  render() {\n${body(59)}\n  }\n}\n`), { functions: { render: 61 } });
  assert.deepEqual(offence(`const Comp = (props) => h('div', null,\n${body(60)}\n);\n`), { functions: { Comp: 62 } });
  assert.deepEqual(offence(`const save = action((x) => {\n${body(59)}\n});\n`), { functions: { save: 61 } });
  assert.deepEqual(offence(`${body(251)}\n`), { lines: 251 });
});

test('braces in strings, templates, comments and regular expressions do not count', () => {
  const source = 'function a(x) {\n  const s = `{ ${x ? \'}\' : `{${1}}`} }`;\n  // }\n  return /}/.test(s) || "}";\n}\n';

  assert.deepEqual(functionSizes(source), { a: 5 });
});

test('blocks and object literals are not functions', () => {
  assert.deepEqual(functionSizes('if (a) {\n  b();\n}\nconst o = { a: 1 };\nfor (const x of y) {\n}\n'), {});
});
