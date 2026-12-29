// No page, so node tests cover it. Times and prices in the language of the phone.

const HOUR = 3600 * 1000;

/** `2027-06-12`, where the phone is. */
export const dayOf = (moment) => [moment.getFullYear(), moment.getMonth() + 1, moment.getDate()].map((part) => String(part).padStart(2, '0')).join('-');

const written = (iso, locale, options) => new Intl.DateTimeFormat(locale, options).format(new Date(iso));

const CLOCK = { hour: '2-digit', minute: '2-digit' };

/** Such as of a park, where people choose a day and not an hour. */
export const isAllDay = (time) => Date.parse(time.until) - Date.parse(time.from) >= 23 * HOUR;

/** `10:00 – 11:00`, or `allDay` in the words of whoever asks. */
export const hoursText = (time, locale, allDay) => (isAllDay(time) ? allDay : `${written(time.from, locale, CLOCK)} – ${written(time.until, locale, CLOCK)}`);

/** With its day: `Sat 12 Jun, 10:00 – 11:00`. */
export const whenText = (time, locale) => `${written(time.from, locale, { weekday: 'short', day: 'numeric', month: 'short' })}${isAllDay(time) ? '' : `, ${hoursText(time, locale)}`}`;

/** `14:05` when it is today, else `2 jan, 14:05`. */
export function momentText(iso, locale, now = new Date()) {
  if (!iso) {
    return '';
  }

  return written(iso, locale, new Date(iso).toDateString() === now.toDateString() ? CLOCK : { day: 'numeric', month: 'short', ...CLOCK });
}

/** What one costs at a time. As the server counts it: what is free stays free, and what comes on top costs the same at any time. */
export const priceAt = (kind, time) => (!kind?.priceMinor || kind.extra ? kind?.priceMinor ?? 0 : kind.priceMinor + (time?.surchargeMinor ?? 0));

/** `€ 45,00` for (4500, 'EUR', 'nl'). */
export function moneyText(minor, currency, locale) {
  const format = new Intl.NumberFormat(locale, { style: 'currency', currency });

  return format.format(minor / 10 ** format.resolvedOptions().maximumFractionDigits);
}
