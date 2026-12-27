// How a settings field reads and writes its value: the options Sulu expects, choices, switches and the field's entry
// in Sulu's form schema. Free of React and Sulu, so node tests cover it.

/** `{name: {name, value}}`, lists of `{name, value, title}`. */
export function toSchemaOptions(options) {
  const schemaOptions = {};
  Object.entries(options ?? {}).forEach(([name, value]) => {
    if (Array.isArray(value)) {
      schemaOptions[name] = {
        name,
        value: value.map((entry) => (entry !== null && typeof entry === 'object'
          ? { name: entry.name, value: entry.value ?? entry.name, title: entry.title ?? undefined }
          : { name: entry, value: entry })),
      };
    } else {
      schemaOptions[name] = { name, value };
    }
  });

  return schemaOptions;
}

// Sulu's form schema lives in MobX 4, whose observable arrays are array-likes that fail Array.isArray.
const listOf = (value) => {
  if (Array.isArray(value)) {
    return value;
  }

  return value !== null && typeof value === 'object' && Number.isInteger(value.length) ? Array.from(value) : [];
};

const namedEntries = (field, suluEntry, option) => {
  const own = listOf(field?.options?.[option]);

  return (own.length > 0 ? own : listOf(suluEntry?.options?.[option]?.value))
    .filter((entry) => entry !== null && typeof entry === 'object' && entry.name !== undefined && entry.name !== null);
};

/**
 * The settings schema's own values first, Sulu's form schema second. The `cards` option adds each card's explanation
 * (title) and icon (value).
 */
export function choicesOf(field, suluEntry) {
  const details = new Map(namedEntries(field, suluEntry, 'cards').map((entry) => [String(entry.name), entry]));

  return namedEntries(field, suluEntry, 'values').map((entry) => {
    const detail = details.get(String(entry.name));

    return {
      value: entry.name,
      label: entry.title ?? String(entry.name),
      ...(detail?.title ? { help: detail.title } : {}),
      ...(detail?.value ? { icon: detail.value } : {}),
    };
  });
}

/** Every checkbox field, and a two-way select asked to be one (`display: switch`). */
export function isSwitch(field) {
  return field?.type === 'checkbox' || field?.options?.display === 'switch';
}

/** The document draws these itself; Sulu's own field types fill in their default on their own. */
const drawnHere = (field) => isSwitch(field) || ['cards', 'pills'].includes(field?.options?.display);

/** What a field is before anybody touched it. A switch is off then, not unknown. */
export function startOf(field) {
  return field?.options?.default_value ?? (field?.type === 'checkbox' ? false : undefined);
}

/** What a new record starts with, by field name; a stored value, also an empty one, is never replaced. */
export function missingDefaults(sections, data) {
  const fields = (sections ?? []).flatMap((section) => section?.fields ?? []);

  return Object.fromEntries(fields
    .filter((field) => drawnHere(field) && startOf(field) !== undefined && data?.[field.name] === undefined)
    .map((field) => [field.name, startOf(field)]));
}

/** A select drawn as a switch names its values in `on_value` and `off_value`; a checkbox stores the boolean. */
export function switchValue(field, value) {
  const on = field?.options?.on_value;
  if (on === undefined) {
    return { checked: Boolean(value), valueOf: (checked) => checked };
  }

  return { checked: value === on, valueOf: (checked) => (checked ? on : field.options.off_value) };
}

/** Sections hold their fields under `items`. */
export function suluEntryOf(schema, name) {
  if (schema === null || typeof schema !== 'object') {
    return null;
  }
  if (schema[name] && schema[name].type !== 'section') {
    return schema[name];
  }
  for (const entry of Object.values(schema)) {
    if (entry?.type === 'section') {
      const found = suluEntryOf(entry.items, name);
      if (found) {
        return found;
      }
    }
  }

  return null;
}
