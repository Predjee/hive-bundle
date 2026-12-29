// No page, so node tests cover it. The texts are those of the admin, with `{name}` and `{count, plural, one {# visit} other {# visits}}`.

const closing = (text, from) => {
  for (let depth = 0, at = from; at < text.length; at++) {
    depth += { '{': 1, '}': -1 }[text[at]] ?? 0;
    if (depth === 0) {
      return at;
    }
  }

  return text.length;
};

/** `one {# visit} other {# visits}` as `{one: '# visit', other: '# visits'}`. */
function formsOf(text) {
  const forms = {};
  for (let at = 0; text.indexOf('{', at) !== -1;) {
    const start = text.indexOf('{', at);
    const end = closing(text, start);
    forms[text.slice(at, start).trim()] = text.slice(start + 1, end);
    at = end + 1;
  }

  return forms;
}

function value(inside, parameters, locale) {
  const [name, , ...forms] = inside.split(',');
  const given = parameters[name.trim()] ?? '';
  if (forms.length === 0) {
    return String(given);
  }
  const choices = formsOf(forms.join(','));
  const chosen = choices[`=${given}`] ?? choices[new Intl.PluralRules(locale).select(Number(given))] ?? choices.other ?? '';

  return filled(chosen.replaceAll('#', new Intl.NumberFormat(locale).format(Number(given))), parameters, locale);
}

export function filled(text, parameters = {}, locale = 'en') {
  const start = text.indexOf('{');
  if (start === -1) {
    return text;
  }
  const end = closing(text, start);

  return text.slice(0, start) + value(text.slice(start + 1, end), parameters, locale) + filled(text.slice(end + 1), parameters, locale);
}
