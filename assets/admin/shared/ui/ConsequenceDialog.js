import React, { useEffect, useRef, useState } from 'react';
import Button from './Button';
import styles from './ConsequenceDialog.scss';
import { confirmLabel, createConfirmation, Phase } from './consequenceDialogState';
import DialogFrame from './DialogFrame';
import { formatMoney } from './money';

const h = React.createElement;

let instances = 0;

/**
 * `onConfirm` returns a promise; while it runs both buttons are disabled and Escape does nothing, so the action can
 * never start twice. The caller closes the dialog on success. `children` are choices above the consequences;
 * `confirmDisabled` holds the confirm button back until they make sense.
 */
export default function ConsequenceDialog({
  open,
  title,
  consequences,
  irreversibleText,
  action,
  amount,
  cancelText,
  errorText,
  onConfirm,
  onCancel,
  children = null,
  confirmDisabled = false,
}) {
  const [phase, setPhase] = useState(Phase.IDLE);
  const [ids] = useState(() => {
    instances += 1;
    return { title: `hive-consequence-title-${instances}`, body: `hive-consequence-body-${instances}` };
  });
  const dialogRef = useRef(null);
  const cancelRef = useRef(null);
  const confirmRef = useRef(null);
  const onConfirmRef = useRef(onConfirm);
  onConfirmRef.current = onConfirm;
  const confirmation = useRef(null);
  if (confirmation.current === null) {
    confirmation.current = createConfirmation(() => onConfirmRef.current(), setPhase);
  }

  useEffect(() => {
    if (!open) {
      return undefined;
    }
    confirmation.current = createConfirmation(() => onConfirmRef.current(), setPhase);
    setPhase(Phase.IDLE);

    return undefined;
  }, [open]);

  useEffect(() => {
    if (phase === Phase.SUBMITTING) {
      dialogRef.current?.focus();
    } else if (phase === Phase.FAILED) {
      confirmRef.current?.focus();
    }
  }, [phase]);

  if (!open) {
    return null;
  }

  const submitting = phase === Phase.SUBMITTING;
  const canConfirm = !confirmDisabled && (phase === Phase.IDLE || phase === Phase.FAILED);
  const cancel = () => {
    if (confirmation.current.canCancel()) {
      onCancel();
    }
  };

  const formattedAmount = amount ? formatMoney(amount.amount, amount.currency, amount.locale) : null;

  return h(
    DialogFrame,
    {
      dialogRef,
      labelledBy: ids.title,
      describedBy: ids.body,
      busy: submitting,
      initialFocus: () => cancelRef.current,
      onEscape: cancel,
    },
    h('h2', { id: ids.title, className: styles.title }, title),
    children ? h('fieldset', { disabled: submitting, className: styles.choices }, children) : null,
    h(
      'div',
      { id: ids.body },
      h('ul', { className: styles.consequences }, ...consequences.map((sentence, index) => h('li', { key: index }, sentence))),
      irreversibleText ? h('p', { className: styles.notice }, irreversibleText) : null,
    ),
    phase === Phase.FAILED ? h('p', { role: 'alert', className: styles.error }, errorText) : null,
    h(
      'div',
      { className: styles.actions },
      h(Button, { ref: cancelRef, variant: 'secondary', disabled: submitting, onClick: cancel }, cancelText),
      h(
        Button,
        {
          ref: confirmRef,
          variant: 'primary',
          disabled: !canConfirm,
          loading: submitting,
          onClick: () => confirmation.current.confirm(),
        },
        confirmLabel(action, formattedAmount),
      ),
    ),
  );
}
