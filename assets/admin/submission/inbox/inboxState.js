// No Sulu or DOM imports, so node tests run it as is.

const UNITS = [
  ['year', 365 * 24 * 3600],
  ['month', 30 * 24 * 3600],
  ['week', 7 * 24 * 3600],
  ['day', 24 * 3600],
  ['hour', 3600],
  ['minute', 60],
];

/** How long ago, in the editor's language. */
export function relativeTime(iso, now, locale) {
  const seconds = Math.round((new Date(iso).getTime() - now) / 1000);
  if (Number.isNaN(seconds)) {
    return '';
  }

  const format = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });
  for (const [unit, size] of UNITS) {
    if (Math.abs(seconds) >= size) {
      return format.format(Math.trunc(seconds / size), unit);
    }
  }

  return format.format(0, 'second');
}

/** As the server worked it out; the reference while the row has no title yet. */
export function rowTitle(row) {
  for (const value of [row?.title, row?.reference]) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value.trim();
    }
  }

  return '';
}

/** `null` when there is nothing to tell it apart further. */
export function rowSummary(row) {
  return typeof row?.summary === 'string' && row.summary.trim() !== '' ? row.summary.trim() : null;
}

const EXTRA_PAYMENT_KINDS = ['paid_twice', 'paid_after_cancelling'];

/**
 * Most urgent first: money the order does not keep (paid twice, or paid after cancelling); a cancellation; *Over limit*
 * when paid after places were taken; a payment not completed; *Not handled yet* on a form that follows up; then a
 * completed payment, or the submission state unless it is the usual *completed*. `null` when nothing stands out.
 */
export function rowBadge(row, followUp = false) {
  const status = typeof row?.status === 'string' && row.status !== '' ? row.status : null;
  const payment = typeof row?.paymentStatus === 'string' && row.paymentStatus !== '' ? row.paymentStatus : null;

  if (EXTRA_PAYMENT_KINDS.includes(row?.extraPayment)) {
    return { kind: 'extra_payment', reason: row.extraPayment };
  }
  if (row?.submissionStatus === 'cancelled' && status !== null) {
    return { kind: 'status', label: status };
  }
  if (row?.submissionStatus !== 'cancelled' && Number.isSafeInteger(row?.overLimit) && row.overLimit > 0) {
    return { kind: 'over_limit' };
  }
  if (payment !== null && payment !== 'completed') {
    return { kind: 'payment', status: payment };
  }
  if (followUp === true && row?.handled !== true) {
    return { kind: 'not_handled' };
  }
  if (payment !== null) {
    return { kind: 'payment', status: payment };
  }
  if (row?.submissionStatus !== 'completed' && status !== null) {
    return { kind: 'status', label: status };
  }

  return null;
}
