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

/** The variants with one field of one of them changed. */
export const withChange = (variants, index, field, value) => variants.map((variant, at) => (at === index ? { ...variant, [field]: value } : variant));
