// No React or Sulu, so node tests cover it.

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

/** A refused admin request: the HTTP status, the server's message (empty when it sent none) and its whole answer. */
export class RequestError extends Error {
  constructor(status, message, data = {}) {
    super(message);
    this.name = 'RequestError';
    this.status = status;
    this.data = data;
  }
}

/** The answer's JSON, or a RequestError. The message is the server's own, never a status code an editor cannot read. */
export function readJson(response) {
  return response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      throw new RequestError(response.status, data?.message || data?.detail || '', data ?? {});
    }

    return data;
  });
}

/** A GET to the admin API, answered as JSON. */
export const getJson = (url) => fetch(url, { credentials: 'same-origin', headers: HEADERS }).then(readJson);

/** A request with a JSON body, or with `FormData` as it is. */
export function sendJson(method, url, body = undefined) {
  const isForm = typeof FormData !== 'undefined' && body instanceof FormData;
  const headers = body === undefined || isForm ? HEADERS : { ...HEADERS, 'Content-Type': 'application/json' };

  return fetch(url, { method, credentials: 'same-origin', headers, body: body === undefined || isForm ? body : JSON.stringify(body) });
}

/** `sendJson`, answered as JSON. */
export const sendForJson = (method, url, body = undefined) => sendJson(method, url, body).then(readJson);
