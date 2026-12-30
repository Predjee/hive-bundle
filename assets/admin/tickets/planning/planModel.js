// No React or Sulu, so node tests cover it. Which hours count on a day, as the server decides it (WeekPlan):
// `tests/Fixtures/plan-cases.json` holds both to the same answers. A rule is `{id, name, usual, from, until, hours}`, an hour
// `{weekday, starts, ends, minutes, places, surcharge}` and a day `2027-07-24`.

const DAY = 24 * 60 * 60 * 1000;

const at = (day) => Date.parse(`${day}T00:00:00Z`);

export const addDays = (day, days) => new Date(at(day) + days * DAY).toISOString().slice(0, 10);

/** 1 for Monday to 7 for Sunday. */
export const weekdayOf = (day) => ((new Date(at(day)).getUTCDay() + 6) % 7) + 1;

export const mondayOf = (day) => addDays(day, 1 - weekdayOf(day));

export const daysOf = (monday) => Array.from({ length: 7 }, (unused, index) => addDays(monday, index));

/** As the calendar on the wall counts them: the week with the first Thursday of a year is its first. */
export function weekNumber(monday) {
  const thursday = addDays(monday, 3);

  return 1 + Math.floor((at(thursday) - at(`${thursday.slice(0, 4)}-01-01`)) / (7 * DAY));
}

const spanOf = (rule) => (rule.usual || rule.from === null || rule.until === null ? Infinity : (at(rule.until) - at(rule.from)) / DAY);

const countsOn = (rule, day) => (rule.from === null || day >= rule.from) && (rule.until === null || day <= rule.until);

/** What says most about a day first; of two as long, the one that was made last. */
export const inOrder = (rules) => [...rules].sort((one, other) => (spanOf(one) === spanOf(other) ? (one.id > other.id ? -1 : 1) : spanOf(one) < spanOf(other) ? -1 : 1));

export const ruleOn = (rules, day) => inOrder(rules).find((rule) => countsOn(rule, day)) ?? null;

export const hoursOn = (rules, day) => (ruleOn(rules, day)?.hours ?? []).filter((hours) => hours.weekday === weekdayOf(day)).sort((one, other) => (one.starts < other.starts ? -1 : 1));

const minutesOf = (time) => 60 * Number(time.slice(0, 2)) + Number(time.slice(3, 5));

const timeOf = (minutes) => [Math.floor(minutes / 60) % 24, minutes % 60].map((part) => String(part).padStart(2, '0')).join(':');

/** One after the other, as people can choose them. */
export function timesOf({ starts, ends, minutes, places, surcharge }) {
  const first = minutesOf(starts);
  const last = minutesOf(ends) + (ends > starts ? 0 : 24 * 60);
  const each = minutes ?? last - first;
  const count = each > 0 ? Math.floor((last - first) / each) : 0;

  return Array.from({ length: count }, (unused, index) => ({ starts: timeOf(first + index * each), ends: timeOf(first + (index + 1) * each), places, surcharge }));
}

/** Shorter than a season: something that is different this once. */
export const isShort = (rule) => !rule.usual && spanOf(rule) < 7;

/** How a week looks in the strip of the year: the rule that says most about it, and whether nobody can come at all. */
export function weekOf(rules, monday) {
  const days = daysOf(monday);
  const [rule] = inOrder(rules).filter((one) => days.some((day) => ruleOn(rules, day) === one));

  return { monday, number: weekNumber(monday), rule: rule ?? null, kind: days.every((day) => hoursOn(rules, day).length === 0) ? 'closed' : isShort(rule) ? 'short' : rule.usual ? 'usual' : 'period' };
}

export const weeksFrom = (monday, count) => Array.from({ length: count }, (unused, index) => addDays(monday, 7 * index));

let lastNew = 0;

/** Sorts after every id of the server, so what is new goes before what is as long. */
const newId = () => {
  lastNew += 1;

  return `new-${String(lastNew).padStart(4, '0')}`;
};

const OPEN = { starts: '10:00', ends: '17:00', minutes: null, places: null, surcharge: 0 };

const everyDay = (hours) => Array.from({ length: 7 }, (unused, index) => ({ weekday: index + 1, ...hours }));

export const usualWeek = () => ({ id: newId(), name: '', usual: true, from: null, until: null, hours: everyDay(OPEN) });

/** A season starts from the usual week, so somebody only changes what is different. */
export const newPeriod = (rules, from, until, name = '') => ({
  id: newId(), name, usual: false, from, until, hours: daysOf(mondayOf(from)).flatMap((day) => hoursOn(rules, day)).map((hours) => ({ ...hours })),
});

/** What to change for one week: what was made for it before, else a copy of what counts now. */
export const onlyThisWeek = (rules, monday, name) => rules.find((rule) => !rule.usual && rule.from === monday && rule.until === addDays(monday, 6)) ?? newPeriod(rules, monday, addDays(monday, 6), name);

export const withRule = (rules, rule) => (rules.some((one) => one.id === rule.id) ? rules.map((one) => (one.id === rule.id ? rule : one)) : [...rules, rule]);

export const withoutRule = (rules, id) => rules.filter((rule) => rule.id !== id);

const KEYS = ['starts', 'ends', 'minutes', 'places', 'surcharge'];

const isSame = (one, other) => KEYS.every((key) => one[key] === other[key]);

/** Days with the same hours as one line of the form: `{weekdays, starts, ends, …}`. */
export function linesOf(hours) {
  const lines = [];
  [...hours].sort((one, other) => one.weekday - other.weekday || (one.starts < other.starts ? -1 : 1)).forEach(({ weekday, ...rest }) => {
    const line = lines.find((one) => isSame(one, rest));
    if (line === undefined) {
      lines.push({ weekdays: [weekday], ...rest });
    } else {
      line.weekdays.push(weekday);
    }
  });

  return lines;
}

export const hoursOfLines = (lines) => lines.flatMap(({ weekdays, ...rest }) => [...weekdays].sort().map((weekday) => ({ weekday, ...rest })));

/** Days that have no hours yet, else all of them: a second round on the same day. */
export function newLine(lines) {
  const taken = lines.flatMap((line) => line.weekdays);
  const free = [1, 2, 3, 4, 5, 6, 7].filter((weekday) => !taken.includes(weekday));

  return { weekdays: free, ...OPEN, ...(lines[0] ? { ...lines[0], weekdays: free } : {}) };
}

export const ALL_DAY = { starts: '00:00', ends: '23:59', minutes: null };

export const isAllDay = ({ starts, ends }) => starts === ALL_DAY.starts && ends === ALL_DAY.ends;

/** Whether on some day one begins before another is over. */
export const runThrough = (lines) => [1, 2, 3, 4, 5, 6, 7].some((weekday) => {
  const spans = lines.filter((line) => line.weekdays.includes(weekday)).map(({ starts, ends }) => [minutesOf(starts), minutesOf(ends) + (ends > starts ? 0 : 24 * 60)]).sort(([one], [other]) => one - other);

  return spans.some(([starts], index) => index > 0 && starts < Math.max(...spans.slice(0, index).map(([, ends]) => ends)));
});

/** No more people fit in, while the time itself has places. */
export const isCrowded = ({ left, places, taken }) => left === 0 && (places === null || taken < places);

/** The time the server has for what the planning shows, with who comes. */
export const savedTime = (times, day, { starts, ends }) => times.find((time) => time.from.startsWith(`${day}T${starts}`) && time.until.slice(11, 16) === ends) ?? null;

/** Times of a day the planning does not have: moved by hand, or closed while somebody has a ticket. */
export const otherTimes = (times, day, planned) => times.filter((time) => time.from.startsWith(day) && !planned.some((one) => savedTime([time], day, one) !== null));
