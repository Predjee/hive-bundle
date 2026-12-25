// No React or Sulu, so node tests cover it.

export const TO_DO = 'to_do';

export const EMPTY_CHIPS = [TO_DO, 'unpaid', 'ready', 'done'];

/**
 * What an editor has to know first: that the customer withdrew, or that another system misses the order; an order that is not (or no longer) paid says so, else where the goods are. Without
 * goods there is only the payment to show.
 */
export function rowBadge(row) {
  if (row?.withdrawn === true) {
    return { kind: 'delivery', status: 'withdrawn' };
  }
  if (row?.notPassedOn === true) {
    return { kind: 'delivery', status: 'not_passed_on' };
  }
  const settled = ['paid', 'partially_refunded'].includes(row?.stateKey);
  const waits = row?.mayGoOut === true && String(row.fulfilmentKey).endsWith('_open');

  return (settled || waits) && row.fulfilmentKey ? { kind: 'delivery', status: row.fulfilmentKey } : { kind: 'order', status: row?.stateKey ?? 'placed' };
}

/** "Home delivery · 1A2B3C", leaving out what is missing. */
export function rowSummary(row) {
  return [row?.method, row?.reference].filter((part) => typeof part === 'string' && part.trim() !== '').join(' · ') || null;
}

export function moment(iso, locale) {
  return new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(iso));
}

const ACTION = /\/(sent|ready)$/;

/** Which of the two the dialog's endpoint asks for. */
export function dialogKind(endpoint) {
  return ACTION.exec(endpoint ?? '')?.[1] ?? 'sent';
}

export function deliveryRequest(kind, { link, tell }) {
  const trackingUrl = kind === 'sent' ? link.trim() : '';

  return { tellCustomer: tell, ...(trackingUrl === '' ? {} : { trackingUrl }) };
}
