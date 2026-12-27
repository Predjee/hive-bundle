// No React or Sulu, so node tests cover it.

const describers = new Map();

/** For a list whose rows come as facts: how a row is told, as `{ title, sub, badges: [{ tone, text }] }`. */
export function describeRecords(resourceKey, describe) {
  describers.set(resourceKey, describe);
}

/** What a row shows; without a describer the server told it. */
export function describe(resourceKey, row) {
  const told = describers.get(resourceKey)?.(row) ?? {};

  return { title: told.title ?? row.label, sub: told.sub ?? row.sub ?? null, badges: told.badges ?? row.badges ?? [] };
}
