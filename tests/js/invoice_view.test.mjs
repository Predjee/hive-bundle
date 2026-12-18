import assert from 'node:assert/strict';
import { test } from 'node:test';
import { documentUrl, downloadUrl, eInvoiceGaps, eInvoiceUrl, hasEInvoice, submissionTarget } from '../../assets/admin/invoicing/view/invoiceViewRequests.js';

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
