// Free of React so they can be tested on their own.

/** What the list hands to *Change products*: the ticked products, or else the list's search and filters. */
export function scopeFromList(selectionIds, filter, search) {
  const ids = (selectionIds ?? []).map(String);
  if (ids.length > 0) {
    return { ids, filter: {}, search: null };
  }

  const kept = Object.fromEntries(Object.entries(filter ?? {}).filter(([, value]) => value !== undefined && value !== null && value !== ''));

  return { ids: [], filter: kept, search: search && String(search).trim() !== '' ? String(search).trim() : null };
}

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

/** A job is followed until it is done; the bar shows how far it got. */
export function progressOf(job) {
  if (!job || job.total === 0) {
    return 1;
  }

  return Math.min(1, job.done / job.total);
}

export const isFinished = (job) => job?.status === 'done';
