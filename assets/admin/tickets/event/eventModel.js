// No React or Sulu, so node tests cover it. An event as its screen edits it. What is new has an id that starts with `new-`, so a ticket can
// name a part that is not saved yet; the server gives it a real one.

let lastNew = 0;

const newId = () => {
  lastNew += 1;

  return `new-${lastNew}`;
};

const PART = { from: null, until: null, atChosenTime: false, ownTimes: false, minutesEarly: 0, goal: null, leaving: 'free', inUse: false };
const KIND = { description: '', price: null, places: null, daysValid: null, extra: false, needsTicket: false, onSale: true, saleFrom: null, saleUntil: null, access: [], skus: [], inUse: false, taken: 0 };

export const newPart = (values) => ({ ...PART, id: newId(), ...values });

export const newKind = (values) => ({ ...KIND, id: newId(), ...values });

const once = (part) => ({ part: part.id, times: 1, per: 'total' });

const withOne = (names, part, access, kind = {}) => {
  const entrance = newPart({ name: names.entrance, ...part });

  return { parts: [entrance], kinds: [newKind({ name: names.ticket, access: [{ ...once(entrance), ...access }], ...kind })] };
};

/** The usual events, to start with one that looks like yours. Names are in the language of the editor. */
export const STARTS = {
  once: (names) => withOne(names, {}, {}),
  days: (names) => {
    const days = [1, 2].map((day) => newPart({ name: names.day(day) }));

    return { parts: days, kinds: [...days.map((day) => newKind({ name: day.name, access: [once(day)] })), newKind({ name: names.all, access: days.map(once) })] };
  },
  daily: (names) => withOne(names, { goal: 4, leaving: 'finish' }, { per: 'day' }),
  card: (names) => withOne(names, {}, { times: 10 }, { name: names.card, daysValid: 365 }),
  season: (names) => withOne(names, {}, { times: null }, { name: names.season, daysValid: 365 }),
  times: (names) => withOne(names, { atChosenTime: true, minutesEarly: 15 }, {}),
};

export const started = (key, names) => ({ title: '', place: '', daysAhead: null, changeHours: null, ...STARTS[key](names) });

const changed = (list, id, values) => list.map((one) => (one.id === id ? { ...one, ...values } : one));

export const withPart = (event, id, values) => ({ ...event, parts: changed(event.parts, id, values) });

export const withKind = (event, id, values) => ({ ...event, kinds: changed(event.kinds, id, values) });

/** A new part opens for nobody yet, or a ticket people have would silently do more. */
export const withNewPart = (event) => ({ ...event, parts: [...event.parts, newPart({ name: '' })] });

export function withNewKind(event) {
  const [first] = event.parts;

  return { ...event, kinds: [...event.kinds, newKind({ name: '', access: first ? [once(first)] : [] })] };
}

export const withoutPart = (event, id) => ({
  ...event,
  parts: event.parts.filter((part) => part.id !== id),
  kinds: event.kinds.map((kind) => ({ ...kind, access: kind.access.filter((access) => access.part !== id) })),
});

export const withoutKind = (event, id) => ({ ...event, kinds: event.kinds.filter((kind) => kind.id !== id) });

/** How a ticket opens a part, as one choice. */
export function openingOf(kind, part) {
  const access = kind.access.find((one) => one.part === part.id);
  if (access === undefined) {
    return 'not';
  }
  if (access.times === null) {
    return 'always';
  }
  if (access.times === 1) {
    return access.per === 'day' ? 'daily' : 'once';
  }

  return access.per === 'day' ? 'daily_times' : 'times';
}

const OPENINGS = {
  once: { times: 1, per: 'total' },
  daily: { times: 1, per: 'day' },
  always: { times: null, per: 'total' },
  times: { times: 10, per: 'total' },
  daily_times: { times: 2, per: 'day' },
};

export const OPENING_KEYS = ['not', ...Object.keys(OPENINGS)];

export function withOpening(kind, part, opening) {
  const others = kind.access.filter((access) => access.part !== part.id);

  return opening === 'not' ? others : [...others, { part: part.id, ...OPENINGS[opening] }];
}

const opensAt = (kind, part) => kind.access.some((access) => access.part === part);

/** The parts where an extra lets a second person in with the same ticket, as another ticket opens them already. */
export const againAt = (event, kind) => (kind.extra ? event.parts.filter((part) => opensAt(kind, part.id) && event.kinds.some((one) => !one.extra && opensAt(one, part.id))) : []);

/** What goes on top, such as an audio guide, opens nothing a second time unless somebody asks for that. */
export function withExtra(event, id, extra) {
  const kind = event.kinds.find((one) => one.id === id);
  const twice = againAt(event, { ...kind, extra }).map((part) => part.id);

  return withKind(event, id, { extra, needsTicket: extra && kind.needsTicket, access: kind.access.filter((access) => !twice.includes(access.part)) });
}

export const timesOf = (kind, part) => kind.access.find((access) => access.part === part.id)?.times ?? null;

export const withTimes = (kind, part, times) => kind.access.map((access) => (access.part === part.id ? { ...access, times: Math.max(1, times || 1) } : access));

export const usesTimes = (event) => event.parts.some((part) => part.atChosenTime);

/** The same event again, such as for next year: with everything but who has a ticket, its days and what the shop sells as it. The server brings the planning. */
export function copyOf(event, title) {
  const parts = event.parts.map((part) => newPart({ ...part, id: newId(), copyOf: part.id, from: null, until: null, inUse: false }));
  const idOf = Object.fromEntries(event.parts.map((part, index) => [part.id, parts[index].id]));

  return { copyOf: event.id, title, place: event.place, daysAhead: event.daysAhead, changeHours: event.changeHours, parts, kinds: event.kinds.map((kind) => newKind({ ...kind, id: newId(), inUse: false, taken: 0, skus: [], saleFrom: null, saleUntil: null, access: kind.access.map((access) => ({ ...access, part: idOf[access.part] })) })) };
}

/** `2027-05-18T17:00:00+02:00` for a field that takes no seconds. */
export const minuteOf = (moment) => (moment ?? '').slice(0, 16);

/** An empty number field is no limit. */
export const numberOf = (text) => {
  const number = Number.parseInt(text, 10);

  return Number.isNaN(number) ? null : Math.max(0, number);
};
