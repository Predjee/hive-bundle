const ENDPOINT = '/admin/api/hive/invoice-layout';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

/** A refused request rejects with an Error carrying `violations`, the reasons the server gave. */
const json = (response) =>
  response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      throw Object.assign(new Error(data?.message || ''), { violations: Array.isArray(data?.violations) ? data.violations : [] });
    }

    return data;
  });

const send = (method, path, body) => fetch(`${ENDPOINT}${path}`, {
  method,
  credentials: 'same-origin',
  headers: { ...HEADERS, 'Content-Type': 'application/json' },
  body: JSON.stringify(body),
});

const get = (path) => fetch(`${ENDPOINT}${path}`, { credentials: 'same-origin', headers: HEADERS });

export const loadInvoiceLayout = () => get('').then(json);

/** Every saved version, newest first. */
export const loadInvoiceLayoutVersions = () => get('/versions').then(json).then((data) => data.versions);

/** A saved version as the editor reads a layout: definition, whether it has a logo, number and date. */
export const loadInvoiceLayoutVersion = (id) => get(`/versions/${encodeURIComponent(id)}`).then(json);

/** `logo` is `'keep'`, `null` to remove it, or the id of the media item to copy. */
export const saveInvoiceLayout = (definition, logo) => send('PUT', '', { definition, logo }).then(json);

/** Resolves to the rendered invoice as a Blob. */
export const previewInvoiceLayout = (definition, logo, source, locale) =>
  send('POST', '/preview', { definition, logo, source, locale }).then((response) => (response.ok ? response.blob() : json(response)));

/** Resolves to a saved version rendered as a Blob. */
export const previewInvoiceLayoutVersion = (id, source, locale) =>
  get(`/versions/${encodeURIComponent(id)}/preview?${new URLSearchParams({ source, locale })}`)
    .then((response) => (response.ok ? response.blob() : json(response)));
