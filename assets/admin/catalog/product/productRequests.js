const endpoint = (id, action, locale) => `/admin/api/hive/catalog/products/${encodeURIComponent(id)}/${action}?locale=${encodeURIComponent(locale)}`;

function post(url, body) {
  return fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(body),
  }).then((response) => response.json().catch(() => ({})).then((data) => {
    if (!response.ok) {
      throw new Error(data.detail ?? data.message ?? String(response.status));
    }

    return data;
  }));
}

export const copyProduct = (id, locale, sku, withVariants) => post(endpoint(id, 'copy', locale), { sku, withVariants });

export const copyLanguage = (id, locale, from, overwrite) => post(endpoint(id, 'copy-language', locale), { from, overwrite });
