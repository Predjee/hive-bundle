// No React or Sulu, so node tests cover it.

/** `2027-06-12`, where the editor is. */
export const dayOf = (moment) => [moment.getFullYear(), moment.getMonth() + 1, moment.getDate()].map((part) => String(part).padStart(2, '0')).join('-');

/** Monday to Sunday, 1 to 7, in the language of the editor. */
export function weekdays(locale) {
  const name = new Intl.DateTimeFormat(locale, { weekday: 'short', timeZone: 'UTC' });

  // The first of January 2024 was a Monday.
  return Array.from({ length: 7 }, (unused, index) => ({ value: index + 1, label: name.format(new Date(Date.UTC(2024, 0, index + 1))) }));
}

const hour = (iso, locale) => new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit' }).format(new Date(iso));

export const hoursText = (time, locale) => `${hour(time.from, locale)} – ${hour(time.until, locale)}`;

/** What one costs at a time. As the server counts it: what is free stays free, and what comes on top costs the same at any time. */
export const priceAt = (kind, time) => (!kind?.priceMinor || kind.extra ? kind?.priceMinor ?? 0 : kind.priceMinor + (time?.surchargeMinor ?? 0));

/** With its day, for who comes on another one: `Sat 12 Jun, 10:00 – 11:00`. */
export const whenText = (time, locale) => `${new Intl.DateTimeFormat(locale, { weekday: 'short', day: 'numeric', month: 'short' }).format(new Date(time.from))}, ${hoursText(time, locale)}`;
