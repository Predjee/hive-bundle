// No React or Sulu, so node tests cover it.

export const KNOWN_CHIPS = ['all', 'enabled', 'disabled', 'draft', 'incomplete', 'low', 'sold_out'];

export const NO_FILTERS = Object.freeze({});

/** What a view adds to the filters *Change products* and the export get, as the list's own filters name it. */
const VIEW_FILTERS = {
  enabled: { enabled: 'yes' },
  disabled: { enabled: 'no' },
  draft: { draft: 'yes' },
  incomplete: { complete: 'no' },
  low: { stock: ['low'] },
  sold_out: { stock: ['sold_out'] },
};

export function isFiltering(filters) {
  return Object.keys(filters).length > 0;
}

/** A group without ticked options filters nothing. */
export function toggleOption(filters, key, value) {
  const current = filters[key] ?? [];
  const next = current.includes(value) ? current.filter((one) => one !== value) : [...current, value];
  const kept = { ...filters };
  if (next.length === 0) {
    delete kept[key];
  } else {
    kept[key] = next;
  }

  return kept;
}

/** Only options the filter panel still offers, so a removed category or choice is no filter. */
export function withinGroups(filters, groups) {
  const kept = {};
  for (const group of groups) {
    const offered = group.options.map((option) => option.value);
    const chosen = (filters[group.key] ?? []).filter((value) => offered.includes(value));
    if (chosen.length > 0) {
      kept[group.key] = chosen;
    }
  }

  return kept;
}

/** In the `filter[...]` form the product list reads. */
export function filterParameters(filters) {
  return Object.entries(filters).flatMap(([key, values]) => values.map((value) => [`filter[${key}][]`, value]));
}

/** One token per group, "Category: Posters, Cards", in the order of the groups. */
export function filterTokens(filters, groups) {
  return groups
    .filter((group) => (filters[group.key] ?? []).length > 0)
    .map((group) => ({
      id: group.key,
      label: `${group.label}: ${group.options.filter((option) => filters[group.key].includes(option.value)).map((option) => option.label).join(', ')}`,
    }));
}

export function withoutToken(filters, key) {
  const kept = { ...filters };
  delete kept[key];

  return kept;
}

/** What *Change products* and the export reach: every product the view, the filters and the search show. */
export function scopeOf({ chip, filters, search }) {
  return { ids: [], filter: { ...filters, ...(VIEW_FILTERS[chip] ?? {}) }, search: search ? search : null };
}

/** Switched off, changes that are not live, then incomplete, then sold out or running low; a product shows every one that applies. */
export function rowBadges(row) {
  const badges = [];
  if (row?.enabled === false) {
    badges.push({ kind: 'disabled' });
  }
  if (row?.hasDraft === true) {
    badges.push({ kind: 'draft' });
  }
  if (row?.complete === false && Number.isInteger(row.filled) && Number.isInteger(row.required)) {
    badges.push(incompleteBadge(row));
  }
  if (row?.stock === 'sold_out') {
    badges.push({ kind: row.comesLater === true ? 'later' : 'sold_out' });
  } else if (row?.stock === 'low' && Number.isInteger(row.lowLeft)) {
    badges.push({ kind: 'low', left: row.lowLeft });
  }

  return badges;
}

const NAMED_MISSING = 2;

/**
 * What keeps a product from the website: the properties it lacks, by name, else that no variant is complete yet.
 */
function incompleteBadge(row) {
  const missing = Array.isArray(row.missing) ? row.missing.filter((name) => typeof name === 'string' && name !== '') : [];
  if (missing.length > 0) {
    return { kind: 'missing', names: missing.slice(0, NAMED_MISSING).join(', '), more: Math.max(0, missing.length - NAMED_MISSING) };
  }
  if (row.filled === row.required) {
    return { kind: 'no_variant' };
  }

  return { kind: 'incomplete', filled: row.filled, required: row.required };
}

/** "SKU-1 · T-shirt · 3 variants", leaving out what is missing. */
export function rowSummary(row, variantsText) {
  const parts = [row?.sku, row?.productType];
  if (Number.isInteger(row?.variants) && row.variants > 0) {
    parts.push(variantsText(row.variants));
  }

  return parts.filter((part) => typeof part === 'string' && part.trim() !== '').join(' · ') || null;
}

/** Nothing when the stock is not counted, or when its flag says it already. */
export function stockText(row, inStockText) {
  return Number.isInteger(row?.onHand) && row.stock !== 'sold_out' && row.stock !== 'low' ? inStockText(row.onHand) : null;
}
