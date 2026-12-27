// Small readers shared by the field operations and what depends on a field.

import { fieldsOf } from './builderState.js';

export function fieldAt(steps, at) {
  return fieldsOf(steps?.[at?.step])[at?.field] ?? null;
}

export function uses(conditions, reference) {
  return rulesOf(conditions).some((rule) => refersTo(rule, reference));
}

export function refersTo(rule, reference) {
  return rule?.field?.step === reference.step && rule?.field?.name === reference.name;
}

export function rulesOf(conditions) {
  return Array.isArray(conditions?.rules) ? conditions.rules : [];
}

export function unique(values) {
  return [...new Set(values.filter(Boolean))];
}

export function listOf(value) {
  return Array.isArray(value) ? value : [];
}

export function labelOf(field) {
  return textOf(field?.label) || nameOf(field);
}

export function nameOf(field) {
  return textOf(field?.name);
}

export function textOf(value) {
  return typeof value === 'string' ? value.trim() : '';
}
