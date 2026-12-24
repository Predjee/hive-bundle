import { listJson } from '../../shared/workspace/listResponse.js';

const ENDPOINT = '/admin/api/hive/invoices';

const HEADERS = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

function json(response) {
  if (!response.ok) {
    throw new Error(String(response.status));
  }

  return response.json();
}

export const loadInvoices = (query) => fetch(`${ENDPOINT}?${query}`, { credentials: 'same-origin', headers: HEADERS }).then(listJson);

export const documentUrl = (id) => `${ENDPOINT}/${encodeURIComponent(id)}/document`;

export const downloadUrl = (id) => `${ENDPOINT}/${encodeURIComponent(id)}`;

export const loadInvoiceSummary = (id) => fetch(`${ENDPOINT}/${encodeURIComponent(id)}/summary`, { credentials: 'same-origin', headers: HEADERS }).then(json);

/** The inbox opens on the form, with the submission selected. */
export function submissionTarget(summary) {
  return summary?.formId && summary?.submissionId ? { id: summary.formId, submission: summary.submissionId } : null;
}

export const eInvoiceUrl = (id) => `${ENDPOINT}/${encodeURIComponent(id)}/e-invoice`;

const CONSUMER = 'buyer_is_consumer';

/** What keeps the invoice from going out as an e-invoice; a consumer simply gets none, which needs no note. */
export function eInvoiceGaps(summary) {
  const gaps = summary?.eInvoiceGaps ?? [];

  return gaps.includes(CONSUMER) ? [] : gaps;
}

export function hasEInvoice(summary) {
  return Array.isArray(summary?.eInvoiceGaps) && summary.eInvoiceGaps.length === 0;
}

const ATTENTION = ['failed'];

/** How the e-invoice went out, in plain words; the access point's error only where it failed. */
export function deliveryNote(summary) {
  const delivery = summary?.eInvoiceDelivery;
  if (!delivery || typeof delivery.status !== 'string') {
    return null;
  }
  const failed = ATTENTION.includes(delivery.status);

  return {
    tone: failed ? 'attention' : 'info',
    key: `e_invoice_delivery.${delivery.status}`,
    parameters: { recipient: delivery.recipient ?? '' },
    technical: failed && delivery.error ? delivery.error : null,
  };
}
