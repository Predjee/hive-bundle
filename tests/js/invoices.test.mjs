import assert from 'node:assert/strict';
import { test } from 'node:test';
import { deliveryNote, documentUrl, downloadUrl, eInvoiceGaps, eInvoiceUrl, hasEInvoice, submissionTarget } from '../../packages/hive-core/assets/admin/invoicing/invoices/invoiceRequests.js';
import {
  NO_FILTERS, filterParameters, filterTokens, isFiltering, rowBadge, rowSummary, toggleForm, withPeriod, withinForms, withoutToken,
} from '../../packages/hive-core/assets/admin/invoicing/invoices/invoiceListState.js';

test('the submission opens in the form\'s inbox, or not at all without one', () => {
  assert.deepEqual(submissionTarget({ formId: 'f1', submissionId: 's1' }), { id: 'f1', submission: 's1' });
  assert.equal(submissionTarget({ formId: null, submissionId: null }), null);
  assert.equal(submissionTarget(null), null);
});

test('the document and the download use the invoice id, escaped', () => {
  assert.equal(documentUrl('a/b'), '/admin/api/hive/invoices/a%2Fb/document');
  assert.equal(downloadUrl('a1'), '/admin/api/hive/invoices/a1');
});

test('an e-invoice is offered only without gaps, and a consumer needs no note about it', () => {
  assert.equal(eInvoiceUrl('a1'), '/admin/api/hive/invoices/a1/e-invoice');
  assert.equal(hasEInvoice({ eInvoiceGaps: [] }), true);
  assert.equal(hasEInvoice({ eInvoiceGaps: ['buyer_reference_missing'] }), false);
  assert.equal(hasEInvoice(null), false);
  assert.deepEqual(eInvoiceGaps({ eInvoiceGaps: ['buyer_reference_missing'] }), ['buyer_reference_missing']);
  assert.deepEqual(eInvoiceGaps({ eInvoiceGaps: ['buyer_is_consumer', 'buyer_address_incomplete'] }), []);
});

test('a delivery reads as a plain sentence, with the access point\'s error only when it failed', () => {
  assert.equal(deliveryNote({ eInvoiceDelivery: null }), null);
  assert.deepEqual(deliveryNote({ eInvoiceDelivery: { status: 'delivered', recipient: '0106:30123456', error: null } }), {
    tone: 'info', key: 'e_invoice_delivery.delivered', parameters: { recipient: '0106:30123456' }, technical: null,
  });
  const failed = deliveryNote({ eInvoiceDelivery: { status: 'failed', recipient: null, error: 'Recommand refused the request (400)' } });
  assert.equal(failed.tone, 'attention');
  assert.equal(failed.technical, 'Recommand refused the request (400)');
});

const FORMS = [{ id: 'f1', title: 'Spring run' }, { id: 'f2', title: 'Summer run' }];
const tr = (key, parameters) => (parameters ? `${key} ${JSON.stringify(parameters)}` : key);

test('no filters send nothing and show no token', () => {
  assert.equal(isFiltering(NO_FILTERS), false);
  assert.deepEqual(filterParameters(NO_FILTERS), []);
  assert.deepEqual(filterTokens(NO_FILTERS, { forms: FORMS, t: tr, locale: 'en' }), []);
});

test('forms and a period go into the request as the invoice list reads them', () => {
  const filters = withPeriod(toggleForm(toggleForm(NO_FILTERS, 'f1'), 'f2'), '2026-03-01', '');

  assert.deepEqual(filterParameters(filters), [['filter[form][]', 'f1'], ['filter[form][]', 'f2'], ['filter[issuedAt][from]', '2026-03-01']]);
  assert.deepEqual(toggleForm(filters, 'f1').forms, ['f2']);
});

test('each filter is one token, and removing it clears only that filter', () => {
  const filters = withPeriod(toggleForm(NO_FILTERS, 'f2'), '2026-03-01', '2026-03-07');
  const tokens = filterTokens(filters, { forms: FORMS, t: tr, locale: 'en' });

  assert.deepEqual(tokens.map((token) => token.id), ['form', 'period']);
  assert.equal(tokens[0].label, 'filter.form_token {"forms":"Summer run"}');
  assert.deepEqual(withoutToken(filters, 'form'), { ...filters, forms: [] });
  assert.deepEqual(withoutToken(filters, 'period'), { ...filters, from: '', to: '' });
});

test('a form without invoices left is no filter', () => {
  assert.deepEqual(withinForms(toggleForm(NO_FILTERS, 'gone'), FORMS).forms, []);
});

test('a credit note reads as one; an invoice shows where it stands', () => {
  assert.deepEqual(rowBadge({ kindKey: 'credit_note', statusKey: null }), { kind: 'credit_note' });
  assert.deepEqual(rowBadge({ kindKey: 'invoice', statusKey: 'overdue' }), { kind: 'status', status: 'overdue' });
  assert.equal(rowBadge({ kindKey: 'invoice', statusKey: null }), null);
  assert.equal(rowSummary({ customer: 'Anna', form: 'Spring run' }), 'Anna · Spring run');
  assert.equal(rowSummary({ customer: null, form: '' }), null);
});
