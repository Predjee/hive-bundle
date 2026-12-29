// No React or Sulu, so node tests cover it.

/** `2027-06-12`, where the editor is. */
export const dayOf = (moment) => [moment.getFullYear(), moment.getMonth() + 1, moment.getDate()].map((part) => String(part).padStart(2, '0')).join('-');

/** Monday to Sunday, 1 to 7, in the language of the editor. */
export function weekdays(locale) {
  const name = new Intl.DateTimeFormat(locale, { weekday: 'short', timeZone: 'UTC' });

  // The first of January 2024 was a Monday.
  return Array.from({ length: 7 }, (unused, index) => ({ value: index + 1, label: name.format(new Date(Date.UTC(2024, 0, index + 1))) }));
}

/** Minutes the clock of the site is off from the one of the editor, by quarters, as a time zone is. A page that loads slowly is not. */
export const minutesOff = (clock, now = new Date()) => Math.round((Date.parse(clock) - now.getTime()) / 60000 / 15) * 15 + 0;

const hour = (iso, locale) => new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit' }).format(new Date(iso));

/** `17:05`, in the language of the browser. */
export const timeOf = (iso) => hour(iso);

const HOUR = 3600 * 1000;

/** Such as of a park, where people choose a day and not an hour. */
export const isAllDay = (time) => Date.parse(time.until) - Date.parse(time.from) >= 23 * HOUR;

/** `10:00 – 11:00`, or `allDay` in the words of whoever asks. */
export const hoursText = (time, locale, allDay) => (isAllDay(time) ? allDay : `${hour(time.from, locale)} – ${hour(time.until, locale)}`);
