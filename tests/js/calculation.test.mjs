import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { numberFrom, pathOf, resultOf, rounded } from '../../packages/hive-core/assets/controllers/submission/calculation.js';
import { calculationsWith, earlierNames, formulaProblem, positionOf, renameInFormulas } from '../../packages/hive-core/assets/admin/form/builder/formulas.js';

const fixture = (name) => JSON.parse(readFileSync(new URL(`../Fixtures/Calculation/${name}.json`, import.meta.url), 'utf8'));
const { answers, examples, unreadable } = fixture('examples');
const steps = fixture('steps');

test('the browser works out what the server works out', () => {
  examples.forEach(({ formula, result }, index) => {
    const exact = resultOf(steps[index], (name) => numberFrom(answers[name]));
    assert.equal(exact === null ? null : rounded(exact, 2), result, formula);
  });
});

test('an answer as text becomes a number', () => {
  assert.equal(numberFrom(' 1,5 '), 1.5);
  assert.equal(numberFrom('abc'), 0);
  assert.equal(numberFrom(null), 0);
  assert.deepEqual(pathOf('hive_flow[step][rooms][0][width]'), ['step', 'rooms', '0', 'width']);
});

test('the builder reads the same texts as a sum as the server', () => {
  const names = [...Object.keys(answers), 'missing'];
  examples.forEach(({ formula }) => assert.equal(formulaProblem(formula, names), null, formula));
  // How many values a function takes is left to the server.
  unreadable.filter((text) => text !== '').forEach((text) => assert.equal(formulaProblem(text, names), 'unreadable', text));
  assert.equal(formulaProblem(' ', names), 'empty');
  assert.equal(formulaProblem('{nobody} * 2', names), 'unknown');
});

const form = () => [
  { id: 's1', fields: [
    { name: 'width', label: 'Width', type: 'number' },
    { name: 'rooms', label: 'Rooms', type: 'repeatable_group', rowFields: [
      { name: 'height', label: 'Height', type: 'number' },
      { name: 'surface', label: 'Surface', type: 'calculation', formula: '{width} * {height}' },
    ] },
    { name: 'total', label: 'Total', type: 'calculation', formula: '{rooms.surface} + { width }' },
    { name: 'later', label: 'Later', type: 'number' },
  ] },
];

test('only questions that come earlier are offered', () => {
  assert.deepEqual(earlierNames(form(), positionOf('/steps/0/fields/2/formula')).map(({ name }) => name), ['width', 'rooms', 'rooms.height', 'rooms.surface']);
  assert.deepEqual(earlierNames(form(), positionOf('/steps/0/fields/1/rowFields/1/formula')).map(({ name }) => name), ['height', 'width']);
  assert.equal(positionOf('/steps/0/title'), null);
});

test('another name for a question goes into the calculations', () => {
  const [renamed] = renameInFormulas(form(), 'rooms', 'chambers');
  assert.equal(renamed.fields[2].formula, '{chambers.surface} + { width }');
  assert.equal(renameInFormulas(form(), 'width', 'breadth')[0].fields[1].rowFields[1].formula, '{breadth} * {height}');
  const same = form();
  assert.equal(renameInFormulas(same, 'later', 'x')[0], same[0]);
});

test('deleting a question names the calculations that use it', () => {
  assert.deepEqual(calculationsWith(form(), 'width'), ['Surface', 'Total']);
  assert.deepEqual(calculationsWith(form(), 'later'), []);
});
