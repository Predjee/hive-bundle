// No page, so node tests cover it. The door judges a ticket by itself, so a queue does not wait for the connection; the
// server judges it again and has the last word. `tests/Fixtures/door-cases.json` holds both to the same answers.

/** However it was typed or scanned: `abcd 2345…` is `ABCD-2345-…`. */
export const written = (code) => (String(code ?? '').toUpperCase().replace(/[^A-Z0-9]/g, '').match(/.{1,4}/g) ?? []).join('-');

export function ticketOf(list, shown) {
  const code = written(shown);

  return list.tickets.find((ticket) => ticket.code === code || ticket.id === shown) ?? null;
}

const MINUTE = 60 * 1000;
export const DAY = 24 * 60 * MINUTE;

/** The day it is at the door, which starts in the early morning. A phone without a connection goes on counting. */
export function dayAt(list, at) {
  const past = at.getTime() - Date.parse(list.nextDay);

  return past < 0 ? list.day : new Date(Date.parse(`${list.day}T12:00:00Z`) + (Math.floor(past / DAY) + 1) * DAY).toISOString().slice(0, 10);
}

const kindsOf = (list, ticket) => list.kinds.filter((kind) => ticket.kinds.includes(kind.id));

const isOver = (kind, ticket, at) => kind.daysValid !== null && at.getTime() > Date.parse(ticket.madeAt) + kind.daysValid * DAY;

export const accessTo = (kind, part) => kind.access.filter((access) => access.part === part.id);

const rightsTo = (list, part, ticket, at) => kindsOf(list, ticket).filter((kind) => !isOver(kind, ticket, at)).flatMap((kind) => accessTo(kind, part));

export const usedAt = (part, ticket) => ticket.entries.filter((entry) => entry.part === part.id);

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

/** When they come to this part: at its own time, or at that of the event. */
export const slotAt = (part, ticket) => (part.ownTimes ? (ticket.partSlots ?? []).find((slot) => slot.part === part.id) ?? null : ticket.slot);

/** The time somebody can still change here: not when they used it. */
export const timeToMove = (part, ticket) => (ticket.state === 'valid' && (part.ownTimes ? usedAt(part, ticket) : ticket.entries).length === 0 ? slotAt(part, ticket) : null);

/** Where else they have to be at a time, to tell them while they come in. */
export const timesElsewhere = (list, part, ticket) => (ticket.partSlots ?? []).filter((slot) => slot.part !== part.id).map((slot) => ({ name: list.parts.find((one) => one.id === slot.part)?.name ?? '', slot }));

/** When this ticket opens the part: the hours of the part, and of the time somebody chose. */
export function hoursOf(part, ticket) {
  const slot = part.atChosenTime ? slotAt(part, ticket) : null;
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

/** The first of today that went out, or that did not. */
const entryOf = (list, part, ticket, at, left) => {
  const day = dayAt(list, at);

  return usedAt(part, ticket).find((entry) => entry.day === day && (entry.left !== null) === left);
};

/** Where it is looked at who goes: in, or on the way, now. */
export const isInside = (list, part, ticket, at) => entryOf(list, part, ticket, at, false) !== undefined;

const comesBack = (list, part, ticket, at) => part.leaving === 'return' && entryOf(list, part, ticket, at, true) !== undefined;

/** A pass for as often as they like does not bring in a second one. */
const isStillIn = (list, part, ticket, at) => part.leaving !== 'free' && (isInside(list, part, ticket, at) || (part.leaving === 'finish' && entryOf(list, part, ticket, at, true) !== undefined));

/** What the door says to somebody who goes. */
export const judgedOut = (list, part, ticket, at) => (ticket === null ? 'unknown' : isInside(list, part, ticket, at) ? 'goodbye' : 'not_in');

const usedUp = (list, rights, at) => (turnsOf(rights, dayAt(list, at)).length === 1 ? 'already_in' : 'used_up');

/** @returns {'welcome'|'already_in'|'used_up'|'not_included'|'blocked'|'cancelled'|'too_early'|'too_late'|'unknown'} */
export function judged(list, part, ticket, at) {
  if (ticket === null) {
    return 'unknown';
  }
  if (ticket.state !== 'valid') {
    return ticket.state;
  }
  if (comesBack(list, part, ticket, at)) {
    return 'welcome';
  }
  if (!kindsOf(list, ticket).some((kind) => accessTo(kind, part).length > 0)) {
    return 'not_included';
  }
  const rights = rightsTo(list, part, ticket, at);
  if (rights.length === 0) {
    return 'too_late';
  }
  const free = freeTurns(list, part, ticket, at);

  const good = free === null ? !isStillIn(list, part, ticket, at) : free.length > 0;

  return momentOf(part, ticket, at) ?? (good ? 'welcome' : free === null ? 'already_in' : usedUp(list, rights, at));
}

const OVERRULED = ['not_in', 'already_in', 'used_up', 'not_included', 'too_early', 'too_late'];

/** Whoever stands there may let somebody pass all the same, but not with a ticket that somebody stopped on purpose. */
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
  if (part === undefined || ticket.entries.some((entry) => entry.id === visit.visit || entry.movedBy === visit.visit)) {
    return list;
  }
  const left = visit.out ? visit.at : null;
  const moved = visit.out ? entryOf(list, part, ticket, at, false) : part.leaving === 'return' ? entryOf(list, part, ticket, at, true) : undefined;
  if (moved !== undefined) {
    return replaced(list, { ...ticket, entries: ticket.entries.map((entry) => (entry === moved ? { ...entry, left, movedBy: visit.visit } : entry)) });
  }
  const turn = visit.anyway ? null : freeTurns(list, part, ticket, at)?.[0];

  return replaced(list, { ...ticket, entries: [...ticket.entries, { id: visit.visit, part: part.id, turn: turn ?? `free ${visit.visit}`, day: dayAt(list, at), at: visit.at, left, movedBy: null }] });
}

/** What changed on the server, on what this door had; what it let in itself and has not sent yet stays. */
export function merged(list, news, waiting = []) {
  const unsent = new Set(waiting.map((visit) => visit.ticket));
  const fresh = new Map(news.tickets.filter((ticket) => !unsent.has(ticket.id)).map((ticket) => [ticket.id, ticket]));
  const known = fresh.size === 0 ? list.tickets : list.tickets.map((ticket) => {
    const now = fresh.get(ticket.id);
    fresh.delete(ticket.id);

    return now ?? ticket;
  });

  return { ...news, tickets: fresh.size === 0 ? known : [...known, ...fresh.values()] };
}

export function isIn(list, part, ticket, at) {
  const day = dayAt(list, at);
  const used = usedAt(part, ticket);

  return used.some((entry) => entry.day === day) || (used.length > 0 && freeTurns(list, part, ticket, at)?.length === 0);
}

export const lastVisit = (part, ticket) => usedAt(part, ticket).at(-1) ?? null;

/** What the door says besides yes or no: when it was used or when it starts, what it is for instead, and how often it still works. */
export function detailsOf(list, part, ticket, admission, at) {
  const last = lastVisit(part, ticket);
  const before = (admission === 'not_in' ? last?.left : null) ?? last?.at ?? null;
  const { from } = hoursOf(part, ticket);
  const left = timesLeft(list, part, ticket, at);
  const isMany = rightsTo(list, part, ticket, at).some((right) => right.times !== 1);

  return {
    moment: admission === 'too_early' ? new Date(from).toISOString() : before,
    parts: admission === 'not_included' ? partsOf(list, ticket).map((one) => one.name) : [],
    left: isMany ? left : null,
    also: admission === 'welcome' ? timesElsewhere(list, part, ticket) : [],
  };
}

/** What this door checks: what it checked before, else what is open now. */
export function partToCheck(list, chosen, at) {
  const isOpen = (part) => (part.from === null || at >= new Date(part.from)) && (part.until === null || at <= new Date(part.until));

  return list.parts.find((part) => part.id === chosen) ?? list.parts.find(isOpen) ?? list.parts[0];
}
