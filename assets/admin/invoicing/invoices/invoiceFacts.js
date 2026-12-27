import { translate } from 'sulu-admin-bundle/utils';
import { dateText } from '../../shared/moments.js';
import { interfaceLocale } from '../../shared/interfaceLocale';

const t = (key) => translate(`yiggle_hive.commerce.invoices.${key}`);

const FACTS = [
  ['customer', (row) => row.customer],
  ['form', (row) => row.form],
  ['issued_at', (row, locale) => (row.issuedAt ? dateText(row.issuedAt, locale) : null)],
  ['due_date', (row, locale) => (row.dueDate ? dateText(row.dueDate, locale) : null)],
  ['amount', (row) => row.amount],
  ['amount_open', (row) => row.amountOpen],
  ['e_invoice.title', (row) => row.eInvoice],
];

/** What the list knows of the invoice as `[label, value]` pairs; a fact the invoice does not have is left out. */
export function invoiceFacts(row) {
  const locale = interfaceLocale();

  return FACTS.map(([key, value]) => [t(key), value(row, locale)]).filter(([, value]) => value);
}
