// No React or Sulu, so node tests cover it.

export const KNOWN_CHIPS = ['all', 'usable', 'scheduled', 'ended', 'off'];

const STANDINGS = ['usable', 'scheduled', 'ended', 'off'];

/** Where the discount stands, as the server worked it out; `null` for a state the admin does not know. */
export function standingOf(row) {
  return STANDINGS.includes(row?.standing) ? row.standing : null;
}

/** "One code for everyone · 10%", leaving out what is missing. */
export function rowSummary(row) {
  return [row?.kindLabel, row?.discount].filter((part) => typeof part === 'string' && part.trim() !== '').join(' · ') || null;
}

/** How often it was used; a series says it in its own sentence, a single code needs the word. */
export function usesLine(row, t) {
  if (typeof row?.uses !== 'string' || row.uses === '') {
    return null;
  }

  return row.kind === 'series' ? row.uses : t('uses_line', { uses: row.uses });
}

/** The facts of a row in the order the pane shows them; dates as days, what is missing left out. */
export function factsOf(row, day) {
  if (!row) {
    return [];
  }

  return [
    ['kind', row.kindLabel],
    ['discount', row.discount],
    ['valid_from', row.validFrom ? day(row.validFrom) : null],
    ['valid_until', row.validUntil ? day(row.validUntil) : null],
    ['uses', row.uses],
    ['forms', row.forms],
  ].filter(([, value]) => typeof value === 'string' && value !== '');
}
