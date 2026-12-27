const URL = '/admin/api/hive/shop-settings/shop/tax-rates';

// Each answers with the shop's rates as they are after the request.

function request(method, url, body) {
  return fetch(url, {
    method,
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: body === undefined ? undefined : JSON.stringify(body),
  }).then((response) => response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      const error = new Error(typeof data.detail === 'string' ? data.detail : `HTTP ${response.status}`);
      error.property = data.property;
      throw error;
    }

    return data;
  }));
}

export const loadRates = () => request('GET', URL);

export const addRate = (rate) => request('POST', URL, rate);

export const removeRate = (id) => request('DELETE', `${URL}/${encodeURIComponent(id)}`);
