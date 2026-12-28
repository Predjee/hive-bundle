// Free of React and Sulu so node tests cover it.

export const PERIODS = ['this_month', 'last_month', 'this_quarter', 'last_quarter', 'this_year', 'last_year'];

export const CUSTOM = 'custom';

const two = (number) => String(number).padStart(2, '0');

const day = (date) => `${date.getFullYear()}-${two(date.getMonth() + 1)}-${two(date.getDate())}`;

/** From the first day of a month for a number of months; months count on into the next or the last year. */
const months = (year, month, count) => ({ from: day(new Date(year, month, 1)), until: day(new Date(year, month + count, 0)) });

/** `{from, until}` as `2026-10-01`, both included. */
export function periodOf(key, today = new Date()) {
  const year = today.getFullYear();
  const month = today.getMonth();
  const quarter = month - (month % 3);

  return {
    this_month: () => months(year, month, 1),
    last_month: () => months(year, month - 1, 1),
    this_quarter: () => months(year, quarter, 3),
    last_quarter: () => months(year, quarter - 3, 3),
    this_year: () => months(year, 0, 12),
    last_year: () => months(year - 1, 0, 12),
  }[key]?.() ?? null;
}

export const isPeriod = ({ from, until }) => /^\d{4}-\d\d-\d\d$/.test(from ?? '') && /^\d{4}-\d\d-\d\d$/.test(until ?? '') && from <= until;

export const reportQuery = ({ from, until, basis }) => new URLSearchParams({ from, until, basis }).toString();

/** What was paid stays this many years; after that a form may delete its submissions, and the orders with them. */
export function mayMissOrders(report, today = new Date()) {
  return report.from < day(new Date(today.getFullYear() - report.keepYears, today.getMonth(), today.getDate()));
}
