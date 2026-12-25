// Free of React so they can be tested on their own.

/**
 * What a variant's axis value reads as: the choice's label, or the axis's label with yes or no for a yes-or-no axis.
 * `form` is the variant block's form schema, `field` the axis's field name.
 */
export function axisText(form, field, value, words) {
  const schema = form?.[field];
  const choices = schema?.options?.values?.value;
  if (Array.isArray(choices)) {
    return choices.find((choice) => choice.name === value)?.title ?? words.none;
  }
  if (typeof value === 'boolean') {
    return value ? words.yes : words.no;
  }

  return words.none;
}

/** A variant's values in axis order, as one line: "Red · S". */
export function variantName(form, axes, variant, words) {
  return axes.map((field) => axisText(form, field, variant?.[field], words)).join(' · ');
}

/** Stock as typed: empty is not counted (null), anything else a whole number of at least zero. */
export function stockOf(text) {
  const trimmed = String(text).trim();
  if (trimmed === '') {
    return null;
  }
  const number = Number(trimmed);

  return Number.isInteger(number) && number >= 0 ? number : undefined;
}

const TYPED = ['text_line', 'number'];

/**
 * The columns other slices add, by the names the field's `columns` option gives. Only typed values fit a cell; any other
 * field stays under *Details per variant*.
 */
export const addedColumns = (form, names) => names
  .filter((name) => TYPED.includes(form?.[name]?.type))
  .map((name) => ({ name, label: form[name].label ?? name, type: form[name].type, locked: isLocked(form, name) }));

/** An added field as typed: empty is null, which reads the product's value. */
export function addedValueOf(column, text) {
  const trimmed = String(text).trim();
  if (trimmed === '') {
    return null;
  }

  return column.type === 'number' && !Number.isNaN(Number(trimmed)) ? Number(trimmed) : trimmed;
}

/** The variants with one field of one of them changed. */
export const withChange = (variants, index, field, value) => variants.map((variant, at) => (at === index ? { ...variant, [field]: value } : variant));

/** Whether another system fills in the field, so it is only read here. */
export const isLocked = (form, field) => form?.[field]?.disabledCondition === 'true';

/** Whether another system says which variants there are: then their article number and whether they are offered are its own. */
export const isSourced = (form) => isLocked(form, 'sku');

/** Whether stock is filled in here; another system may count it. */
export const countsStock = (form) => form?.stock?.visibleCondition !== 'false';
