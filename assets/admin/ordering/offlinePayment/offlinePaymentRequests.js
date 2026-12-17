// `endpoint` is an action endpoint the pane allowed (isAllowedEndpoint).

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

const json = (response) =>
  response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      throw new Error(data?.message || '');
    }

    return data;
  });

export const loadOfflinePaymentOptions = (endpoint) =>
  fetch(endpoint, { credentials: 'same-origin', headers: HEADERS }).then(json);

// `endpoint` may carry the action's own suffix, such as `/difference`.
export const postOfflinePaymentEntry = (endpoint, payload) =>
  fetch(endpoint, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { ...HEADERS, 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  }).then(json);
