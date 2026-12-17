import React, { useEffect, useState } from 'react';
import { DatePicker } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import ConsequenceDialog from '../../shared/ui/ConsequenceDialog';
import { TextArea } from '../../shared/ui/Field';
import MoneyInput from '../../shared/ui/MoneyInput';
import MoneyText from '../../shared/ui/MoneyText';
import SwitchRow from '../../shared/ui/SwitchRow';
import { currencyAffix, minorUnits } from '../../shared/ui/money';
import { color, fontSize, space } from '../../shared/ui/tokens';
import { loadOfflinePaymentOptions, postOfflinePaymentEntry } from './offlinePaymentRequests';
import { amountLimit, DIFFERENCE, entryMode, entryRequest, PAY_BACK, paysInFull } from './paymentEntry';
import { dateOfDay, isoDay, isReceivableDay } from './receivedDay';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.offline_payment.dialog.${key}`, parameters);

const styles = {
  stack: { display: 'grid', gap: space.l },
  label: { display: 'grid', gap: space.xs, fontSize: fontSize.body, fontWeight: 600 },
  status: { margin: 0, color: color.muted, fontSize: fontSize.body },
  problem: { margin: 0, color: color.bad, fontSize: fontSize.body },
  received: { margin: 0, padding: 0, listStyle: 'none', display: 'grid', gap: space.xs, fontSize: fontSize.body },
  receivedRow: { display: 'flex', justifyContent: 'space-between', gap: space.m },
  textarea: { font: 'inherit', fontWeight: 400, minHeight: 64, resize: 'vertical' },
};

let dialogs = 0;

function ReceivedSoFar({ payments, currency, locale }) {
  if (payments.length === 0) {
    return null;
  }

  return h('div', null,
    h('p', { style: { ...styles.status, marginBottom: space.xs } }, t('received_so_far')),
    h('ul', { style: styles.received }, payments.map((payment) => h('li', { key: payment.id, style: styles.receivedRow },
      h('span', null, payment.on, ' · ', t(`kind_${payment.kind}`), payment.reason ? ` · ${payment.reason}` : ''),
      h(MoneyText, { amount: payment.kind === 'paid_back' ? -payment.amount : payment.amount, currency, locale })))));
}

/**
 * Money received by hand, a remainder accepted as a difference, or money paid too much given back. The server decides
 * which applies and checks every value again.
 */
export default function OfflinePaymentDialog({ endpoint, onClose, onDone }) {
  const [name] = useState(() => {
    dialogs += 1;
    return `hive-offline-payment-${dialogs}`;
  });
  const [options, setOptions] = useState(null);
  const [loadFailed, setLoadFailed] = useState(false);
  const [day, setDay] = useState('');
  const [amount, setAmount] = useState(undefined);
  const [acceptDifference, setAcceptDifference] = useState(false);
  const [reason, setReason] = useState('');
  const [sendInvoice, setSendInvoice] = useState(true);
  const [errorText, setErrorText] = useState(t('error'));

  useEffect(() => {
    let current = true;
    loadOfflinePaymentOptions(endpoint).then(
      (data) => {
        if (!current) {
          return;
        }
        const digits = currencyAffix(data.currency, data.locale)?.digits ?? 2;
        setOptions(data);
        setDay(data.today);
        setAmount(amountLimit(data, entryMode(data, false)) / 10 ** digits);
      },
      () => current && setLoadFailed(true),
    );

    return () => {
      current = false;
    };
  }, [endpoint]);

  const mode = entryMode(options, acceptDifference);
  const digits = options ? currencyAffix(options.currency, options.locale)?.digits ?? 2 : 2;
  const minor = minorUnits(amount, digits);
  const limit = amountLimit(options, mode);
  const amountTooHigh = mode === PAY_BACK && minor !== null && minor > limit;
  const invoice = options?.consequences?.invoice === true && paysInFull(options, mode, minor);
  const request = options === null ? null : entryRequest(mode, { day, amount: minor, reason, sendInvoice: invoice && sendInvoice });
  const dayValid = options !== null && isReceivableDay(day, options.placedOn, options.today);
  const valid = dayValid && request !== null && !amountTooHigh;
  const money = (value) => h(MoneyText, { amount: value, currency: options.currency, locale: options.locale });

  const confirm = () => postOfflinePaymentEntry(endpoint + request.path, request.payload).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('error'));
      throw error;
    },
  );

  let body;
  if (loadFailed) {
    body = h('p', { role: 'alert', style: styles.problem }, t('load_error'));
  } else if (options === null) {
    body = h('p', { role: 'status', style: styles.status }, t('loading'));
  } else {
    body = h('div', { style: styles.stack },
      h(ReceivedSoFar, { payments: options.payments ?? [], currency: options.currency, locale: options.locale }),
      options.actions?.settleDifference
        ? h(SwitchRow, { id: `${name}-difference`, label: t('accept_difference'), checked: acceptDifference, onChange: setAcceptDifference })
        : null,
      mode === DIFFERENCE
        ? h('label', { style: styles.label }, t('reason'),
          h(TextArea, {
            style: styles.textarea,
            value: reason,
            maxLength: 255,
            placeholder: t('reason_example'),
            onChange: (event) => setReason(event.target.value),
          }))
        : h('label', { style: styles.label, htmlFor: `${name}-amount` }, t(mode === PAY_BACK ? 'amount_paid_back' : 'amount_received'),
          h(MoneyInput, {
            id: `${name}-amount`,
            value: amount,
            currency: options.currency,
            locale: options.locale,
            invalid: request === null || amountTooHigh,
            onChange: setAmount,
          })),
      h('label', { style: styles.label }, t(mode === PAY_BACK ? 'paid_back_on' : 'received_on'),
        h(DatePicker, {
          value: day === '' ? null : dateOfDay(day),
          valid: dayValid,
          onChange: (date) => setDay(date ? isoDay(date) : ''),
        })),
      dayValid ? null : h('p', { role: 'alert', style: styles.problem }, t('wrong_day')),
      amountTooHigh ? h('p', { role: 'alert', style: styles.problem }, t('too_much'), ' ', money(limit)) : null,
      invoice
        ? h(SwitchRow, { id: `${name}-invoice`, label: t('send_invoice'), checked: sendInvoice, onChange: setSendInvoice })
        : null,
    );
  }

  let consequences;
  if (mode === PAY_BACK) {
    consequences = [t('paid_back'), t('undo_possible')];
  } else if (mode === DIFFERENCE) {
    consequences = [t('difference'), t('paid'), t('undo_possible')];
  } else if (options !== null && !paysInFull(options, mode, minor)) {
    consequences = [t('part_paid'), t('undo_possible')];
  } else {
    consequences = [
      t('paid'),
      ...(invoice ? [t('invoice')] : []),
      ...(invoice && sendInvoice ? [t('invoice_mail')] : []),
      ...(invoice ? [] : [t('undo_possible')]),
    ];
  }

  const shownAmount = mode === DIFFERENCE ? Math.max(options?.open ?? 0, 0) : minor;

  return h(ConsequenceDialog, {
    open: true,
    title: t(mode === PAY_BACK ? 'title_pay_back' : 'title'),
    consequences,
    irreversibleText: invoice ? t('irreversible') : null,
    action: t(mode === PAY_BACK ? 'confirm_pay_back' : mode === DIFFERENCE ? 'confirm_difference' : 'confirm'),
    amount: options && shownAmount !== null ? { amount: shownAmount, currency: options.currency, locale: options.locale } : null,
    cancelText: t('cancel'),
    errorText,
    confirmDisabled: !valid,
    onConfirm: confirm,
    onCancel: onClose,
  }, body);
}
