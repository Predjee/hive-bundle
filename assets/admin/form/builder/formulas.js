// The names of questions in a calculation, such as `{width} * {height}`. The server works it out (Formula); this only warns while editing.

import { listOf, nameOf, textOf } from './fieldParts.js';
import { fieldsOf } from './builderState.js';

const NAME = /\{\s*([^{}]+?)\s*\}/g;
const PATH = /^\/steps\/(\d+)\/fields\/(\d+)(?:\/rowFields\/(\d+))?\/formula$/;

export const formulaNames = (formula) => Array.from(textOf(formula).matchAll(NAME), (match) => match[1]);

/** By the position of the calculation, `row` within a group: names with their labels, the own row first. */
export function earlierNames(steps, at) {
  const inRow = at.row === null || at.row === undefined
    ? []
    : listOf(fieldsOf(steps[at.step])[at.field]?.rowFields).slice(0, at.row).filter(nameOf).map((row) => ({ name: nameOf(row), label: labelOf(row), type: row.type }));

  return [...inRow, ...steps.slice(0, at.step + 1).flatMap((step, index) => fieldsOf(step).slice(0, index === at.step ? at.field : undefined).filter(nameOf).flatMap((field) => [
    { name: nameOf(field), label: labelOf(field), type: field.type },
    ...listOf(field.rowFields).filter(nameOf).map((row) => ({ name: `${nameOf(field)}.${nameOf(row)}`, label: `${labelOf(field)}: ${labelOf(row)}`, type: row.type, sum: true })),
  ]))];
}

export function positionOf(dataPath) {
  const match = PATH.exec(dataPath ?? '');

  return match && { step: Number(match[1]), field: Number(match[2]), row: match[3] === undefined ? null : Number(match[3]) };
}

/** `empty`, `unreadable`, `unknown` or null when it can be worked out. */
export function formulaProblem(formula, names) {
  if (textOf(formula) === '') {
    return 'empty';
  }
  if (!isSum(textOf(formula))) {
    return 'unreadable';
  }

  return formulaNames(formula).every((name) => names.includes(name)) ? null : 'unknown';
}

// Takes the innermost part out until one value is left.
function isSum(formula) {
  let text = formula.replace(NAME, '#').toLowerCase().replace(/\d+(?:[.,]\d+)?/g, '#').replace(/[×·]|(?<![a-z])x(?![a-z])/g, '*').replace(/[÷:]/g, '/').replace(/[−–]/g, '-').replace(/#\s+(?=#)/g, '#!');
  text = text.replace(/\s/g, '');
  for (let before = ''; before !== text;) {
    before = text;
    text = text
      .replace(/(^|[(;*/+-])-+#/g, '$1#')
      .replace(/#(?:[*/+-]#)+/g, '#')
      .replace(/(?:min|max)\(#(?:;#)*\)|(?:round|up|down)?\(#\)/g, '#');
  }

  return text === '#';
}

/** A question that gets another name keeps its place in every calculation. */
export function renameInFormulas(steps, from, to) {
  if (from === '' || from === to) {
    return steps;
  }
  const rename = (item) => {
    const formula = item?.formula;
    if (typeof formula !== 'string' || !formula.includes('{')) {
      return item;
    }
    const renamed = formula.replace(NAME, (text, name) => (name === from || name.startsWith(`${from}.`) ? `{${to}${name.slice(from.length)}}` : text));

    return renamed === formula ? item : { ...item, formula: renamed };
  };
  const withRows = (field) => {
    const rows = listOf(field?.rowFields);
    const renamed = rows.map(rename);

    return rename(renamed.some((row, index) => row !== rows[index]) ? { ...field, rowFields: renamed } : field);
  };

  return steps.map((step) => {
    const fields = fieldsOf(step);
    const renamed = fields.map(withRows);

    return renamed.some((field, index) => field !== fields[index]) ? { ...step, fields: renamed } : step;
  });
}

/** The labels of the calculations that use a question. */
export function calculationsWith(steps, name) {
  const using = (item) => formulaNames(item?.formula).some((used) => used === name || used.startsWith(`${name}.`));

  return steps.flatMap(fieldsOf).flatMap((field) => [...(using(field) ? [labelOf(field)] : []), ...listOf(field?.rowFields).filter(using).map(labelOf)]);
}

const labelOf = (field) => textOf(field?.label) || nameOf(field);
