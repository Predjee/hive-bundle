// No React or Sulu, so node tests cover it.

export const TO_DO = 'to_do';

/** Somebody who looks for an order does not know what became of it, so a search starts in all of them, until they choose a view themselves. */
export const viewFor = (search, chosen) => chosen ?? (search.trim() === '' ? TO_DO : 'all');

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
  const waits = row?.mayGoOut === true && /_(open|partly)$/.test(String(row.fulfilmentKey));

  return (settled || waits) && row.fulfilmentKey ? { kind: 'delivery', status: row.fulfilmentKey } : { kind: 'order', status: row?.stateKey ?? 'placed' };
}

/** "Home delivery · 1A2B3C", leaving out what is missing. */
export function rowSummary(row) {
  return [row?.method, row?.reference].filter((part) => typeof part === 'string' && part.trim() !== '').join(' · ') || null;
}

const ACTION = /\/(sent|ready)$/;

/** Which of the two the dialog's endpoint asks for. */
export function dialogKind(endpoint) {
  return ACTION.exec(endpoint ?? '')?.[1] ?? 'sent';
}

/** What goes in the parcel is only sent along when it is not everything; `chosen` holds the units by line. */
export function parcelRequest(goods, chosen, restFollows) {
  const units = Object.fromEntries(goods.map((line) => [line.id, Math.max(0, Math.min(line.units, Math.round(Number(chosen[line.id] ?? line.units)) || 0))]));

  return goods.every((line) => units[line.id] === line.units) ? {} : { units, restFollows };
}

export function deliveryRequest(kind, { link, tell, parcel = {} }) {
  const trackingUrl = kind === 'sent' ? link.trim() : '';

  return { tellCustomer: tell, ...(trackingUrl === '' ? {} : { trackingUrl }), ...(kind === 'sent' ? parcel : {}) };
}

/** Where *Mark as sent* goes when a shipping service makes the label. */
export const shipEndpoint = (endpoint) => endpoint.replace(/\/sent$/, '/shipped');

const ORDER = /\/orders\/([^/]+)\//;

/** The labels to print, of orders by their id or by an endpoint of theirs. */
export const labelsUrl = (orders) => `/admin/api/hive/shop/labels?ids=${orders.map((order) => encodeURIComponent(ORDER.exec(order)?.[1] ?? order)).join(',')}`;
