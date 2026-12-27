// What the payment dialog posts, decided from the order's options and what the editor typed; the server checks it all
// again.

export const RECEIVE = 'receive';
export const DIFFERENCE = 'difference';
export const PAY_BACK = 'pay_back';

const MAX_REASON = 255;

/** Money paid too much is paid back; otherwise money comes in, or what is left is accepted as a difference. */
export function entryMode(options, acceptDifference) {
  if (options?.actions?.payBack === true) {
    return PAY_BACK;
  }

  return acceptDifference && options?.actions?.settleDifference === true ? DIFFERENCE : RECEIVE;
}

/** The most an amount may be: what is open, or what was paid too much. */
export function amountLimit(options, mode) {
  const open = options?.open ?? 0;

  return mode === PAY_BACK ? Math.max(-open, 0) : Math.max(open, 0);
}

/**
 * @returns {{ path: string, payload: object } | null} null while the input cannot be sent
 */
export function entryRequest(mode, { day, amount, reason, sendInvoice }) {
  if (mode === DIFFERENCE) {
    const text = typeof reason === 'string' ? reason.trim() : '';

    return text === '' || text.length > MAX_REASON ? null : { path: '/difference', payload: { settledOn: day, reason: text } };
  }
  if (!Number.isSafeInteger(amount) || amount <= 0) {
    return null;
  }

  return mode === PAY_BACK
    ? { path: '/pay-back', payload: { paidBackOn: day, amount } }
    : { path: '', payload: { receivedOn: day, amount, sendInvoice } };
}

/** Whether the amount pays all that is open, so the order becomes paid. */
export function paysInFull(options, mode, amount) {
  return mode === DIFFERENCE || (mode === RECEIVE && Number.isSafeInteger(amount) && amount >= (options?.open ?? 0));
}

/**
 * Translation keys of what happens and of the button. Part of the open amount is booked, so its button names that
 * amount (`namesAmount`); the full amount marks the order paid.
 */
export function confirmation(options, mode, amount, { invoice, sendInvoice }) {
  if (mode === PAY_BACK) {
    return { consequences: ['paid_back', 'undo_possible'], action: 'confirm_pay_back', namesAmount: false };
  }
  if (mode === DIFFERENCE) {
    return { consequences: ['difference', 'paid', 'undo_possible'], action: 'confirm_difference', namesAmount: false };
  }
  if (options !== null && !paysInFull(options, mode, amount)) {
    const named = Number.isSafeInteger(amount) && amount > 0;

    return { consequences: ['part_paid', 'undo_possible'], action: named ? 'confirm_part' : 'confirm', namesAmount: named };
  }
  const consequences = invoice ? ['paid', 'invoice', ...(sendInvoice ? ['invoice_mail'] : [])] : ['paid', 'undo_possible'];

  return { consequences, action: 'confirm', namesAmount: false };
}
