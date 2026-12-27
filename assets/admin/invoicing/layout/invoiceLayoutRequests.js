import { readJson, sendJson } from '../../shared/request';
import { layoutViolations } from './invoiceLayoutState';

const ENDPOINT = '/admin/api/hive/invoice-layout';

/** A refused request rejects with an Error carrying `violations`, the reasons the server gave. */
const json = (response) => readJson(response).catch((error) => {
  throw Object.assign(error, { violations: layoutViolations(error.data) });
});

const get = (path) => sendJson('GET', `${ENDPOINT}${path}`);

const blobOrError = (response) => (response.ok ? response.blob() : json(response));

export const loadInvoiceLayout = () => get('').then(json);

/** Every saved version, newest first. */
export const loadInvoiceLayoutVersions = () => get('/versions').then(json).then((data) => data.versions);

/** A saved version as the editor reads a layout: definition, whether it has a logo, number and date. */
export const loadInvoiceLayoutVersion = (id) => get(`/versions/${encodeURIComponent(id)}`).then(json);

/** The house style and its logo are taken as they are now. */
export const saveInvoiceLayout = (definition) => sendJson('PUT', ENDPOINT, { definition }).then(json);

/** Resolves to the rendered invoice as a Blob. */
export const previewInvoiceLayout = (definition, source, locale) =>
  sendJson('POST', `${ENDPOINT}/preview`, { definition, source, locale }).then(blobOrError);

/** Resolves to a saved version rendered as a Blob. */
export const previewInvoiceLayoutVersion = (id, source, locale) =>
  get(`/versions/${encodeURIComponent(id)}/preview?${new URLSearchParams({ source, locale })}`).then(blobOrError);
