// What a phone keeps to open without a connection: the list of its door, with names. It goes when the door is over or the phone is
// disconnected. A browser that keeps nothing asks for it again each time.

const DATABASE = 'yiggle_hive_door';
const LISTS = 'lists';

const opened = () => new Promise((done, fail) => {
  const request = indexedDB.open(DATABASE, 1);
  request.onupgradeneeded = () => request.result.createObjectStore(LISTS);
  request.onsuccess = () => done(request.result);
  request.onerror = () => fail(request.error);
});

async function ask(mode, question) {
  try {
    const database = await opened();
    const answer = await new Promise((done, fail) => {
      const transaction = database.transaction(LISTS, mode);
      const request = question(transaction.objectStore(LISTS));
      transaction.oncomplete = () => done(request.result);
      transaction.onabort = () => fail(transaction.error);
    });
    database.close();

    return answer ?? null;
  } catch {
    return null;
  }
}

export const forget = (door) => ask('readwrite', (lists) => lists.delete(door));

export const keep = (door, state) => ask('readwrite', (lists) => lists.put(state, door));

/** What was kept of a door that is not over. */
export async function kept(door, now = new Date()) {
  const state = await ask('readonly', (lists) => lists.get(door));
  if (state !== null && now >= new Date(state.list.door.until)) {
    await forget(door);

    return null;
  }

  return state;
}

const SOON = 1000;
const LATER = 20000;
const MANY = 5000;

/** Keeps the last state it was given, now and then: a long list takes a moment to store. */
export function keeper(door) {
  let latest = null;
  let timer = null;
  const store = () => {
    window.clearTimeout(timer);
    timer = null;
    const state = latest;
    latest = null;

    return state === null ? Promise.resolve() : keep(door, state);
  };

  return {
    see(state) {
      latest = state;
      timer ??= window.setTimeout(store, state.list.tickets.length > MANY ? LATER : SOON);
    },
    store,
    stop() {
      latest = null;
      window.clearTimeout(timer);
    },
  };
}
