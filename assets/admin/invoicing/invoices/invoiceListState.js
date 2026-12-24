// No React or Sulu, so node tests cover it.

export const NO_FILTERS = Object.freeze({ forms: Object.freeze([]), from: '', to: '' });

export const KNOWN_CHIPS = ['all', 'open', 'overdue', 'paid', 'credited', 'credit_notes'];

const FORM_TOKEN = 'form';
const PERIOD_TOKEN = 'period';

export function isFiltering(filters) {
  return filters.forms.length > 0 || filters.from !== '' || filters.to !== '';
}

export function toggleForm(filters, id) {
  const forms = filters.forms.includes(id) ? filters.forms.filter((form) => form !== id) : [...filters.forms, id];

  return { ...filters, forms };
}

export function withPeriod(filters, from, to) {
  return { ...filters, from: from ?? '', to: to ?? '' };
}

/** A form that no longer has an invoice to show is no filter. */
export function withinForms(filters, forms) {
  const offered = forms.map((form) => form.id);

  return { ...filters, forms: filters.forms.filter((id) => offered.includes(id)) };
}

/** In the `filter[...]` form the invoice list reads. */
export function filterParameters(filters) {
  const parameters = filters.forms.map((id) => ['filter[form][]', id]);
  if (filters.from) {
    parameters.push(['filter[issuedAt][from]', filters.from]);
  }
  if (filters.to) {
    parameters.push(['filter[issuedAt][to]', filters.to]);
  }

  return parameters;
}

/** "Form: Spring run, Summer run" and "Issued 1 Mar 2026 – 7 Mar 2026". */
export function filterTokens(filters, { forms = [], t, locale }) {
  const tokens = [];
  const titles = forms.filter((form) => filters.forms.includes(form.id)).map((form) => form.title);
  if (titles.length > 0) {
    tokens.push({ id: FORM_TOKEN, label: t('filter.form_token', { forms: titles.join(', ') }) });
  }
  if (filters.from || filters.to) {
    tokens.push({ id: PERIOD_TOKEN, label: periodLabel(filters, t, locale) });
  }

  return tokens;
}

export function withoutToken(filters, id) {
  if (id === FORM_TOKEN) {
    return { ...filters, forms: [] };
  }

  return id === PERIOD_TOKEN ? withPeriod(filters, '', '') : filters;
}

export function day(iso, locale) {
  return new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(`${iso}T00:00:00`));
}

function periodLabel(filters, t, locale) {
  if (filters.from && filters.to) {
    return t('filter.period_between', { from: day(filters.from, locale), to: day(filters.to, locale) });
  }

  return filters.from ? t('filter.period_from', { from: day(filters.from, locale) }) : t('filter.period_until', { to: day(filters.to, locale) });
}

/** A credit note has no status of its own; it reads as what it is. */
export function rowBadge(row) {
  if (row?.kindKey === 'credit_note') {
    return { kind: 'credit_note' };
  }

  return typeof row?.statusKey === 'string' ? { kind: 'status', status: row.statusKey } : null;
}

/** "Customer · Form", leaving out what is missing. */
export function rowSummary(row) {
  return [row?.customer, row?.form].filter((part) => typeof part === 'string' && part.trim() !== '').join(' · ') || null;
}
