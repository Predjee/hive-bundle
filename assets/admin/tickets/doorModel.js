// No React or Sulu, so node tests cover it. The door judges a ticket by itself, so a queue does not wait for the connection; the
// server judges it again and has the last word.

/** However it was typed or scanned: `abcd 2345…` is `ABCD-2345-…`. */
export const written = (code) => (String(code ?? '').toUpperCase().replace(/[^A-Z0-9]/g, '').match(/.{1,4}/g) ?? []).join('-');

export const ticketOf = (list, shown) => list.tickets.find((ticket) => ticket.code === written(shown) || ticket.id === shown) ?? null;

const DAY = 24 * 60 * 60 * 1000;

/** The day it is at the door, which starts in the early morning. A phone without a connection goes on counting. */
export function dayAt(list, at) {
  const past = at.getTime() - Date.parse(list.nextDay);

  return past < 0 ? list.day : new Date(Date.parse(`${list.day}T12:00:00Z`) + (Math.floor(past / DAY) + 1) * DAY).toISOString().slice(0, 10);
}

/** The visit that stops somebody from coming in now, or null. */
export function visitNow(list, ticket, at) {
  if (list.rule === 'always') {
    return null;
  }
  const slot = list.rule === 'once' ? 'once' : dayAt(list, at);

  return ticket.entries.find((entry) => entry.slot === slot) ?? null;
}

/** @returns {'welcome'|'already_in'|'blocked'|'cancelled'|'too_early'|'too_late'|'unknown'} */
export function judged(list, ticket, at) {
  if (ticket === null) {
    return 'unknown';
  }
  if (ticket.state !== 'valid') {
    return ticket.state;
  }
  if (visitNow(list, ticket, at) !== null) {
    return 'already_in';
  }
  if (list.from && at < new Date(list.from)) {
    return 'too_early';
  }

  return list.until && at > new Date(list.until) ? 'too_late' : 'welcome';
}

const replaced = (list, ticket) => ({ ...list, tickets: list.tickets.some((one) => one.id === ticket.id) ? list.tickets.map((one) => (one.id === ticket.id ? ticket : one)) : [...list.tickets, ticket] });

/** The list with a ticket as the server has it now. */
export const withTicket = (list, ticket) => (ticket === null ? list : replaced(list, ticket));

/** The list with somebody let in, before the server knows. */
export function withVisit(list, ticket, at) {
  const slot = list.rule === 'once' ? 'once' : dayAt(list, at);

  return replaced(list, { ...ticket, entries: [...ticket.entries, { slot, at: at.toISOString() }] });
}

/** What changed on the server, on what this door had; what it let in itself and has not sent yet stays. */
export function merged(list, news, waiting = []) {
  const unsent = new Set(waiting.map((visit) => visit.ticket));

  return news.tickets.filter((ticket) => !unsent.has(ticket.id)).reduce(withTicket, { ...news, tickets: list.tickets });
}

const isInOn = (ticket, day) => ticket.entries.some((entry) => entry.slot === 'once' || entry.slot.startsWith(day));

export const isIn = (list, ticket, at) => isInOn(ticket, dayAt(list, at));

const daysOf = (ticket) => new Set(ticket.entries.map((entry) => entry.slot.slice(0, 10))).size;

/** Came on as many days as it takes, such as all four evenings. */
export const isComplete = (list, ticket) => list.goal !== null && daysOf(ticket) >= list.goal;

export function counts(list, at) {
  const valid = list.tickets.filter((ticket) => ticket.state !== 'cancelled');
  const inside = valid.filter((ticket) => isIn(list, ticket, at)).length;

  return { all: valid.length, in: inside, out: valid.length - inside, complete: valid.filter((ticket) => isComplete(list, ticket)).length };
}

const SHOWS = { all: () => true, in: isIn, out: (list, ticket, at) => ticket.state !== 'cancelled' && !isIn(list, ticket, at), complete: isComplete };

const plain = (text) => String(text ?? '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

/** The people a name, a kind, a reference or a code finds; every word has to be there. */
export function found(list, text, show, at) {
  const words = plain(text).split(/\s+/).filter(Boolean);

  return list.tickets.filter((ticket) => {
    const said = plain([ticket.name, ticket.kind, ticket.reference, ticket.code].join(' '));

    return SHOWS[show](list, ticket, at) && words.every((word) => said.includes(word));
  });
}

export const lastVisit = (ticket) => ticket.entries[ticket.entries.length - 1] ?? null;
