import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { day } from './invoiceListState';
import styles from './InvoiceDetail.scss';

const h = React.createElement;
const t = (key) => translate(`yiggle_hive.commerce.invoices.${key}`);

const FACTS = [
  ['customer', (row) => row.customer],
  ['form', (row) => row.form],
  ['issued_at', (row, locale) => (row.issuedAt ? day(row.issuedAt, locale) : null)],
  ['due_date', (row, locale) => (row.dueDate ? day(row.dueDate, locale) : null)],
  ['amount', (row) => row.amount],
  ['amount_open', (row) => row.amountOpen],
  ['e_invoice.title', (row) => row.eInvoice],
];

/** What the list knows of the invoice, as a short list of facts; a fact the invoice does not have is left out. */
export default function InvoiceFacts({ row }) {
  const locale = document.documentElement.lang || undefined;
  const facts = FACTS.map(([key, value]) => [key, value(row, locale)]).filter(([, value]) => value);

  return h('dl', { className: styles.facts },
    facts.map(([key, value]) => h('div', { key, className: styles.fact },
      h('dt', null, t(key)),
      h('dd', null, value))));
}
