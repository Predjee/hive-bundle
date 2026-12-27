import React from 'react';
import { interfaceLocale } from '../shared/interfaceLocale';
import { amountText, parseAmount } from '../shared/ui/money';

const DIGITS = 2;

/** An amount on a closed block, without its currency: a block knows only its own value. */
export default class MoneyBlockPreviewTransformer {
  transform(value) {
    const amount = amountText(parseAmount(value), interfaceLocale(), DIGITS);

    return amount === '' ? null : React.createElement('p', null, amount);
  }
}
