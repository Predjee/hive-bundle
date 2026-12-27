// No React or Sulu, so node tests cover it.

export const COLUMNS = ['email', 'first_name', 'last_name', 'name', 'phone', 'street', 'postal_code', 'city', 'country', 'labels'];

export const hasEmail = (columns) => columns.includes('email');

/** A column means one thing, so what another one meant is let go. */
export const choose = (columns, position, column) => columns.map((current, index) => {
  if (index === position) {
    return column;
  }

  return column !== '' && current === column ? '' : current;
});

const NOTHING = { added: 0, completed: 0, known: 0, no_email: 0 };

/** Adds up the parts, as the server answers one part at a time. */
export function together(total, part) {
  const counts = total?.counts ?? NOTHING;

  return {
    counts: Object.fromEntries(Object.keys(NOTHING).map((key) => [key, counts[key] + (part.counts?.[key] ?? 0)])),
    without: [...(total?.without ?? []), ...(part.without ?? [])],
  };
}

export const doneRows = (total) => Object.values(total?.counts ?? NOTHING).reduce((sum, count) => sum + count, 0);

/** What is sent with every part. */
export function formOf(file, fields) {
  const form = new FormData();
  form.append('file', file);
  Object.entries(fields).forEach(([key, value]) => {
    if (Array.isArray(value)) {
      value.forEach((item, index) => form.append(`${key}[${index}]`, item));
    } else {
      form.append(key, String(value));
    }
  });

  return form;
}
