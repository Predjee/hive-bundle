// No React or Sulu, so node tests cover it. The doors of an event as an editor changes them.

/** A new door works for all of the event, and does no more than scan. */
export const newDoor = ({ lastDay, doors }, name) => ({ id: null, name: doors.length === 0 ? name : '', part: null, until: lastDay, sells: false, blocks: false });

/** What the server gets of it. */
export const written = ({ name, part, until, sells, blocks }) => ({ name: name.trim(), part, until, sells, blocks });

const NOW = 2 * 60 * 1000;

/** A phone that is open asks every few seconds, and the server writes that down once a minute. */
export const isScanning = ({ seenAt }, now = new Date()) => now.getTime() - Date.parse(seenAt) < NOW;
