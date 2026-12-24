const ENDPOINT = '/admin/api/hive/discounts';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

export const loadDiscounts = (query) => fetch(`${ENDPOINT}?${query}`, { credentials: 'same-origin', headers: HEADERS }).then((response) => {
  if (!response.ok) {
    throw new Error(String(response.status));
  }

  return response.json();
});

export const removeDiscount = (id) => fetch(`${ENDPOINT}/${encodeURIComponent(id)}`, { method: 'DELETE', credentials: 'same-origin', headers: HEADERS }).then((response) => {
  if (!response.ok) {
    throw new Error(String(response.status));
  }
});
