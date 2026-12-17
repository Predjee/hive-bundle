// Where an item sits in the builder: its focus key and the label it is announced with. Free of React and Sulu.
import { itemKey } from './builderFocus.js';
import { fieldRows, fieldsOf, rowFieldRows, rowFieldsOf } from './builderState.js';

export const fieldKeyAt = (steps, step, field) => itemKey(fieldsOf(steps[step])[field], field);

export const rowKeyAt = (steps, step, field, row) =>
  `${fieldKeyAt(steps, step, field)}/${itemKey(rowFieldsOf(fieldsOf(steps[step])[field])[row], row)}`;

/** `null` when the field has no label yet. */
export const fieldLabelAt = (step, field) => fieldRows(step, [])[field]?.label || null;

/** `null` when the row field has no label yet. */
export const rowLabelAt = (group, row) => rowFieldRows(group, [])[row]?.label || null;
