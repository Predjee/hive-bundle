// No React or Sulu, so node tests cover it.

export const notesEndpoint = (contactId) => `/admin/api/hive/contacts/${encodeURIComponent(contactId)}/notes`;

export const noteEndpoint = (id) => `/admin/api/hive/contact-notes/${encodeURIComponent(id)}`;

const TONES = { late: 'danger', today: 'warning', later: 'neutral' };

/** How urgent it is, or null when nothing is left to do. */
export const toneOf = (note) => TONES[note?.when] ?? null;

/** The text that goes with it; `later` is only its day. */
export const WHEN_TEXTS = { late: 'yiggle_hive.crm.note.late', today: 'yiggle_hive.crm.note.today', later: 'yiggle_hive.crm.note.later' };

/** What is still to do comes first, the earliest day on top; then the newest note. */
export function inOrder(notes) {
  const open = notes.filter((note) => note.when).sort((one, other) => one.dueOn.localeCompare(other.dueOn));

  return [...open, ...notes.filter((note) => !note.when)];
}
