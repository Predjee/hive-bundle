import assert from 'node:assert/strict';
import { test } from 'node:test';
import { invoiceNumber, nextInvoiceNumber } from '../../packages/hive-core/assets/admin/ordering/invoiceNumber.js';

// Same cases as InvoiceNumberFormatTest, so the preview shows what the server stores.
test('the number is the prefix, the year and the padded running number', () => {
  assert.equal(invoiceNumber({ prefix: '', withYear: true, digits: 5 }, 1, 2027), '2027-00001');
  assert.equal(invoiceNumber({ prefix: 'INV-', withYear: false, digits: 4 }, 42, 2027), 'INV-0042');
  assert.equal(invoiceNumber({ prefix: 'F/', withYear: true, digits: '3' }, 7, 2026), 'F/2026-007');
});

test('a format the server refuses has no preview', () => {
  assert.equal(invoiceNumber({ prefix: 'a b', withYear: true, digits: 5 }, 1, 2027), null);
  assert.equal(invoiceNumber({ prefix: 'THIRTEEN-CHAR', withYear: true, digits: 5 }, 1, 2027), null);
  assert.equal(invoiceNumber({ prefix: '', withYear: true, digits: 2 }, 1, 2027), null);
  assert.equal(invoiceNumber({ prefix: '', withYear: true, digits: 9 }, 1, 2027), null);
  assert.equal(invoiceNumber({ prefix: '', withYear: true, digits: 'five' }, 1, 2027), null);
});

test('the next number goes on from the last one, with a count of its own per year', () => {
  const data = { invoicePrefix: 'INV-', invoiceNumberDigits: 4, nextInvoice: { perYear: 29, always: 3 } };

  assert.equal(nextInvoiceNumber({ ...data, invoiceNumberWithYear: true }, 2027), 'INV-2027-0029');
  assert.equal(nextInvoiceNumber({ ...data, invoiceNumberWithYear: false }, 2027), 'INV-0003');
  assert.equal(nextInvoiceNumber({ invoiceNumberDigits: 4, invoiceNumberWithYear: true }, 2027), '2027-0001');
});
