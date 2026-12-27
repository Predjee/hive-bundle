/** What a new field starts with: the switches whose `default_value` is on. A field that is already there keeps what it has. */
export function settingDefaults(schema) {
  return Object.entries(schema ?? {}).reduce((defaults, [name, entry]) => {
    if (entry?.items) {
      return { ...defaults, ...settingDefaults(entry.items) };
    }

    return entry?.type === 'checkbox' && entry.options?.default_value?.value === true ? { ...defaults, [name]: true } : defaults;
  }, {});
}
