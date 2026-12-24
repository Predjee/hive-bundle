import React, { useEffect, useState } from 'react';
import { DatePicker } from 'sulu-admin-bundle/components';
import { translate } from 'sulu-admin-bundle/utils';
import ConsequenceDialog from '../../shared/ui/ConsequenceDialog';
import { TextArea } from '../../shared/ui/Field';
import MoneyInput from '../../shared/ui/MoneyInput';
import MoneyText from '../../shared/ui/MoneyText';
import SwitchRow from '../../shared/ui/SwitchRow';
import { currencyAffix, formatMoney, minorUnits } from '../../shared/ui/money';
import { loadOfflinePaymentOptions, postOfflinePaymentEntry } from './offlinePaymentRequests';
import { amountLimit, confirmation, DIFFERENCE, entryMode, entryRequest, PAY_BACK, paysInFull } from './paymentEntry';
import { dateOfDay, isoDay, isReceivableDay } from './receivedDay';
import classes from './OfflinePaymentDialog.scss';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.commerce.offline_payment.dialog.${key}`, parameters);

let dialogs = 0;

function ReceivedSoFar({ payments, currency, locale }) {
  if (payments.length === 0) {
    return null;
  }

  return h('div', null,
    h('p', { className: `${classes.status} ${classes.receivedTitle}` }, t('received_so_far')),
    h('ul', { className: classes.received }, payments.map((payment) => h('li', { key: payment.id, className: classes.receivedRow },
      h('span', null, payment.on, ' · ', t(`kind_${payment.kind}`), payment.reason ? ` · ${payment.reason}` : ''),
      h(MoneyText, { amount: payment.kind === 'paid_back' ? -payment.amount : payment.amount, currency, locale })))));
}

/** Loads what the dialog can do; the day starts at today and the amount at what is open. */
function useOptions(endpoint) {
  const [options, setOptions] = useState(null);
  const [loadFailed, setLoadFailed] = useState(false);
  const [day, setDay] = useState('');
  const [amount, setAmount] = useState(undefined);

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

  return { options, loadFailed, day, setDay, amount, setAmount };
}

/** What the entered values mean: the kind of entry, the amount in minor units and whether it can be sent. */
function entry(options, { acceptDifference, day, amount, reason, sendInvoice }) {
  const mode = entryMode(options, acceptDifference);
  const digits = options ? currencyAffix(options.currency, options.locale)?.digits ?? 2 : 2;
  const minor = minorUnits(amount, digits);
  const limit = amountLimit(options, mode);
  const amountTooHigh = mode === PAY_BACK && minor !== null && minor > limit;
  const invoice = options?.consequences?.invoice === true && paysInFull(options, mode, minor);
  const request = options === null ? null : entryRequest(mode, { day, amount: minor, reason, sendInvoice: invoice && sendInvoice });
  const dayValid = options !== null && isReceivableDay(day, options.placedOn, options.today);

  return { mode, minor, limit, amountTooHigh, invoice, request, dayValid, valid: dayValid && request !== null && !amountTooHigh };
}

function AmountField({ name, mode, options, amount, setAmount, reason, setReason, invalid }) {
  if (mode === DIFFERENCE) {
    return h('label', { className: classes.label }, t('reason'),
      h(TextArea, { className: classes.textarea, value: reason, maxLength: 255, placeholder: t('reason_example'), onChange: (event) => setReason(event.target.value) }));
  }

  return h('label', { className: classes.label, htmlFor: `${name}-amount` }, t(mode === PAY_BACK ? 'amount_paid_back' : 'amount_received'),
    h(MoneyInput, { id: `${name}-amount`, value: amount, currency: options.currency, locale: options.locale, invalid, onChange: setAmount }));
}

function EntryFields({ name, options, state, values, set }) {
  const { mode, dayValid, amountTooHigh, invoice, limit, request } = state;

  return h('div', { className: classes.stack },
    h(ReceivedSoFar, { payments: options.payments ?? [], currency: options.currency, locale: options.locale }),
    options.actions?.settleDifference
      ? h(SwitchRow, { id: `${name}-difference`, label: t('accept_difference'), checked: values.acceptDifference, onChange: set.acceptDifference })
      : null,
    h(AmountField, { name, mode, options, amount: values.amount, setAmount: set.amount, reason: values.reason, setReason: set.reason, invalid: request === null || amountTooHigh }),
    h('label', { className: classes.label }, t(mode === PAY_BACK ? 'paid_back_on' : 'received_on'),
      h(DatePicker, { value: values.day === '' ? null : dateOfDay(values.day), valid: dayValid, onChange: (date) => set.day(date ? isoDay(date) : '') })),
    dayValid ? null : h('p', { role: 'alert', className: classes.problem }, t('wrong_day')),
    amountTooHigh
      ? h('p', { role: 'alert', className: classes.problem }, t('too_much'), ' ', h(MoneyText, { amount: limit, currency: options.currency, locale: options.locale }))
      : null,
    invoice ? h(SwitchRow, { id: `${name}-invoice`, label: t('send_invoice'), checked: values.sendInvoice, onChange: set.sendInvoice }) : null);
}

function DialogBody({ loadFailed, options, children }) {
  if (loadFailed) {
    return h('p', { role: 'alert', className: classes.problem }, t('load_error'));
  }

  return options === null ? h('p', { role: 'status', className: classes.status }, t('loading')) : children();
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
  const { options, loadFailed, day, setDay, amount, setAmount } = useOptions(endpoint);
  const [acceptDifference, setAcceptDifference] = useState(false);
  const [reason, setReason] = useState('');
  const [sendInvoice, setSendInvoice] = useState(true);
  const [errorText, setErrorText] = useState(t('error'));
  const values = { acceptDifference, day, amount, reason, sendInvoice };
  const state = entry(options, values);
  const { mode, minor, invoice, request } = state;

  const confirm = () => postOfflinePaymentEntry(endpoint + request.path, request.payload).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || t('error'));
      throw error;
    },
  );
  const shownAmount = mode === DIFFERENCE ? Math.max(options?.open ?? 0, 0) : minor;
  const outcome = confirmation(options, mode, minor, { invoice, sendInvoice });
  const shown = options && shownAmount !== null ? { amount: shownAmount, currency: options.currency, locale: options.locale } : null;
  const set = { acceptDifference: setAcceptDifference, amount: setAmount, reason: setReason, day: setDay, sendInvoice: setSendInvoice };

  return h(ConsequenceDialog, {
    open: true,
    title: t(mode === PAY_BACK ? 'title_pay_back' : 'title'),
    consequences: outcome.consequences.map((key) => t(key)),
    irreversibleText: invoice ? t('irreversible') : null,
    action: outcome.namesAmount ? t(outcome.action, { amount: formatMoney(shown.amount, shown.currency, shown.locale) ?? '' }) : t(outcome.action),
    amount: outcome.namesAmount ? null : shown,
    cancelText: t('cancel'),
    errorText,
    confirmDisabled: !state.valid,
    onConfirm: confirm,
    onCancel: onClose,
  }, h(DialogBody, { loadFailed, options }, () => h(EntryFields, { name, options, state, values, set })));
}
