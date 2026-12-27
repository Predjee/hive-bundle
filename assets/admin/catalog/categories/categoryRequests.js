import { listJson } from '../../shared/workspace/listResponse';

const ENDPOINT = '/admin/api/hive/catalog/categories';
const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

export const loadOutline = (locale) =>
  fetch(`${ENDPOINT}?outline=1&locale=${encodeURIComponent(locale)}`, { credentials: 'same-origin', headers: HEADERS })
    .then(listJson)
    .then((data) => data._embedded?.hive_catalog_categories ?? []);

export function moveCategory(id, destination, locale) {
  const query = new URLSearchParams({ action: 'move', destination, locale });

  return fetch(`${ENDPOINT}/${encodeURIComponent(id)}?${query}`, { method: 'POST', credentials: 'same-origin', headers: HEADERS }).then(listJson);
}
