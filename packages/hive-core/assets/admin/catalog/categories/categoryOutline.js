// No React or Sulu, so node tests cover it.

export const TOP = 'root';

/** The ids at and below `id` in a depth-first outline, which a category can never be moved into. */
export function subtreeOf(rows, id) {
  const start = rows.findIndex((row) => row.id === id);
  if (start === -1) {
    return [];
  }
  const ids = [id];
  for (let i = start + 1; i < rows.length && rows[i].depth > rows[start].depth; i++) {
    ids.push(rows[i].id);
  }

  return ids;
}

/** Where a category may go: the top, or any category outside its own branch, by path. Its current place is left out. */
export function destinationsOf(rows, id, topLabel) {
  const row = rows.find((one) => one.id === id);
  const excluded = new Set(subtreeOf(rows, id));
  const destinations = [{ value: TOP, label: topLabel }, ...rows.filter((one) => !excluded.has(one.id)).map((one) => ({ value: one.id, label: one.path }))];

  return destinations.filter((destination) => destination.value !== (row?.parentId ?? TOP));
}
