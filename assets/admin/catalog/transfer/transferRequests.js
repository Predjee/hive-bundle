const ENDPOINT = '/admin/api/hive/catalog/imports';
const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

function json(response) {
  return response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      throw new Error(data.detail ?? data.message ?? String(response.status));
    }

    return data;
  });
}

export function uploadImport(file, locale) {
  const body = new FormData();
  body.append('file', file);

  return fetch(`${ENDPOINT}?locale=${encodeURIComponent(locale)}`, { method: 'POST', credentials: 'same-origin', headers: HEADERS, body }).then(json);
}

export function startImport(preview, mapping, trial, locale) {
  return fetch(`${ENDPOINT}/${encodeURIComponent(preview.upload)}?locale=${encodeURIComponent(locale)}`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { ...HEADERS, 'Content-Type': 'application/json' },
    body: JSON.stringify({ format: preview.format, mapping, trial }),
  }).then(json);
}
