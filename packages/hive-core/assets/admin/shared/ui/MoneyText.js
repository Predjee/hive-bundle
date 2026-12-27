import React from 'react';
import classes from './MoneyText.scss';
import { formatMoney } from './money';

const h = React.createElement;


export default function MoneyText({ amount, currency, locale }) {
  return h('span', { className: classes.money }, formatMoney(amount, currency, locale) ?? '');
}
