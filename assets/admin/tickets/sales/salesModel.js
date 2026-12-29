// No React or Sulu, so node tests cover it.

export const widest = (days) => Math.max(1, ...days.map((day) => day.site + day.door));

/** `2027-06-12` is that day wherever the editor is. */
export const dayText = (day, locale) => new Intl.DateTimeFormat(locale, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${day}T12:00:00Z`));
