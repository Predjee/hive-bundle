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

/** A new property of the general tab, with its kind. */
export const createProperty = (label, type, locale) => post('properties', locale, { label, type }).then((property) => ({ value: property.id, label: property.label ?? label }));

/** The kinds a new property can have, as `{value, labelKey}`. */
export const loadPropertyKinds = (locale) => get('property-kinds', locale);

export const createProductType = (label, locale) => post('product-types', locale, { label }).then((type) => ({ value: type.id, label: type.label }));

export const loadCategoryOptions = (locale) => get('categories?outline=1', locale)
  .then((data) => (data._embedded?.hive_catalog_categories ?? []).map((row) => ({ value: row.id, label: row.path })));

export const loadProductTypeOptions = (locale) => get('product-types?limit=100', locale)
  .then((data) => (data._embedded?.hive_catalog_product_types ?? []).map((row) => ({ value: row.id, label: row.label })));

/** The properties variants can differ in (choices and yes-or-no), as pill choices. */
export const loadVaryingProperties = (locale) => get('properties?limit=100', locale)
  .then((data) => (data._embedded?.hive_catalog_properties ?? []).filter((row) => row.canVary).map((row) => ({ value: row.id, label: row.label })));

/** A new type's axes: each becomes a property set per variant, and what the variants differ in. */
export function varyTypeIn(typeId, propertyIds, locale) {
  return fetch(`${API}/product-types/${encodeURIComponent(typeId)}?locale=${encodeURIComponent(locale)}`, {
    credentials: 'same-origin', headers: HEADERS,
  }).then(listJson).then((type) => {
    const others = (type.attributes ?? []).filter((row) => !propertyIds.includes(row.attribute) && row.mode !== 'per_variant');
    const axes = propertyIds.map((attribute) => ({ type: 'attribute', attribute, mode: 'per_variant', required: true }));

    return fetch(`${API}/product-types/${encodeURIComponent(typeId)}?locale=${encodeURIComponent(locale)}`, {
      method: 'PUT', credentials: 'same-origin', headers: HEADERS, body: JSON.stringify({ ...type, attributes: [...others, ...axes], axes: propertyIds }),
    }).then(listJson);
  });
}
