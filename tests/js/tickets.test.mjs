import assert from 'node:assert/strict';
import test from 'node:test';
import { counts, dayAt, found, isComplete, judged, merged, ticketOf, visitNow, withTicket, withVisit, written } from '../../assets/admin/tickets/doorModel.js';
import { momentOfToday } from '../../assets/admin/shared/moments.js';
import { doorQueue } from '../../assets/admin/tickets/doorQueue.js';

const jan = { id: '1', code: 'K7M4-Q2XP-9HTR-3WBA', name: 'Jan de Vries', kind: '5 km', reference: 'AAAA-BBBB', state: 'valid', notes: [], entries: [] };
const mia = { ...jan, id: '2', code: '22M4-Q2XP-9HTR-3WBA', name: 'Mía Bakker', kind: '10 km', entries: [{ slot: '2027-05-18', at: '2027-05-18T19:42:00+02:00' }] };
const list = { rule: 'daily', goal: 2, from: null, until: null, day: '2027-05-18', nextDay: '2027-05-19T05:00:00+02:00', now: '2027-05-18T20:00:00+02:00', tickets: [jan, mia] };
const evening = new Date('2027-05-18T20:00:00+02:00');

test('a code is found however it is read', () => {
  assert.equal(written(' k7m4q2xp 9htr-3wba'), jan.code);
  assert.equal(ticketOf(list, 'k7m4 q2xp 9htr 3wba'), jan);
  assert.equal(ticketOf(list, '2'), mia);
  assert.equal(ticketOf(list, 'other'), null);
});

test('a door without a connection knows when a new day starts', () => {
  assert.equal(dayAt(list, evening), '2027-05-18');
  assert.equal(dayAt(list, new Date('2027-05-19T04:59:00+02:00')), '2027-05-18');
  assert.equal(dayAt(list, new Date('2027-05-19T05:00:00+02:00')), '2027-05-19');
  assert.equal(dayAt(list, new Date('2027-05-20T19:00:00+02:00')), '2027-05-20');
});

test('the door judges as the server does', () => {
  assert.equal(judged(list, jan, evening), 'welcome');
  assert.equal(judged(list, mia, evening), 'already_in');
  assert.equal(judged(list, mia, new Date('2027-05-19T19:00:00+02:00')), 'welcome');
  assert.equal(judged({ ...list, rule: 'always' }, mia, evening), 'welcome');
  assert.equal(judged(list, { ...jan, state: 'blocked' }, evening), 'blocked');
  assert.equal(judged({ ...list, from: '2027-05-19T18:00:00+02:00' }, jan, evening), 'too_early');
  assert.equal(judged({ ...list, until: '2027-05-18T18:00:00+02:00' }, jan, evening), 'too_late');
  assert.equal(judged(list, null, evening), 'unknown');
});

test('once is once, on any day', () => {
  const once = withVisit({ ...list, rule: 'once', goal: null }, jan, evening);
  assert.equal(judged(once, ticketOf(once, '1'), new Date('2027-06-18T20:00:00+02:00')), 'already_in');
  assert.equal(visitNow(once, ticketOf(once, '1'), evening).at, evening.toISOString());
});

test('what this door let in stays when the news does not know it yet', () => {
  const mine = withVisit(list, jan, evening);
  const news = { ...list, now: '2027-05-18T20:00:05+02:00', tickets: [jan, { ...mia, state: 'blocked' }] };

  const after = merged(mine, news, [{ ticket: '1' }]);
  assert.equal(after.now, news.now);
  assert.equal(judged(after, ticketOf(after, '1'), evening), 'already_in');
  assert.equal(ticketOf(after, '2').state, 'blocked');
  assert.equal(judged(merged(mine, news), jan, evening), 'welcome', 'Another door took it back.');
  assert.equal(withTicket(list, null), list);
  assert.equal(withTicket(list, { ...jan, id: '3' }).tickets.length, 3);
});

test('it counts who is in, and who did all of it', () => {
  assert.deepEqual(counts(list, evening), { all: 2, in: 1, out: 1, complete: 0 });
  assert.equal(counts(list, new Date('2027-05-19T19:00:00+02:00')).in, 0);
  const second = withVisit(list, mia, new Date('2027-05-19T19:00:00+02:00'));
  assert.equal(isComplete(second, ticketOf(second, '2')), true);
  assert.equal(isComplete({ ...second, goal: null }, ticketOf(second, '2')), false);
});

test('somebody is found by a part of a name, with or without accents', () => {
  assert.deepEqual(found(list, 'mia bak', 'all', evening), [mia]);
  assert.deepEqual(found(list, '', 'out', evening), [jan]);
  assert.deepEqual(found(list, '10 km', 'in', evening), [mia]);
  assert.deepEqual(found(list, 'nobody', 'all', evening), []);
});

test('the queue outlives a reload, holds no names and survives a browser that keeps nothing', () => {
  const kept = new Map();
  const storage = { getItem: (key) => kept.get(key) ?? null, setItem: (key, value) => kept.set(key, value), removeItem: (key) => kept.delete(key) };
  const first = { ticket: '1', at: 'x' };
  const queue = doorQueue(storage, 'walk');
  queue.add(first);
  queue.add({ ticket: '2', at: 'y' });
  assert.deepEqual(doorQueue(storage, 'walk').waiting(), queue.waiting());
  assert.deepEqual(doorQueue(storage, 'concert').waiting(), []);
  queue.done(first);
  assert.deepEqual(queue.waiting(), [{ ticket: '2', at: 'y' }]);
  queue.done(queue.waiting()[0]);
  assert.equal(kept.size, 0);

  const refusing = doorQueue(null, 'walk');
  refusing.add(first);
  assert.deepEqual(refusing.waiting(), [first]);
});

test('a visit of today is told by the clock, an older one with its day', () => {
  const now = new Date(2027, 4, 18, 21, 0);
  assert.equal(momentOfToday(new Date(2027, 4, 18, 19, 42).toISOString(), 'en-GB', now), '19:42');
  assert.match(momentOfToday(new Date(2027, 4, 17, 19, 42).toISOString(), 'en-GB', now), /17 May,? 19:42/);
  assert.equal(momentOfToday(null, 'en-GB', now), '');
});
