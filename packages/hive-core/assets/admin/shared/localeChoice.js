/** The content language choice in a view's toolbar, when the site has more than one. */
export function localeChoice(locales, value, onChange) {
  const options = Array.isArray(locales) ? locales : [];

  return options.length > 1 ? { value, onChange, options: options.map((locale) => ({ value: locale, label: locale })) } : undefined;
}
