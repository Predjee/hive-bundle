// No React or Sulu, so node tests cover it. Who came to a door and who is still to come.

import { accessTo, DAY, dayAt, isIn, isInside, usedAt } from './doorModel.js';

/** Came on as many days as it takes, such as all four evenings. */
export const isComplete = (list, part, ticket) => part.goal !== null && new Set(usedAt(part, ticket).filter((entry) => part.leaving !== 'finish' || entry.left !== null).map((entry) => entry.day)).size >= part.goal;

/** Whether people come here once, so "in" is in for good. */
export const isOnce = (list, part) => list.kinds.flatMap((kind) => accessTo(kind, part)).every((access) => access.times === 1 && access.per === 'total');

/** Whether it is for this door today: not of somebody who bought one for next week a minute ago. */
function expectedAt(list, part, at) {
  const opening = new Set(list.kinds.filter((kind) => accessTo(kind, part).length > 0).map((kind) => kind.id));
  const ends = Date.parse(list.nextDay) + Math.max(0, Math.floor((at.getTime() - Date.parse(list.nextDay)) / DAY) + 1) * DAY;
  const comesToday = ({ slot }) => slot === null || (Date.parse(slot.from) < ends && Date.parse(slot.until) > ends - DAY);

  return (ticket) => ticket.state !== 'cancelled' && ticket.kinds.some((kind) => opening.has(kind)) && comesToday(ticket);
}

/** `now` counts people and not tickets, as one card can bring three. */
export function counts(list, part, at) {
  const day = dayAt(list, at);
  const expected = list.tickets.filter(expectedAt(list, part, at));
  const inside = expected.filter((ticket) => isIn(list, part, ticket, at)).length;

  return {
    all: expected.length,
    in: inside,
    out: expected.length - inside,
    now: list.tickets.reduce((sum, ticket) => sum + usedAt(part, ticket).filter((entry) => entry.day === day && entry.left === null).length, 0),
    complete: expected.filter((ticket) => isComplete(list, part, ticket)).length,
  };
}

const SHOWS = { all: () => true, in: isIn, now: isInside, complete: isComplete };

const shownBy = (list, part, show, at) => {
  const isExpected = show === 'out' ? expectedAt(list, part, at) : null;

  return (ticket) => (isExpected === null ? SHOWS[show](list, part, ticket, at) : isExpected(ticket) && !isIn(list, part, ticket, at));
};

const plain = (text) => String(text ?? '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

/** The people a name, a kind, a reference or a code finds; every word has to be there. */
export function found(list, part, text, show, at) {
  const words = plain(text).split(/\s+/).filter(Boolean);
  const isShown = shownBy(list, part, show, at);

  return list.tickets.filter((ticket) => {
    const said = words.length === 0 ? '' : plain([ticket.name, ticket.label, ticket.reference, ticket.code].join(' '));

    return words.every((word) => said.includes(word)) && isShown(ticket);
  });
}
