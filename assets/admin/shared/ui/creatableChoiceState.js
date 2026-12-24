// No React or Sulu, so node tests cover it.

const normal = (text) => String(text ?? '').trim().toLocaleLowerCase();

const isList = (value) => Array.isArray(value) || (typeof value === 'object' && value !== null && typeof value.length === 'number');

/** The chosen values as a list, whether the field takes one or several; a MobX 4 array counts as a list too. */
export function chosenOf(value) {
  if (isList(value)) {
    return Array.from(value).filter((one) => one !== null && one !== undefined && one !== '');
  }

  return value === null || value === undefined || value === '' ? [] : [value];
}

/**
 * What the list offers for the typed text: the options holding it that are not chosen yet, then *New "…"* when
 * creating is allowed and no option has exactly that name.
 */
export function itemsFor(options, chosen, text, canCreate) {
  const typed = normal(text);
  const matches = options.filter((option) => !chosen.includes(option.value) && (typed === '' || normal(option.label).includes(typed)));
  const exact = options.some((option) => normal(option.label) === typed);
  const items = matches.map((option) => ({ kind: 'option', option }));

  return canCreate && typed !== '' && !exact ? [...items, { kind: 'create', text: String(text).trim() }] : items;
}

/** The value after choosing `id`: added for a field that takes several, in place of the old one otherwise. */
export function withChosen(value, id, multiple) {
  return multiple ? [...chosenOf(value).filter((one) => one !== id), id] : id;
}

export function withoutChosen(value, id, multiple) {
  return multiple ? chosenOf(value).filter((one) => one !== id) : null;
}

/** An option the editor has chosen but the list does not hold (yet) still shows by its id rather than vanishing. */
export function labelOf(options, id) {
  return options.find((option) => option.value === id)?.label ?? id;
}
