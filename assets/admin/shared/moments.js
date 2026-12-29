// No React or Sulu, so node tests cover it.

/** A bare day ("2026-01-02") is that day where the editor is, not midnight in Greenwich. */
export const momentOf = (iso) => new Date(/^\d{4}-\d{2}-\d{2}$/.test(iso) ? `${iso}T00:00:00` : iso);

const written = (iso, locale, options) => {
  const moment = iso ? momentOf(iso) : null;

  return moment && !Number.isNaN(moment.getTime()) ? new Intl.DateTimeFormat(locale, options).format(moment) : '';
};

/** "2 jan 2026" */
export const dateText = (iso, locale) => written(iso, locale, { dateStyle: 'medium' });

/** "2 jan 2026, 14:05" */
export const dateTimeText = (iso, locale) => written(iso, locale, { dateStyle: 'medium', timeStyle: 'short' });

/** "14:05" when it is today, else "2 jan, 14:05" */
export const momentOfToday = (iso, locale, now = new Date()) => (iso && momentOf(iso).toDateString() === now.toDateString() ? written(iso, locale, { hour: '2-digit', minute: '2-digit' }) : shortMoment(iso, locale));

/** "2 jan, 14:05", for a list */
export const shortMoment = (iso, locale) => written(iso, locale, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
