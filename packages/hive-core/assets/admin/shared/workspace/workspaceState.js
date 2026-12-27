// No Sulu or DOM imports, so node tests run it as is.

const DEBOUNCE_MS = 150;

export const ALL_VIEW = 'all';

/**
 * Stays at the first or last row instead of wrapping. Without a current selection, down starts at the first row and up
 * at the last.
 */
export function moveSelection(ids, currentId, delta) {
  if (ids.length === 0) {
    return null;
  }

  const index = ids.indexOf(currentId);
  if (index === -1) {
    return delta < 0 ? ids[ids.length - 1] : ids[0];
  }

  return ids[Math.min(ids.length - 1, Math.max(0, index + delta))];
}

/** The row to choose once `id` is gone: the next one, or the one before it at the end of the list. */
export function nextAfterRemoval(ids, id) {
  if (ids.length <= 1) {
    return null;
  }

  return moveSelection(ids, id, ids.indexOf(id) === ids.length - 1 ? -1 : 1);
}

/** A row already shown (new records shift pages) is not repeated. */
export function appendPage(rows, nextRows) {
  const seen = new Set(rows.map((row) => row.id));

  return [...rows, ...nextRows.filter((row) => !seen.has(row.id))];
}

export function hasMore(rows, total) {
  return rows.length < total;
}

/** Anything but a non-empty string means nothing is selected. */
export function selectionFromAttribute(value) {
  return typeof value === 'string' && value !== '' ? value : null;
}

/** `filters` are `[name, value]` pairs of the editor's filters. */
export function listQuery({ page, limit, chip, search, filters = [] }) {
  const query = new URLSearchParams({ page: String(page), limit: String(limit) });
  if (chip && chip !== ALL_VIEW) {
    query.set('chip', chip);
  }
  if (search) {
    query.set('search', search);
  }
  for (const [name, value] of filters) {
    query.append(name, value);
  }

  return query.toString();
}

/**
 * `'none'` when there is nothing to list at all, `'filtered'` when only the view, search or filters hide the rows,
 * `null` while rows show.
 */
export function emptyStateOf({ rows, counts, chip, search, filtering = false }) {
  if (rows.length > 0) {
    return null;
  }

  const all = counts.find((count) => count.key === ALL_VIEW);
  const nothingAtAll = all === undefined ? chip === ALL_VIEW || !chip : all.count === 0;
  if (!search && !filtering && nothingAtAll) {
    return 'none';
  }

  return 'filtered';
}

/** Only the last call within `wait` runs, for search typing and keyboard navigation. */
export function debounce(fn, ms = DEBOUNCE_MS, timers = {}) {
  // Taken out of globalThis so they are not called with another `this`.
  const { setTimeout: schedule = globalThis.setTimeout, clearTimeout: unschedule = globalThis.clearTimeout } = timers;
  let handle = null;
  const debounced = (...args) => {
    if (handle !== null) {
      unschedule(handle);
    }
    handle = schedule(() => {
      handle = null;
      fn(...args);
    }, ms);
  };
  debounced.cancel = () => {
    if (handle !== null) {
      unschedule(handle);
      handle = null;
    }
  };

  return debounced;
}

/** So the selection and loaded pages stay. */
export function replaceRow(rows, row) {
  if (!row || typeof row.id !== 'string') {
    return rows;
  }

  return rows.map((current) => (current.id === row.id ? { ...current, ...row } : current));
}

/** The views as `ViewMenu` takes them, from the counts the server sends. */
export function viewsOf(counts) {
  return counts.map((count) => ({ id: count.key, label: count.label, count: count.count }));
}
