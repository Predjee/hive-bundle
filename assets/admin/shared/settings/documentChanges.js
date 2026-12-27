// Which sections of a settings document the editor changed. Free of React and Sulu, so node tests cover it.

import { DISPLAY_TYPES, sectionId } from './documentModel.js';
import { startOf } from './fieldModel.js';

const same = (a, b) => JSON.stringify(a ?? null) === JSON.stringify(b ?? null);

const isEmpty = (value) => value === null || value === undefined || value === '';

/** A field that fills an empty value with its own default on load has not been changed by the editor. */
function changedField(field, saved, current) {
  const was = saved?.[field.name];
  const is = current?.[field.name];
  if (isEmpty(was) && startOf(field) !== undefined && same(startOf(field), is)) {
    return false;
  }

  return !same(was, is);
}

export function changedSections(sections, saved, current) {
  const changed = new Set();
  sections.forEach((section, index) => {
    const fields = (section?.fields ?? []).filter((field) => !DISPLAY_TYPES.includes(field.type));
    if (fields.some((field) => changedField(field, saved, current))) {
      changed.add(sectionId(section, index));
    }
  });

  return changed;
}
