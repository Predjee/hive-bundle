// No React or Sulu, so node tests cover it. Who was let in while there was no connection. It holds the ids of tickets and no names,
// and outlives a reload; a browser that keeps nothing keeps it as long as the screen is open.

const KEY = 'yiggle_hive.door.';

const read = (storage, key) => {
  try {
    const visits = JSON.parse(storage.getItem(key) ?? '[]');

    return Array.isArray(visits) ? visits : [];
  } catch {
    return [];
  }
};

const keep = (storage, key, visits) => {
  try {
    if (visits.length === 0) {
      storage.removeItem(key);
    } else {
      storage.setItem(key, JSON.stringify(visits));
    }
  } catch { /* full, or not allowed */ }
};

export function doorQueue(storage, event) {
  const key = KEY + event;
  let visits = read(storage, key);
  const change = (next) => {
    visits = next;
    keep(storage, key, visits);
  };

  return {
    /** The oldest first. */
    waiting: () => visits,
    add: (visit) => change([...visits, visit]),
    done: (visit) => change(visits.filter((one) => one !== visit)),
  };
}

const PART = `${KEY}part.`;

/** What this phone checks, kept for when the screen is opened again. */
export const doorPart = {
  of: (storage, event) => {
    try {
      return storage.getItem(PART + event);
    } catch {
      return null;
    }
  },
  keep: (storage, event, part) => {
    try {
      storage.setItem(PART + event, part);
    } catch { /* full, or not allowed */ }
  },
};
