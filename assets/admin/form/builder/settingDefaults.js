/**
 * What a new field starts with: the switches whose `default_value` is on, and a choice with a `new_value`. A field that is already there keeps what it has, so the
 * choice is no `default_value`: Sulu fills that in on opening.
 */
export function settingDefaults(schema) {
  return Object.entries(schema ?? {}).reduce((defaults, [name, entry]) => {
    if (entry?.items) {
      return { ...defaults, ...settingDefaults(entry.items) };
    }

    if (entry?.options?.new_value) {
      return { ...defaults, [name]: entry.options.new_value.value };
    }

    return entry?.type === 'checkbox' && entry.options?.default_value?.value === true ? { ...defaults, [name]: true } : defaults;
  }, {});
}
