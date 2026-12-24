// Free of React so they can be tested on their own.

/** Router attributes carry the scope as one string, so a reload keeps it. */
export const encodeScope = (scope) => JSON.stringify(scope);

export function decodeScope(text) {
  try {
    const scope = JSON.parse(text ?? '');

    return {
      ids: Array.isArray(scope.ids) ? scope.ids.map(String) : [],
      filter: scope.filter && typeof scope.filter === 'object' ? scope.filter : {},
      search: typeof scope.search === 'string' ? scope.search : null,
    };
  } catch {
    return { ids: [], filter: {}, search: null };
  }
}

/** The query of the count request. */
export function countQuery(scope, locale) {
  const query = new URLSearchParams({ locale });
  scope.ids.forEach((id) => query.append('ids[]', id));
  Object.entries(scope.filter).forEach(([key, value]) => {
    (Array.isArray(value) ? value : [value]).forEach((one) => query.append(`filter[${key}][]`, String(one)));
  });
  if (scope.search) {
    query.set('search', scope.search);
  }

  return query.toString();
}
