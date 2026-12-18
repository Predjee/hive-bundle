import assert from 'node:assert/strict';
import { test } from 'node:test';
import { documentUrl, downloadUrl, submissionTarget } from '../../assets/admin/invoicing/view/invoiceViewRequests.js';

test('the submission opens in the form\'s inbox, or not at all without one', () => {
  assert.deepEqual(submissionTarget({ formId: 'f1', submissionId: 's1' }), { id: 'f1', submission: 's1' });
  assert.equal(submissionTarget({ formId: null, submissionId: null }), null);
  assert.equal(submissionTarget(null), null);
});

test('the document and the download use the invoice id, escaped', () => {
  assert.equal(documentUrl('a/b'), '/admin/api/hive/invoices/a%2Fb/document');
  assert.equal(downloadUrl('a1'), '/admin/api/hive/invoices/a1');
});
