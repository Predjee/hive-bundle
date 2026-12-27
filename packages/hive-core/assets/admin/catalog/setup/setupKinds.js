// No React or Sulu, so node tests cover it.

const SETUP_KINDS = {
  hive_catalog_product_types: 'product-types',
  hive_catalog_properties: 'properties',
  hive_catalog_tabs: 'tabs',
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

/** The setup's lists by their resource: `t` translates under `yiggle_hive.catalog.setup`. */
export const setupDescribers = (t) => Object.fromEntries(Object.entries(SETUP_KINDS).map(([resourceKey, kind]) => [resourceKey, (row) => ({
  sub: summaryOf(kind, row, t),
  badges: flagsOf(kind, row).map((flag) => ({ text: t(`column.${flag}`) })),
})]));
