const ENDPOINT = '/admin/api/hive/invoices';

export const documentUrl = (id) => `${ENDPOINT}/${encodeURIComponent(id)}/document`;

export const downloadUrl = (id) => `${ENDPOINT}/${encodeURIComponent(id)}`;

export function loadInvoiceSummary(id) {
  return fetch(`${ENDPOINT}/${encodeURIComponent(id)}/summary`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
  }).then((response) => {
    if (!response.ok) {
      throw new Error(String(response.status));
    }

    return response.json();
  });
}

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
