import { countQuery } from './bulkScope';

const ENDPOINT = '/admin/api/hive/catalog/bulk-edits';
const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

function json(response) {
  return response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      throw new Error(data.detail ?? data.message ?? String(response.status));
    }

    return data;
  });
}

export function countProducts(scope, locale) {
  return fetch(`${ENDPOINT}/count?${countQuery(scope, locale)}`, { credentials: 'same-origin', headers: HEADERS }).then(json);
}

export function startBulkEdit(scope, locale, form) {
  return fetch(`${ENDPOINT}?locale=${encodeURIComponent(locale)}`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { ...HEADERS, 'Content-Type': 'application/json' },
    body: JSON.stringify({ ...scope, form }),
  }).then(json);
}

export function loadJob(id) {
  return fetch(`${ENDPOINT}/${encodeURIComponent(id)}`, { credentials: 'same-origin', headers: HEADERS }).then(json);
}
