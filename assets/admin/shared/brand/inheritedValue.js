// What an empty settings field follows, read from the form data at the path its `inherited_from` option names.
// Free of React and Sulu, so node tests cover it.

import { beneathOf } from './brandPreview.js';
import { isHex } from './readable.js';

const BENEATH = '_preview.beneath.';

const isEmpty = (value) => value === null || value === undefined || value === '';

function valueAt(data, path) {
  return String(path).split('.').reduce((node, key) => (node !== null && typeof node === 'object' ? node[key] : undefined), data);
}

/**
 * Null while the field has a value of its own or nothing lies beneath it. A colour comes with its swatch, a choice
 * with its label and a number with its unit.
 */
export function inheritedValue(field, data, choices = []) {
  const path = field?.options?.inherited_from;
  if (!path || !isEmpty(data?.[field.name])) {
    return null;
  }

  const value = path.startsWith(BENEATH) ? beneathOf(data)[path.slice(BENEATH.length)] : valueAt(data, path);
  if (isEmpty(value)) {
    return null;
  }
  if (isHex(value)) {
    return { text: value.toLowerCase(), swatch: value.toLowerCase(), source: field.options.inherited_source ?? null };
  }

  const choice = choices.find((entry) => String(entry.value) === String(value));
  const unit = field.options.inherited_unit ? ` ${field.options.inherited_unit}` : '';

  return { text: choice ? choice.label : `${value}${unit}`, swatch: null, source: field.options.inherited_source ?? null };
}
