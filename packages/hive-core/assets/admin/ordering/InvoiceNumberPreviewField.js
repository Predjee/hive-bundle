import React from 'react';
import { observer } from 'mobx-react';
import { translate } from 'sulu-admin-bundle/utils';
import { nextInvoiceNumber } from './invoiceNumber';
import classes from './InvoiceNumberPreviewField.scss';

const FIELDS = ['invoicePrefix', 'invoiceNumberWithYear', 'invoiceNumberDigits', 'nextInvoice'];

function InvoiceNumberPreviewField({ formInspector }) {
  const value = (path) => formInspector?.getValueByPath(`/${path}`);
  const number = nextInvoiceNumber(Object.fromEntries(FIELDS.map((name) => [name, value(name)])));

  return React.createElement(
    'p',
    { className: classes.preview, 'aria-live': 'polite' },
    number === null
      ? translate('yiggle_hive.commerce.shop_settings.invoices.preview_invalid')
      : [
        translate('yiggle_hive.commerce.shop_settings.invoices.preview'),
        ' ',
        React.createElement('span', { key: 'number', className: classes.number }, number),
      ],
  );
}

export default observer(InvoiceNumberPreviewField);
