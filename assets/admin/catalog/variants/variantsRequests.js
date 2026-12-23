const endpoint = (productId, suffix = '') => `/admin/api/hive/catalog/products/${encodeURIComponent(productId)}/variants${suffix}`;

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

function json(response) {
  return response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      throw new Error(data.detail ?? data.message ?? String(response.status));
    }

    return data;
  });
}

export function loadVariants(productId, locale) {
  return fetch(`${endpoint(productId)}?locale=${encodeURIComponent(locale)}`, { credentials: 'same-origin', headers: HEADERS }).then(json);
}

function post(url, body) {
  return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { ...HEADERS, 'Content-Type': 'application/json' }, body: JSON.stringify(body) }).then(json);
}

export function generateVariants(productId, locale, axes, skuPattern) {
  return post(`${endpoint(productId, '/generate')}?locale=${encodeURIComponent(locale)}`, { axes, skuPattern });
}

/** `action` is activate, deactivate or remove. */
export function changeVariants(productId, locale, action, ids) {
  return post(`${endpoint(productId, `/${action}`)}?locale=${encodeURIComponent(locale)}`, { ids });
}
