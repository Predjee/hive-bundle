// Free of React so they can be tested on their own.

/** The choices of a file column: leave it out, or one catalogue column. */
export function columnChoices(columns, skipLabel) {
  return [{ value: '', label: skipLabel }, ...columns.map((column) => ({ value: column.key, label: `${column.label} · ${column.key}` }))];
}

/** One file column per catalogue column: choosing one that another file column has clears it there. */
export function remap(mapping, index, key) {
  return mapping.map((current, position) => {
    if (position === index) {
      return key;
    }

    return key !== '' && current === key ? '' : current;
  });
}

/** The export's address for what the list shows. */
export function exportUrl(query) {
  return `/admin/api/hive/catalog/export?${query}&format=csv`;
}

export const mappedCount = (mapping) => mapping.filter((key) => key !== '').length;
