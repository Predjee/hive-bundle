import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { minutesOff } from '../../assets/admin/tickets/event/timesModel.js';
import {
  hoursOfLines, hoursOn, isCrowded, linesOf, mondayOf, newLine, newPeriod, onlyThisWeek, otherTimes, ruleOn, runThrough, savedTime, timesOf, weekNumber, weekOf, withRule,
} from '../../assets/admin/tickets/planning/planModel.js';

const { rules, cases } = JSON.parse(readFileSync(new URL('../Fixtures/plan-cases.json', import.meta.url)));

for (const one of cases) {
  test(`the planning: ${one.name}`, () => {
    for (const order of [rules, [...rules].reverse()]) {
      assert.equal(ruleOn(order, one.day)?.id, one.rule);
      assert.deepEqual(hoursOn(order, one.day).map((hours) => hours.starts), one.starts);
    }
  });
}

test('a week is named by what says most about it', () => {
  const kind = (day) => weekOf(rules, mondayOf(day)).kind;
  assert.deepEqual(['2027-06-14', '2027-07-12', '2027-08-16'].map(kind), ['usual', 'period', 'short']);
  assert.equal(weekOf([...rules, { id: 'winter', usual: false, from: '2027-11-01', until: '2027-12-31', hours: [] }], '2027-11-08').kind, 'closed');
  assert.deepEqual(['2027-01-04', '2026-12-28', '2027-07-19'].map(weekNumber), [1, 53, 29]);
});

test('hours become the times people choose', () => {
  assert.deepEqual(timesOf({ starts: '10:00', ends: '13:00', minutes: 90, places: 5, surcharge: 0 }).map((time) => time.starts), ['10:00', '11:30']);
  assert.deepEqual(timesOf({ starts: '22:00', ends: '02:00', minutes: null }).map((time) => time.ends), ['02:00']);
  assert.deepEqual(timesOf({ starts: '10:00', ends: '13:00', minutes: 0 }).length, 0);
});

test('one week starts from what counts then, and is changed again the next time', () => {
  const week = onlyThisWeek(rules, '2027-07-12', 'Week 28');
  assert.deepEqual([week.from, week.until, week.hours.length], ['2027-07-12', '2027-07-18', 2]);
  const changed = withRule(rules, { ...week, hours: [] });
  assert.equal(ruleOn(changed, '2027-07-17').id, week.id);
  assert.equal(onlyThisWeek(changed, '2027-07-12', 'Another'), changed.at(-1));
  assert.equal(ruleOn(withRule(changed, newPeriod(changed, '2027-07-12', '2027-07-18')), '2027-07-17').id > week.id, true, 'What is made last counts.');
});

test('days with the same hours are one line', () => {
  const hours = [1, 2, 6].map((weekday) => ({ weekday, starts: '10:00', ends: '17:00', minutes: null, places: null, surcharge: weekday === 6 ? 5 : 0 }));
  const lines = linesOf(hours);
  assert.deepEqual(lines.map((line) => line.weekdays), [[1, 2], [6]]);
  assert.deepEqual(hoursOfLines(lines), hours);
  assert.deepEqual(newLine(lines).weekdays, [3, 4, 5, 7]);
});

test('a time of the server is found by its hours, and what is moved by hand is shown beside them', () => {
  const times = [{ id: 'a', from: '2027-07-12T10:00:00', until: '2027-07-12T12:00:00' }, { id: 'b', from: '2027-07-12T13:00:00', until: '2027-07-12T15:00:00' }];
  const planned = [{ starts: '10:00', ends: '12:00' }];
  assert.equal(savedTime(times, '2027-07-12', planned[0]).id, 'a');
  assert.deepEqual(otherTimes(times, '2027-07-12', planned).map((time) => time.id), ['b']);
});

test('an editor hears it when the clock of the site is another one', () => {
  const now = new Date(2027, 5, 1, 17, 12, 40);

  assert.equal(minutesOff('2027-06-01T17:12:38', now), 0);
  assert.equal(minutesOff('2027-06-01T16:12:38', now), -60);
});

test('hours that run through each other are seen, also into the night', () => {
  const line = (starts, ends, weekdays = [1]) => ({ weekdays, starts, ends });
  assert.equal(runThrough([line('10:00', '12:00'), line('11:00', '13:00')]), true);
  assert.equal(runThrough([line('10:00', '18:00'), line('11:00', '12:00'), line('17:00', '19:00')]), true);
  assert.equal(runThrough([line('10:00', '12:00'), line('12:00', '13:00')]), false);
  assert.equal(runThrough([line('10:00', '12:00'), line('11:00', '13:00', [2])]), false);
  assert.equal(runThrough([line('20:00', '02:00'), line('23:00', '01:00')]), true);
});

test('a time is crowded when it has places and nobody fits in', () => {
  assert.deepEqual([{ left: 0, places: 10, taken: 4 }, { left: 0, places: null, taken: 4 }, { left: 0, places: 4, taken: 4 }, { left: 2, places: 10, taken: 4 }].map(isCrowded), [true, true, false, false]);
});
