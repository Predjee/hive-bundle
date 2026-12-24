// No React or Sulu, so node tests cover it.

/** The setup's lists by the `kind` their view names: where their rows come from and how a row is told. */
export const SETUP_KINDS = {
  'product-types': { endpoint: '/admin/api/hive/catalog/product-types', resourceKey: 'hive_catalog_product_types' },
  properties: { endpoint: '/admin/api/hive/catalog/properties', resourceKey: 'hive_catalog_properties' },
  tabs: { endpoint: '/admin/api/hive/catalog/tabs', resourceKey: 'hive_catalog_tabs' },
};

const nonEmpty = (parts) => parts.filter((part) => typeof part === 'string' && part.trim() !== '').join(' · ') || null;

/** The line under a row's name: "12 properties · varies in Colour, Size", "Choice · Specifications", "8 properties". */
export function summaryOf(kind, row, t) {
  if (kind === 'properties') {
    return nonEmpty([row?.kind, row?.tab]);
  }
  const count = Number.isInteger(row?.properties) ? t('properties_count_text', { count: row.properties }) : null;

  return nonEmpty([count, row?.variesIn ? t('varies_in_text', { properties: row.variesIn }) : null]);
}

/** What a property is, as badges: per language, filterable. */
export function flagsOf(kind, row) {
  if (kind !== 'properties') {
    return [];
  }

  return ['translatable', 'filterable'].filter((flag) => row?.[flag] === true);
}
