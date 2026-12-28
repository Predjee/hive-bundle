import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { Card, FullWidth, Note, formatMoney } from '../../shared/ui';
import styles from './SalesReport.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.sales_report.${key}`, parameters);

function Figure({ label, value, hint = null }) {
  return h(Card, { as: 'section' },
    h('h3', { className: styles.label }, label),
    h('p', { className: styles.value }, value),
    hint ? h('p', { className: styles.hint }, hint) : null);
}

function Table({ caption, head, rows, foot = null }) {
  const row = ([first, ...cells], key, cellTag = 'td') => h('tr', { key },
    h('th', { scope: 'row' }, first),
    cells.map((cell, index) => h(cellTag, { key: index }, cell)));

  return h('section', null,
    h('h3', { className: styles.heading }, caption),
    h(Card, { flush: true, className: styles.scroll, role: 'region', tabIndex: 0, 'aria-label': caption }, h('table', { className: styles.table, 'aria-label': caption },
      h('thead', null, h('tr', null, head.map((label) => h('th', { key: label, scope: 'col' }, label)))),
      h('tbody', null, rows.map(({ key, cells }) => row(cells, key))),
      foot ? h('tfoot', null, row(foot, 'total')) : null)));
}

const rateName = (rate) => {
  const scheme = t(`scheme.${rate.scheme}`);

  return h(React.Fragment, null,
    h('strong', null, [rate.place, rate.percentage === null ? null : `${rate.percentage}%`].filter(Boolean).join(' · ') || scheme),
    rate.place ? h('small', null, scheme) : null);
};

export default function CurrencyReport({ sales, locale }) {
  const money = (minor) => formatMoney(minor, sales.currency, locale);
  const takenOff = ['refunded', 'cancelled'].filter((key) => sales[key] > 0).map((key) => t(key, { amount: money(sales[key]) }));
  const amounts = (row) => [money(row.net), money(row.tax), money(row.gross)];

  return h(React.Fragment, null,
    h(Figure, { label: t('net', { currency: sales.currency }), value: money(sales.net), hint: takenOff.length > 0 ? takenOff.join(' · ') : null }),
    h(Figure, { label: t('tax'), value: money(sales.tax) }),
    h(Figure, { label: t('gross'), value: money(sales.gross), hint: t('orders', { count: sales.orders }) }),
    sales.chargedBack ? h(FullWidth, null, h(Note, { tone: 'attention' }, t('charged_back', { count: sales.chargedBack.orders, amount: money(sales.chargedBack.gross) }))) : null,
    h(FullWidth, null, h(Table, {
      caption: t('per_rate'),
      head: [t('column.rate'), t('column.net'), t('column.tax'), t('column.gross')],
      rows: sales.rates.map((rate) => ({ key: rate.key, cells: [rateName(rate), ...amounts(rate)] })),
      foot: [t('total'), ...amounts(sales)],
    })),
    sales.means.length > 0 ? h(FullWidth, null, h(Table, {
      caption: t('per_means'),
      head: [t('column.means'), t('column.received')],
      rows: sales.means.map((means) => ({ key: means.key, cells: [t(`means.${means.key}`), money(means.gross)] })),
      foot: [t('total'), money(sales.gross)],
    })) : null,
    sales.forms.length > 1 ? h(FullWidth, null, h(Table, {
      caption: t('per_form'),
      head: [t('column.form'), t('column.orders'), t('column.sold')],
      rows: sales.forms.map((form) => ({ key: form.id, cells: [form.title, form.orders, money(form.gross)] })),
    })) : null);
}
