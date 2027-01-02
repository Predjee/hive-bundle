import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { counts, found, isComplete, isOnce } from '../../assets/door/counts.js';
import { dayAt, detailsOf, isInside, judged, judgedOut, mayBeOverruled, merged, opensPart, partToCheck, ticketOf, timesElsewhere, timesLeft, timeToMove, withTicket, withVisit, written } from '../../assets/door/model.js';
import { againAt, copyOf, openingOf, started, withExtra, withKind, withNewKind, withNewPart, withOpening, withoutPart, withTimes } from '../../assets/admin/tickets/event/eventModel.js';
import { weekdays } from '../../assets/admin/tickets/event/timesModel.js';
import { dayOf, hoursText, isAllDay, momentText, moneyText, priceAt, whenText } from '../../assets/door/when.js';
import { filled } from '../../assets/door/texts.js';
import { isScanning, newDoor, withMachine, written as writtenDoor } from '../../assets/admin/tickets/doors/doorsModel.js';
import { doorPart, doorQueue } from '../../assets/door/queue.js';
import { DoorSync } from '../../assets/door/sync.js';
import { visitId } from '../../assets/door/visit-id.js';

const cases = JSON.parse(readFileSync(new URL('../Fixtures/door-cases.json', import.meta.url), 'utf8'));
const NOW = '2027-05-21T20:00:00+02:00';

for (const one of cases.cases) {
  test(`the door in the browser answers as the server does: ${one.name}`, () => {
    const part = cases.parts.find((row) => row.id === one.part);
    const ticket = {
      id: 'ticket', state: one.state ?? 'valid', madeAt: one.madeAt ?? NOW, kinds: one.kinds, slot: one.slot ? { from: one.slot[0], until: one.slot[1] } : null,
      partSlots: Object.entries(one.partSlots ?? {}).map(([part, [from, until]]) => ({ part, from, until })),
      entries: [...(one.used ?? []).map((turn) => [turn, null]), ...(one.left ?? []).map((turn) => [turn, NOW])].map(([turn, left], index) => ({ id: String(index), part: part.id, turn, day: '2027-05-21', at: NOW, left, movedBy: null })),
    };
    const list = { ...cases, tickets: [ticket] };
    const at = new Date(one.at ?? NOW);

    assert.equal((one.out ? judgedOut : judged)(list, part, ticket, at), one.answer);
    if (one.entries && ['welcome', 'goodbye'].includes(one.answer)) {
      const [after] = withVisit(list, ticket, { visit: 'v', part: part.id, at: at.toISOString(), out: one.out ?? false }).tickets;
      assert.equal(after.entries.length, one.entries);
      assert.equal(after.entries[0].left !== null, one.out ?? false);
    }
    if (one.turn) {
      assert.equal(withVisit(list, ticket, { visit: 'v', part: part.id, at: at.toISOString() }).tickets[0].entries.at(-1).turn, one.turn);
    }
  });
}

const walk = { id: 'walk', name: 'Walk', from: null, until: null, atChosenTime: false, minutesEarly: 0, goal: 2, leaving: 'free' };
const bar = { ...walk, id: 'bar', name: 'Bar', goal: null };
const jan = { id: '1', code: 'K7M4-Q2XP-9HTR-3WBA', name: 'Jan de Vries', label: '5 km', reference: 'AAAA-BBBB', state: 'valid', notes: [], madeAt: '2027-05-01T12:00:00+02:00', kinds: ['walker'], slot: null, entries: [] };
const mia = { ...jan, id: '2', code: '22M4-Q2XP-9HTR-3WBA', name: 'Mía Bakker', label: '10 km', entries: [{ id: 'e1', part: 'walk', turn: '2027-05-18#1', day: '2027-05-18', at: '2027-05-18T19:42:00+02:00', left: null, movedBy: null }] };
const list = { parts: [walk, bar], kinds: [{ id: 'walker', daysValid: null, access: [{ part: 'walk', times: 1, per: 'day' }] }], day: '2027-05-18', nextDay: '2027-05-19T05:00:00+02:00', now: '2027-05-18T20:00:00+02:00', tickets: [jan, mia] };
const evening = new Date('2027-05-18T20:00:00+02:00');
const tomorrow = new Date('2027-05-19T19:00:00+02:00');
const visit = (at, values = {}) => ({ visit: 'v1', part: 'walk', at: at.toISOString(), ...values });

test('a code is found however it is read', () => {
  assert.equal(written(' k7m4q2xp 9htr-3wba'), jan.code);
  assert.equal(ticketOf(list, 'k7m4 q2xp 9htr 3wba'), jan);
  assert.equal(ticketOf(list, '2'), mia);
  assert.equal(ticketOf(list, 'other'), null);
  assert.equal(judged(list, walk, null, evening), 'unknown');
});

test('a door without a connection knows when a new day starts', () => {
  assert.equal(dayAt(list, evening), '2027-05-18');
  assert.equal(dayAt(list, new Date('2027-05-19T04:59:00+02:00')), '2027-05-18');
  assert.equal(dayAt(list, new Date('2027-05-19T05:00:00+02:00')), '2027-05-19');
  assert.equal(dayAt(list, new Date('2027-05-20T19:00:00+02:00')), '2027-05-20');
});

test('what this door let in stays when the news does not know it yet', () => {
  const mine = withVisit(list, jan, visit(evening));
  const news = { ...list, now: '2027-05-18T20:00:05+02:00', tickets: [jan, { ...mia, state: 'blocked' }] };

  const after = merged(mine, news, [{ ticket: '1' }]);
  assert.equal(after.now, news.now);
  assert.equal(judged(after, walk, ticketOf(after, '1'), evening), 'already_in');
  assert.equal(ticketOf(after, '2').state, 'blocked');
  assert.equal(judged(merged(mine, news), walk, jan, evening), 'welcome', 'Another door took it back.');
  assert.equal(withTicket(list, null), list);
  assert.equal(withTicket(list, { ...jan, id: '3' }).tickets.length, 3);
});

test('a visit counts once, also when it is remembered and comes back from the server', () => {
  const once = withVisit(list, jan, visit(evening));
  assert.equal(withVisit(once, ticketOf(once, '1'), visit(evening)), once);
});

test('it counts who is in, and who did all of it', () => {
  assert.deepEqual(counts(list, walk, evening), { all: 2, in: 1, out: 1, now: 1, complete: 0 });
  assert.deepEqual(counts(list, bar, evening), { all: 0, in: 0, out: 0, now: 0, complete: 0 }, 'Nobody has a ticket for the bar.');
  assert.equal(counts(list, walk, tomorrow).in, 0);
  const second = withVisit(list, mia, visit(tomorrow));
  assert.equal(isComplete(second, walk, ticketOf(second, '2')), true);
  assert.equal(counts(second, walk, tomorrow).complete, 1);
  assert.equal(isOnce(list, walk), false);
});

test('who starts is on the way until the finish, and only then walked that day', () => {
  const route = { ...walk, goal: 1, leaving: 'finish' };
  const day = { ...list, parts: [route] };
  assert.equal(counts(day, route, evening).now, 1);
  assert.equal(isComplete(day, route, mia), false);
  const home = withVisit(day, mia, visit(evening, { out: true }));
  assert.equal(isInside(home, route, ticketOf(home, '2'), evening), false);
  assert.equal(isComplete(home, route, ticketOf(home, '2')), true);
  assert.deepEqual(found(day, route, '', 'now', evening), [mia]);
  const missed = withVisit(day, jan, visit(evening, { out: true, anyway: true }));
  assert.equal(isComplete(missed, route, ticketOf(missed, '1')), true, 'Nobody scanned them at the start.');
});

test('a ticket for another day is not expected today', () => {
  const slot = (day) => ({ from: `2027-05-${day}T10:00:00+02:00`, until: `2027-05-${day}T11:00:00+02:00` });
  const times = { ...list, tickets: [{ ...jan, slot: slot(18) }, { ...jan, id: '3', slot: slot(19) }] };
  assert.equal(counts(times, walk, evening).all, 1);
  assert.equal(counts(times, walk, tomorrow).all, 1);
  assert.equal(found(times, walk, '', 'all', evening).length, 2);
});

/** A server with these answers, in order, and a door that listens to it. */
function door(answers, waiting = []) {
  const asked = [];
  const queue = doorQueue({ getItem: () => JSON.stringify(waiting), setItem: () => {}, removeItem: () => {} }, 'event');
  const answer = (path) => {
    asked.push(path);
    const next = answers.shift();
    if (next instanceof Error) {
      throw next;
    }

    return next;
  };
  const one = { asked, list: null, wrong: [], closed: 0 };
  one.sync = new DoorSync({ url: 'door', get: async (path) => answer(path), send: async (method, path) => answer(path), queue, change: (next) => { one.list = next(one.list); }, contradicted: (admission) => one.wrong.push(admission), gateClosed: () => { one.closed++; } });

  return one;
}

test('a door gets a long list a page at a time, and goes on where the connection stopped', async () => {
  globalThis.document = { hidden: false };
  const lea = { ...jan, id: '3' };
  const news = { ...list, now: 'later', next: null, tickets: [{ ...jan, state: 'blocked' }] };
  const here = door([{ ...list, next: '1', tickets: [jan] }, new Error('gone'), { next: null, tickets: [mia, lea] }, news], []);
  await here.sync.open();
  assert.equal(here.list.tickets.length, 1);
  await assert.rejects(here.sync.round());
  await here.sync.round();
  assert.deepEqual(here.asked, ['door/list', 'door/list?after=1', 'door/list?after=1', `door/list?since=${encodeURIComponent(list.now)}&after=`]);
  assert.deepEqual(here.list.tickets.map((ticket) => [ticket.id, ticket.state]), [['1', 'blocked'], ['2', 'valid'], ['3', 'valid']]);
  assert.equal(here.sync.now, 'later');
});

test('a door knows how far its clock is off', async () => {
  const here = door([{ ...list, next: null, tickets: [], clock: new Date(Date.now() + 12 * 60000).toISOString() }], []);
  await here.sync.open();
  assert.equal(here.sync.minutesOff, 12);
});

test('a door tells what it did first, hears what was wrong, and starts over on a new day', async () => {
  const sent = { visit: 'v1', ticket: '2', part: 'walk', at: evening.toISOString() };
  const here = door([{ ...list, next: '1', tickets: [jan] }, { admission: 'already_in', ticket: mia }, { next: null, tickets: [mia] }, { ...list, day: '2027-05-19', next: null, tickets: [] }, { ...list, day: '2027-05-19', next: null }], [sent]);
  await here.sync.open();
  await here.sync.round();
  assert.deepEqual(here.wrong, ['already_in']);
  assert.equal(here.asked.at(-1), 'door/list');
  assert.equal(here.sync.day, '2027-05-19');
});

test('people are found by a part of what is known, without accents', () => {
  assert.deepEqual(found(list, walk, 'mia bak', 'all', evening), [mia]);
  assert.deepEqual(found(list, walk, '5 km', 'all', evening), [jan]);
  assert.deepEqual(found(list, walk, '', 'out', evening), [jan]);
  assert.deepEqual(found(list, walk, '', 'in', evening), [mia]);
});

test('the door says why not, and what is left', () => {
  const card = { ...list, kinds: [{ id: 'walker', daysValid: null, access: [{ part: 'bar', times: 3, per: 'total' }] }] };
  assert.equal(timesLeft(card, bar, jan, evening), 3);
  assert.deepEqual(detailsOf(card, bar, jan, 'welcome', evening), { moment: null, parts: [], left: 3, also: [] });
  assert.deepEqual(detailsOf(card, walk, jan, 'not_included', evening).parts, ['Bar']);
  assert.equal(detailsOf(list, walk, mia, 'already_in', evening).moment, mia.entries[0].at);
  assert.equal(detailsOf(list, walk, mia, 'already_in', evening).left, null, 'Nobody counts one.');
  const early = { ...walk, from: '2027-05-18T21:00:00+02:00' };
  assert.equal(detailsOf(list, early, jan, 'too_early', evening).moment, new Date(early.from).toISOString());
  assert.deepEqual([opensPart(card, bar, 'walker'), opensPart(card, walk, 'walker')], [true, false]);
  assert.equal(mayBeOverruled('used_up'), true);
  assert.equal(mayBeOverruled('blocked'), false);
});

test('a door checks what it did before, else what is open now', () => {
  const days = { parts: [{ ...walk, until: '2027-05-18T02:00:00+02:00' }, { ...bar, from: '2027-05-18T17:00:00+02:00' }] };
  assert.equal(partToCheck(days, null, evening).id, 'bar');
  assert.equal(partToCheck(days, 'walk', evening).id, 'walk');
  assert.equal(partToCheck(days, 'gone', evening).id, 'bar');
});

test('the queue outlives a reload, and does without storage', () => {
  const kept = new Map();
  const storage = { getItem: (key) => kept.get(key) ?? null, setItem: (key, value) => kept.set(key, value), removeItem: (key) => kept.delete(key) };
  const queue = doorQueue(storage, 'event');
  const first = { ticket: '1', at: 'a' };
  queue.add(first);
  queue.add({ ticket: '2', at: 'b' });
  assert.deepEqual(doorQueue(storage, 'event').waiting(), queue.waiting());
  queue.done(first);
  assert.deepEqual(doorQueue(storage, 'event').waiting(), [{ ticket: '2', at: 'b' }]);
  assert.deepEqual(doorQueue(storage, 'other').waiting(), []);
  doorPart.keep(storage, 'event', 'bar');
  assert.equal(doorPart.of(storage, 'event'), 'bar');

  const broken = doorQueue({ getItem: () => { throw new Error(); }, setItem: () => { throw new Error(); } }, 'event');
  broken.add(first);
  assert.deepEqual(broken.waiting(), [first]);
  assert.equal(doorPart.of({ getItem: () => { throw new Error(); } }, 'event'), null);
  assert.match(visitId(), /^[0-9a-f]{8}-[0-9a-f]{4}-4/);
});

test('today only shows the time', () => {
  assert.equal(momentText('2027-05-18T19:42:00', 'en-GB', new Date('2027-05-18T20:00:00')), '19:42');
  assert.match(momentText('2027-05-17T19:42:00', 'en-GB', new Date('2027-05-18T20:00:00')), /17 May/);
});

const names = { entrance: 'Entrance', ticket: 'Ticket', day: (number) => `Day ${number}`, all: 'All days', card: 'Card', season: 'Season' };

test('an event starts as the ones people know', () => {
  const days = started('days', names);
  assert.deepEqual(days.kinds.map((kind) => [kind.name, ...days.parts.map((part) => openingOf(kind, part))]), [['Day 1', 'once', 'not'], ['Day 2', 'not', 'once'], ['All days', 'once', 'once']]);
  for (const [key, opening] of [['once', 'once'], ['daily', 'daily'], ['card', 'times'], ['season', 'always'], ['times', 'once']]) {
    const event = started(key, names);
    assert.equal(openingOf(event.kinds[0], event.parts[0]), opening, key);
  }
});

test('a ticket opens a part or not, and a new part opens for nobody', () => {
  const event = started('once', names);
  const [part] = event.parts;
  const ten = { ...event.kinds[0], access: withOpening(event.kinds[0], part, 'times') };
  assert.equal(ten.access[0].times, 10);
  assert.equal(withTimes(ten, part, 5)[0].times, 5);
  assert.equal(withTimes(ten, part, null)[0].times, 1);
  assert.deepEqual(withOpening(ten, part, 'not'), []);
  const wider = withNewPart(event);
  assert.equal(openingOf(wider.kinds[0], wider.parts[1]), 'not');
  assert.deepEqual(withoutPart(wider, part.id).kinds[0].access, []);
});

test('a copy is for next year: nobody has a ticket yet', () => {
  const event = started('days', names);
  event.kinds[0] = { ...event.kinds[0], inUse: true, taken: 12, skus: ['A'] };
  event.parts[0] = { ...event.parts[0], from: '2027-05-18T17:00:00' };
  const next = copyOf(event, 'Next');
  assert.deepEqual([next.title, next.parts[0].from, next.kinds[0].taken, next.kinds[0].inUse, next.kinds[0].skus], ['Next', null, 0, false, []]);
  assert.deepEqual(next.kinds.map((kind) => next.parts.map((part) => openingOf(kind, part))), event.kinds.map((kind) => event.parts.map((part) => openingOf(kind, part))));
  assert.equal(next.parts.some((part) => event.parts.some((other) => other.id === part.id)), false);
  assert.deepEqual([next.copyOf, ...next.parts.map((part) => part.copyOf)], [event.id, ...event.parts.map((part) => part.id)], 'The server finds the planning with them.');
});

test('a busy time costs more, except for what is free or comes on top', () => {
  const busy = { surchargeMinor: 750 };
  assert.equal(priceAt({ priceMinor: 3000, extra: false }, busy), 3750);
  assert.equal(priceAt({ priceMinor: 3000, extra: true }, busy), 3000);
  assert.equal(priceAt({ priceMinor: 0, extra: false }, busy), 0);
  assert.equal(priceAt({ priceMinor: 3000, extra: false }, undefined), 3000);
  assert.equal(priceAt(undefined, busy), 0);
});

test('a time that takes the whole day is a day', () => {
  const day = { from: '2027-06-12T00:00:00', until: '2027-06-12T23:59:00' };
  const hour = { from: '2027-06-12T10:00:00', until: '2027-06-12T11:00:00' };
  assert.deepEqual([isAllDay(day), isAllDay(hour)], [true, false]);
  assert.equal(hoursText(day, 'en-GB', 'All day'), 'All day');
  assert.equal(hoursText(hour, 'en-GB', 'All day'), '10:00 – 11:00');
  assert.doesNotMatch(whenText(day, 'en-GB'), /:/);
  assert.match(whenText(hour, 'en-GB'), /12 Jun, 10:00 – 11:00/);
});

test('days are those of the editor, and the week starts on Monday', () => {
  assert.equal(dayOf(new Date(2027, 5, 2)), '2027-06-02');
  assert.deepEqual(weekdays('en').map((day) => day.label), ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']);
});

test('the texts of the door read as those of the admin', () => {
  const visits = 'Go on: {count, plural, =0 {the others hear it later} one {# visit is sent} other {# visits of {name} are sent}}.';
  assert.equal(filled(visits, { count: 0 }), 'Go on: the others hear it later.');
  assert.equal(filled(visits, { count: 1 }), 'Go on: 1 visit is sent.');
  assert.equal(filled(visits, { count: 1200, name: 'Jan' }), 'Go on: 1,200 visits of Jan are sent.');
  assert.equal(filled('{in} of {all}', { in: 2, all: 0 }), '2 of 0');
  assert.equal(filled('Nothing to fill in'), 'Nothing to fill in');
});

test('an amount at the door has the decimals of its currency', () => {
  assert.equal(moneyText(2450, 'EUR', 'en'), '€24.50');
  assert.equal(moneyText(2450, 'JPY', 'en'), '¥2,450');
});

test('a phone opens without a connection from what it kept, and hears what it missed', async () => {
  const asked = [];
  const page = (rest) => ({ id: 'e', title: 'Walk', parts: [], kinds: [], day: '2027-05-21', nextDay: NOW, now: 'later', next: null, tickets: [], ...rest });
  let isOffline = true;
  let list = null;
  const sync = new DoorSync({
    url: '/door', send: async () => ({}), queue: { waiting: () => [] }, contradicted: () => {},
    get: async (url) => {
      asked.push(url);
      if (isOffline) {
        throw new TypeError('Failed to fetch');
      }

      return page({ tickets: [{ id: '2', name: 'Mia' }] });
    },
    change: (next) => {
      list = next(list);
    },
  });
  globalThis.document ??= { hidden: false };

  await sync.open({ list: page({ tickets: [{ id: '1', name: 'Jan' }] }), after: null, now: 'before' });
  assert.deepEqual(list.tickets.map(({ name }) => name), ['Jan']);
  await assert.rejects(() => sync.round(), TypeError);
  isOffline = false;
  await sync.round();
  assert.deepEqual(list.tickets.map(({ name }) => name), ['Jan', 'Mia']);
  assert.equal(asked.at(-1), '/door/list?since=before&after=');
  assert.deepEqual(sync.state(list), { list, after: null, now: 'later' });
});

test('a phone that is refused does not go on from what it kept', async () => {
  const sync = new DoorSync({ url: '/door', get: () => Promise.reject(Object.assign(new Error(), { status: 401 })), send: null, queue: null, change: () => assert.fail(), contradicted: null });

  await assert.rejects(() => sync.open({ list: {}, after: null, now: '' }), { status: 401 });
});

test('a new door works for all of the event and only scans', () => {
  assert.deepEqual(newDoor({ lastDay: '2027-05-21', doors: [] }, 'Entrance'), { id: null, name: 'Entrance', part: null, until: '2027-05-21', sells: false, blocks: false, opens: null });
  assert.equal(newDoor({ lastDay: '2027-05-21', doors: [{}] }, 'Entrance').name, '');
  assert.deepEqual(writtenDoor({ id: '1', name: ' Gate ', part: null, until: '2027-05-21', sells: true, blocks: false, link: 'x' }), { name: 'Gate', part: null, until: '2027-05-21', sells: true, blocks: false, opens: null });
  assert.equal(isScanning({ seenAt: '2027-05-21T20:00:00+02:00' }, new Date('2027-05-21T20:01:30+02:00')), true);
  assert.equal(isScanning({ seenAt: '2027-05-21T20:00:00+02:00' }, new Date('2027-05-21T20:03:00+02:00')), false);
});

test('a door tells who comes in where else they are expected, and moves only a time nobody used', () => {
  const hall = { id: 'hall', ownTimes: false };
  const water = { id: 'water', name: 'Water park', ownTimes: true };
  const slot = { part: 'water', from: '2027-07-17T12:00:00+02:00', until: '2027-07-17T14:00:00+02:00' };
  const ticket = { state: 'valid', slot: { from: 'x', until: 'y' }, partSlots: [slot], entries: [{ part: 'hall', left: null }] };

  assert.deepEqual(timesElsewhere({ parts: [hall, water] }, hall, ticket), [{ name: 'Water park', slot }]);
  assert.deepEqual(timesElsewhere({ parts: [hall, water] }, water, ticket), []);
  assert.equal(timeToMove(hall, ticket), null, 'They came already.');
  assert.equal(timeToMove(water, ticket), slot);
  assert.equal(timeToMove(water, { ...ticket, state: 'blocked' }), null);
});

test('what comes on top does not let a second person in with the same ticket', () => {
  const event = withNewKind(started('times', { entrance: 'Entrance', ticket: 'Adult' }));
  const guide = event.kinds[1].id;
  const [entrance] = event.parts;

  const withGuide = withExtra(event, guide, true);
  assert.equal(openingOf(withGuide.kinds[1], entrance), 'not');
  assert.deepEqual(againAt(withGuide, withGuide.kinds[1]), []);
  assert.equal(openingOf(withGuide.kinds[0], entrance), 'once');

  // Such as another visit on a card: possible, and said.
  const again = withKind(withGuide, guide, { access: withOpening(withGuide.kinds[1], entrance, 'once') });
  assert.deepEqual(againAt(again, again.kinds[1]).map((part) => part.name), ['Entrance']);
});

test('a gate is switched on at a door once, and off again', () => {
  assert.deepEqual(withMachine(['a'], 'b', true), ['a', 'b']);
  assert.deepEqual(withMachine(['a', 'b'], 'b', true), ['a', 'b']);
  assert.deepEqual(withMachine(['a', 'b'], 'a', false), ['b']);
});

test('whoever scans hears that the gate stayed closed, and nothing when there is none', async () => {
  const visit = { ticket: jan.id, part: walk, visit: 'v' };
  for (const [gate, closed] of [[false, 1], [true, 0], [null, 0]]) {
    const here = door([{ ...list, next: null, tickets: [jan] }, { admission: 'welcome', ticket: jan, gate }], [visit]);
    await here.sync.open();
    await here.sync.tell();
    assert.deepEqual([here.closed, here.wrong], [closed, []]);
  }
});
