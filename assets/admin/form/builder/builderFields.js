// Plain functions without React or Sulu, so node tests cover them. A moved field keeps its object, so its uuid, name
// and unknown keys survive a save.

import { renameInFormulas } from './formulas.js';
import { fieldsOf } from './builderState.js';
import { fieldAt, nameOf, refersTo, textOf, uses } from './fieldParts.js';
import { nameFromLabel } from './fieldNames.js';

const NAME_UNSAFE = /[^A-Za-z0-9_-]+/g;
const NAME_MAX_LENGTH = 64;
const NAME_SUFFIX_ROOM = 4;
const FULL_WIDTH = 12;
const LOCKED_FIELD_KEYS = ['id', 'type'];

/** Mail variables and prefill links address fields by name. A taken name gets `_2`, `_3`, …. */
export function uniqueFieldName(steps, base) {
  return uniqueName(new Set(steps.flatMap((step) => fieldsOf(step).map(nameOf))), base);
}

export function uniqueName(taken, base) {
  const stem = (textOf(base).replace(NAME_UNSAFE, '_').replace(/^[-_]+|[-_]+$/g, '') || 'field')
    .slice(0, NAME_MAX_LENGTH - NAME_SUFFIX_ROOM);
  if (!taken.has(stem)) {
    return stem;
  }

  let number = 2;
  while (taken.has(`${stem}_${number}`)) {
    number++;
  }

  return `${stem}_${number}`;
}

/** `defaults` are the settings it starts with. */
export function addField(state, type, label, newId, defaults = {}) {
  const step = state.steps[state.selectedStep];
  if (!step || textOf(type) === '') {
    return state;
  }

  const fields = fieldsOf(step);
  const position = state.selectedField === null ? fields.length : state.selectedField + 1;
  const field = { id: newId, type, name: uniqueFieldName(state.steps, nameFromLabel(label) || type), label: textOf(label), width: FULL_WIDTH, ...defaults };

  return {
    ...state,
    steps: replaceAt(state.steps, state.selectedStep, { ...step, fields: insertAt(fields, position, field) }),
    selectedField: position,
  };
}

/** The stored answers of a step are keyed by field name. */
export function canMoveField(steps, from, toStep) {
  const field = fieldAt(steps, from);
  if (!field || !steps[toStep]) {
    return false;
  }

  return toStep === from.step || !fieldsOf(steps[toStep]).some((other) => nameOf(other) !== '' && nameOf(other) === nameOf(field));
}

/** Rules in the steps that use the field follow it to its new step. */
export function moveField(state, from, to) {
  if (!canMoveField(state.steps, from, to.step)) {
    return state;
  }

  const field = fieldAt(state.steps, from);
  const sameStep = from.step === to.step;
  const room = fieldsOf(state.steps[to.step]).length - (sameStep ? 1 : 0);
  const position = Number.isInteger(to.field) ? Math.min(Math.max(to.field, 0), room) : room;
  if (sameStep && position === from.field) {
    return state;
  }

  let steps = state.steps.map((step, index) => (index === from.step ? { ...step, fields: fieldsOf(step).filter((other, at) => at !== from.field) } : step));
  steps = steps.map((step, index) => (index === to.step ? { ...step, fields: insertAt(fieldsOf(step), position, field) } : step));
  if (!sameStep) {
    steps = retargetRules(steps, { step: state.steps[from.step]?.id, name: nameOf(field) }, state.steps[to.step]?.id);
  }

  return { ...state, steps, selectedStep: to.step, selectedField: position };
}

/** Its rules are copied too. The prefill name is left out, because one link name fills one field. */
export function duplicateField(state, index, newId) {
  const step = state.steps[state.selectedStep];
  const field = fieldsOf(step)[index];
  if (!field) {
    return state;
  }

  const { prefillParam, ...copy } = structuredClone(field);
  copy.id = newId;
  copy.name = uniqueFieldName(state.steps, `${nameOf(field) || textOf(field.type)}_copy`);

  return {
    ...state,
    steps: replaceAt(state.steps, state.selectedStep, { ...step, fields: insertAt(fieldsOf(step), index + 1, copy) }),
    selectedField: index + 1,
  };
}

/** The uuid and the type never change here, because stored answers depend on them. */
/** With `followLabel` a new label also renames a field whose name was still the one made from its label. */
export function updateField(state, index, key, value, followLabel = false) {
  const step = state.steps[state.selectedStep];
  const field = fieldsOf(step)[index];
  if (!field || typeof key !== 'string' || key === '' || LOCKED_FIELD_KEYS.includes(key)) {
    return state;
  }

  const updated = { ...field, [key]: value };
  if (key === 'label' && followLabel) {
    const others = state.steps.map((current, at) => (at === state.selectedStep ? { ...current, fields: fieldsOf(current).filter((other) => other !== field) } : current));
    if (nameOf(field) === uniqueFieldName(others, nameFromLabel(field.label) || field.type)) {
      updated.name = uniqueFieldName(others, nameFromLabel(value) || field.type);
    }
  }

  return {
    ...state,
    steps: renameInFormulas(replaceAt(state.steps, state.selectedStep, { ...step, fields: replaceAt(fieldsOf(step), index, updated) }), nameOf(field), nameOf(updated)),
  };
}

export function removeField(state, index) {
  const step = state.steps[state.selectedStep];
  if (!fieldsOf(step)[index]) {
    return state;
  }

  return {
    ...state,
    steps: replaceAt(state.steps, state.selectedStep, { ...step, fields: fieldsOf(step).filter((field, at) => at !== index) }),
    selectedField: null,
  };
}

function retargetRules(steps, reference, toStepId) {
  if (!reference.step || !toStepId || reference.name === '') {
    return steps;
  }

  const retarget = (conditions) => {
    if (!Array.isArray(conditions?.rules) || !uses(conditions, reference)) {
      return conditions;
    }

    return {
      ...conditions,
      rules: conditions.rules.map((rule) => (refersTo(rule, reference) ? { ...rule, field: { ...rule.field, step: toStepId } } : rule)),
    };
  };

  return mapList(steps, (step) => update(update(step, 'conditions', retarget(step?.conditions)), 'fields', mapList(step?.fields, (field) => mapField(field, retarget))));
}

function mapField(field, map) {
  const withConditions = update(field, 'conditions', map(field?.conditions));
  const withOptions = update(withConditions, 'options', mapList(field?.options, (option) => update(option, 'conditions', map(option?.conditions))));

  return update(withOptions, 'rowFields', mapList(field?.rowFields, (rowField) => mapField(rowField, map)));
}

function update(object, key, value) {
  return !object || value === object[key] ? object : { ...object, [key]: value };
}

function mapList(list, map) {
  if (!Array.isArray(list)) {
    return list;
  }

  const mapped = list.map(map);

  return mapped.some((item, index) => item !== list[index]) ? mapped : list;
}

function replaceAt(list, index, item) {
  return list.map((current, position) => (position === index ? item : current));
}

function insertAt(list, index, item) {
  return [...list.slice(0, index), item, ...list.slice(index)];
}

