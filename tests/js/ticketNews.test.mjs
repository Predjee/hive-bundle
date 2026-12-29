import assert from 'node:assert/strict';
import test from 'node:test';
import { dayText, widest } from '../../assets/admin/tickets/sales/salesModel.js';
import { isBusy, isReady, mayTryAgain, newNews, outcomesOf, reachOf, sentAs, timesFor } from '../../assets/admin/tickets/news/newsModel.js';

const about = { mayGiveBack: true };

test('news starts with everybody, or with the time it is about', () => {
  assert.equal(reachOf(newNews()), '');
  assert.equal(reachOf(newNews('t1')), '?time=t1');
  assert.equal(reachOf({ ...newNews(), to: 'kind' }), null, 'Not chosen yet.');
});

test('only what was chosen goes along, and money only when something is called off', () => {
  const news = { ...newNews('t1'), kind: 'k1', subject: 'Later', text: 'At nine.' };
  assert.deepEqual(sentAs(news, about), { subject: 'Later', text: 'At nine.', kind: null, time: 't1', callsOff: false, givesBack: false });
  assert.equal(sentAs({ ...news, callsOff: true }, about).givesBack, true);
  assert.equal(sentAs({ ...news, callsOff: true }, { mayGiveBack: false }).givesBack, false);
});

test('it goes out when it says something to somebody', () => {
  const news = { ...newNews(), subject: 'Later', text: 'At nine.' };
  assert.equal(isReady(news, null), false);
  assert.equal(isReady(news, { registrations: 0 }), false);
  assert.equal(isReady({ ...news, callsOff: true }, { registrations: 0 }), true, 'Nobody has one yet: calling it off still stops the sale.');
  assert.equal(isReady({ ...news, text: ' ' }, { registrations: 3 }), false);
  assert.equal(isReady(news, { registrations: 3 }), true);
});

test('it says what came of it, and leaves out what did not happen', () => {
  const none = { registrations: 0, minor: 0 };
  const news = { told: { told: 4, waiting: 1, no_address: 0 }, money: { nothing: none, done: { registrations: 3, minor: 9000 }, on_its_way: none, by_hand: none, failed: none } };
  assert.deepEqual(outcomesOf(news), [{ state: 'told', count: 4 }, { state: 'waiting', count: 1 }, { state: 'done', count: 3, minor: 9000 }]);
  assert.equal(isBusy([news]), true);
  assert.equal(mayTryAgain({ ...news, told: { ...news.told, waiting: 0 } }), false);
});

test('the busiest day is the widest bar', () => {
  assert.equal(widest([{ site: 3, door: 1 }, { site: 2, door: 0 }]), 4);
  assert.match(dayText('2027-06-12', 'en-GB'), /12 Jun 2027/);
});

test('a time of one part gets a message, and is not called off by itself', () => {
  const times = [{ id: 'day', part: null }, { id: 'swim', part: 'water' }];

  assert.deepEqual(timesFor(times, false), times);
  assert.deepEqual(timesFor(times, true), [times[0]]);
  assert.deepEqual(timesFor(null, true), []);
});
