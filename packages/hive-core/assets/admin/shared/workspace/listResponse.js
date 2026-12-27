// No React or Sulu, so node tests cover it.

/** A list request that failed, with the HTTP status when the server answered. */
export class ListRequestError extends Error {
  constructor(status, message = `HTTP ${status}`) {
    super(message);
    this.name = 'ListRequestError';
    this.status = status;
  }
}

/** The answer's JSON, or a ListRequestError carrying the status and the server's message when it sent one. */
export function listJson(response) {
  return response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      throw new ListRequestError(response.status, data?.message || data?.detail || `HTTP ${response.status}`);
    }

    return data;
  });
}

/** `'session'` once the login has ended, so the editor logs in again instead of retrying; else `'load'`. */
export function failureOf(error) {
  return error?.status === 401 ? 'session' : 'load';
}
