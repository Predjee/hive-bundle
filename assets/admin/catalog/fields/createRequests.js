import { listJson } from '../../shared/workspace/listResponse';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' };
const API = '/admin/api/hive/catalog';

let rights = null;

/** What the editor may create from a field; asked once per page load. */
export function createRights() {
  if (rights === null) {
    rights = fetch(`${API}/create-rights`, { credentials: 'same-origin', headers: HEADERS }).then(listJson).catch(() => ({}));
  }

  return rights;
}

function post(path, locale, body) {
  return fetch(`${API}/${path}?locale=${encodeURIComponent(locale)}`, {
    method: 'POST', credentials: 'same-origin', headers: HEADERS, body: JSON.stringify(body),
  }).then(listJson);
}

const get = (path, locale) => fetch(`${API}/${path}${path.includes('?') ? '&' : '?'}locale=${encodeURIComponent(locale)}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);

export const offerChoice = (propertyId, label, locale) => post(`properties/${encodeURIComponent(propertyId)}/choices`, locale, { label });

export const createCategory = (name, locale) => post('categories', locale, { name }).then((category) => ({ value: category.id, label: category.name }));

export const createProductType = (label, locale) => post('product-types', locale, { label }).then((type) => ({ value: type.id, label: type.label }));

export const loadCategoryOptions = (locale) => get('categories?outline=1', locale)
  .then((data) => (data._embedded?.hive_catalog_categories ?? []).map((row) => ({ value: row.id, label: row.path })));

export const loadProductTypeOptions = (locale) => get('product-types?limit=100', locale)
  .then((data) => (data._embedded?.hive_catalog_product_types ?? []).map((row) => ({ value: row.id, label: row.label })));
