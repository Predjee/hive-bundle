import { listJson } from '../../shared/workspace/listResponse';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

export const loadProducts = (query) => fetch(`/admin/api/hive/catalog/products?${query}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);

export const loadProductFilters = (locale) =>
  fetch(`/admin/api/hive/catalog/product-filters?locale=${encodeURIComponent(locale)}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);

export const removeProduct = (id) =>
  fetch(`/admin/api/hive/catalog/products/${encodeURIComponent(id)}`, { method: 'DELETE', credentials: 'same-origin', headers: HEADERS }).then((response) => {
    if (!response.ok) {
      throw new Error(String(response.status));
    }
  });
