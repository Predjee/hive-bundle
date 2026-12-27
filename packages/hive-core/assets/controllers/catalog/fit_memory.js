/**
 * Which car, printer or other thing a visitor has, kept in their own browser under the property that says what products fit.
 * It works without: a browser that keeps nothing asks again.
 */
const KEY = 'hive_fit';

/**
 * @param {Storage|undefined} storage
 * @returns {Record<string, string>}
 */
function all(storage) {
  try {
    const kept = JSON.parse(storage?.getItem(KEY) ?? '{}');

    return kept && typeof kept === 'object' && !Array.isArray(kept) ? kept : {};
  } catch {
    return {};
  }
}

/**
 * @param {Storage|undefined} storage
 * @param {string} code
 * @returns {string|null}
 */
export function remembered(storage, code) {
  const item = all(storage)[code];

  return typeof item === 'string' && item !== '' ? item : null;
}

/**
 * @param {Storage|undefined} storage
 * @param {string} code
 * @param {string|null} item null forgets it
 */
export function remember(storage, code, item) {
  const kept = all(storage);
  if (item === null) {
    delete kept[code];
  } else {
    kept[code] = item;
  }
  try {
    storage?.setItem(KEY, JSON.stringify(kept));
  } catch {
    // A full or closed storage: the visitor is asked again next time.
  }
}

/**
 * The storage of the browser; reading it throws where a visitor blocks it.
 *
 * @returns {Storage|undefined}
 */
export function browserStorage() {
  try {
    return window.localStorage;
  } catch {
    return undefined;
  }
}

/**
 * The address of the same list with only what fits; null when the visitor already chose there, also to see everything.
 *
 * @param {string} address
 * @param {string} code
 * @param {string|null} item
 * @returns {string|null}
 */
export function narrowed(address, code, item) {
  const url = new URL(address);
  const name = `fit[${code}]`;
  if (item === null || url.searchParams.has(name)) {
    return null;
  }
  url.searchParams.set(name, item);
  url.searchParams.delete('page');

  return url.toString();
}
