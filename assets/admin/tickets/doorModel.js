// No React or Sulu, so node tests cover it. The door judges a ticket by itself, so a queue does not wait for the connection; the
// server judges it again and has the last word. `tests/Fixtures/door-cases.json` holds both to the same answers.

/** However it was typed or scanned: `abcd 2345…` is `ABCD-2345-…`. */
export const written = (code) => (String(code ?? '').toUpperCase().replace(/[^A-Z0-9]/g, '').match(/.{1,4}/g) ?? []).join('-');

export const ticketOf = (list, shown) => list.tickets.find((ticket) => ticket.code === written(shown) || ticket.id === shown) ?? null;

const MINUTE = 60 * 1000;
const DAY = 24 * 60 * MINUTE;

/** The day it is at the door, which starts in the early morning. A phone without a connection goes on counting. */
export function dayAt(list, at) {
  const past = at.getTime() - Date.parse(list.nextDay);

  return past < 0 ? list.day : new Date(Date.parse(`${list.day}T12:00:00Z`) + (Math.floor(past / DAY) + 1) * DAY).toISOString().slice(0, 10);
}

const kindsOf = (list, ticket) => list.kinds.filter((kind) => ticket.kinds.includes(kind.id));

const isOver = (kind, ticket, at) => kind.daysValid !== null && at.getTime() > Date.parse(ticket.madeAt) + kind.daysValid * DAY;

const accessTo = (kind, part) => kind.access.filter((access) => access.part === part.id);

const rightsTo = (list, part, ticket, at) => kindsOf(list, ticket).filter((kind) => !isOver(kind, ticket, at)).flatMap((kind) => accessTo(kind, part));

const usedAt = (part, ticket) => ticket.entries.filter((entry) => entry.part === part.id);

/** The times a ticket is good for at a part, each with its name; those of today first, as they are gone tomorrow. Null when it has no end. */
function turnsOf(rights, day) {
  if (rights.some((right) => right.times === null)) {
    return null;
  }
  const numbered = (per, prefix) => Array.from({ length: rights.filter((right) => right.per === per).reduce((sum, right) => sum + right.times, 0) }, (unused, index) => `${prefix}#${index + 1}`);

  return [...numbered('day', day), ...numbered('total', '')];
}

function freeTurns(list, part, ticket, at) {
  const used = usedAt(part, ticket).map((entry) => entry.turn);

  return turnsOf(rightsTo(list, part, ticket, at), dayAt(list, at))?.filter((turn) => !used.includes(turn)) ?? null;
}

/** How many times it still lets somebody in here, now; null for as often as they like. */
export const timesLeft = (list, part, ticket, at) => freeTurns(list, part, ticket, at)?.length ?? null;

/** When this ticket opens the part: the hours of the part, and of the time somebody chose. */
export function hoursOf(part, ticket) {
  const slot = part.atChosenTime ? ticket.slot : null;
  const all = (...moments) => moments.filter((moment) => moment !== null && !Number.isNaN(moment));

  return {
    from: Math.max(...all(part.from && Date.parse(part.from), slot && Date.parse(slot.from) - part.minutesEarly * MINUTE)),
    until: Math.min(...all(part.until && Date.parse(part.until), slot && Date.parse(slot.until))),
  };
}

function momentOf(part, ticket, at) {
  const { from, until } = hoursOf(part, ticket);
  if (at.getTime() < from) {
    return 'too_early';
  }

  return at.getTime() > until ? 'too_late' : null;
}

/** @returns {'welcome'|'already_in'|'used_up'|'not_included'|'blocked'|'cancelled'|'too_early'|'too_late'|'unknown'} */
export function judged(list, part, ticket, at) {
  if (ticket === null) {
    return 'unknown';
  }
  if (ticket.state !== 'valid') {
    return ticket.state;
  }
  if (!kindsOf(list, ticket).some((kind) => accessTo(kind, part).length > 0)) {
    return 'not_included';
  }
  const rights = rightsTo(list, part, ticket, at);
  if (rights.length === 0) {
    return 'too_late';
  }
  const free = freeTurns(list, part, ticket, at);

  return momentOf(part, ticket, at) ?? (free === null || free.length > 0 ? 'welcome' : turnsOf(rights, dayAt(list, at)).length === 1 ? 'already_in' : 'used_up');
}

const OVERRULED = ['already_in', 'used_up', 'not_included', 'too_early', 'too_late'];

/** Whoever stands there may let somebody in all the same, but not with a ticket that somebody stopped on purpose. */
export const mayBeOverruled = (admission) => OVERRULED.includes(admission);

/** Whether a kind of ticket opens this part. */
export const opensPart = (list, part, kindId) => list.kinds.some((kind) => kind.id === kindId && accessTo(kind, part).length > 0);

/** What a ticket is for, such as to send somebody to the right door. */
export const partsOf = (list, ticket) => list.parts.filter((part) => kindsOf(list, ticket).some((kind) => accessTo(kind, part).length > 0));

const replaced = (list, ticket) => ({ ...list, tickets: list.tickets.some((one) => one.id === ticket.id) ? list.tickets.map((one) => (one.id === ticket.id ? ticket : one)) : [...list.tickets, ticket] });

/** The list with a ticket as the server has it now. */
export const withTicket = (list, ticket) => (ticket === null ? list : replaced(list, ticket));

/** The list with somebody let in, before the server knows. `visit` is `{visit, part, at, anyway}`, as it is sent. */
export function withVisit(list, ticket, visit) {
  const part = list.parts.find((one) => one.id === visit.part);
  const at = new Date(visit.at);
  if (part === undefined || ticket.entries.some((entry) => entry.id === visit.visit)) {
    return list;
  }
  const turn = visit.anyway ? null : freeTurns(list, part, ticket, at)?.[0];

  return replaced(list, { ...ticket, entries: [...ticket.entries, { id: visit.visit, part: part.id, turn: turn ?? `free ${visit.visit}`, day: dayAt(list, at), at: visit.at }] });
}

/** What changed on the server, on what this door had; what it let in itself and has not sent yet stays. */
export function merged(list, news, waiting = []) {
  const unsent = new Set(waiting.map((visit) => visit.ticket));

  return news.tickets.filter((ticket) => !unsent.has(ticket.id)).reduce(withTicket, { ...news, tickets: list.tickets });
}

export function isIn(list, part, ticket, at) {
  const day = dayAt(list, at);
  const used = usedAt(part, ticket);

  return used.some((entry) => entry.day === day) || (used.length > 0 && freeTurns(list, part, ticket, at)?.length === 0);
}

/** Came on as many days as it takes, such as all four evenings. */
export const isComplete = (list, part, ticket) => part.goal !== null && new Set(usedAt(part, ticket).map((entry) => entry.day)).size >= part.goal;

/** Whether people come here once, so "in" is in for good. */
export const isOnce = (list, part) => list.kinds.flatMap((kind) => accessTo(kind, part)).every((access) => access.times === 1 && access.per === 'total');

export function counts(list, part, at) {
  const expected = list.tickets.filter((ticket) => ticket.state !== 'cancelled' && partsOf(list, ticket).includes(part));
  const inside = expected.filter((ticket) => isIn(list, part, ticket, at)).length;

  return { all: expected.length, in: inside, out: expected.length - inside, complete: expected.filter((ticket) => isComplete(list, part, ticket)).length };
}

const SHOWS = { all: () => true, in: isIn, out: (list, part, ticket, at) => ticket.state !== 'cancelled' && partsOf(list, ticket).includes(part) && !isIn(list, part, ticket, at), complete: isComplete };

const plain = (text) => String(text ?? '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

/** The people a name, a kind, a reference or a code finds; every word has to be there. */
export function found(list, part, text, show, at) {
  const words = plain(text).split(/\s+/).filter(Boolean);

  return list.tickets.filter((ticket) => {
    const said = plain([ticket.name, ticket.label, ticket.reference, ticket.code].join(' '));

    return SHOWS[show](list, part, ticket, at) && words.every((word) => said.includes(word));
  });
}

export const lastVisit = (part, ticket) => usedAt(part, ticket).at(-1) ?? null;

/** What the door says besides yes or no: when it was used or when it starts, what it is for instead, and how often it still works. */
export function detailsOf(list, part, ticket, admission, at) {
  const before = lastVisit(part, ticket)?.at ?? null;
  const { from } = hoursOf(part, ticket);
  const left = timesLeft(list, part, ticket, at);
  const isMany = rightsTo(list, part, ticket, at).some((right) => right.times !== 1);

  return {
    moment: admission === 'too_early' ? new Date(from).toISOString() : before,
    parts: admission === 'not_included' ? partsOf(list, ticket).map((one) => one.name) : [],
    left: isMany ? left : null,
  };
}

/** What this door checks: what it checked before, else what is open now. */
export function partToCheck(list, chosen, at) {
  const isOpen = (part) => (part.from === null || at >= new Date(part.from)) && (part.until === null || at <= new Date(part.until));

  return list.parts.find((part) => part.id === chosen) ?? list.parts.find(isOpen) ?? list.parts[0];
}
