import React, { useState } from 'react';
import Button from './Button';
import styles from './Dialog.scss';
import DialogFrame, { focusableIn } from './DialogFrame';

const h = React.createElement;

let instances = 0;

/**
 * On open the first control in the content takes focus, else the cancel button, so Enter never confirms by accident. A
 * dialog with a form (`describedByContent` false) is not described by its content, so screen readers do not read every
 * control on open.
 */
export default function Dialog({
  open,
  title,
  size = 'small',
  cancelText,
  confirmText,
  confirmDisabled = false,
  confirmLoading = false,
  onCancel,
  onConfirm,
  describedByContent = true,
  children,
}) {
  const [ids] = useState(() => {
    instances += 1;

    return { title: `yh-dialog-title-${instances}`, body: `yh-dialog-body-${instances}`, cancel: `yh-dialog-cancel-${instances}` };
  });

  if (!open) {
    return null;
  }

  const initialFocus = (frame) => {
    const body = frame.querySelector(`#${ids.body}`);

    return (body ? focusableIn(body)[0] : null) ?? frame.querySelector(`#${ids.cancel}`);
  };

  return h(DialogFrame, {
    labelledBy: ids.title,
    describedBy: describedByContent ? ids.body : undefined,
    busy: confirmLoading,
    size,
    initialFocus,
    onEscape: () => !confirmLoading && onCancel(),
  },
  h('h2', { id: ids.title, className: styles.title }, title),
  h('div', { id: ids.body, className: styles.body }, children),
  h('div', { className: styles.actions },
    h(Button, { id: ids.cancel, variant: 'secondary', disabled: confirmLoading, onClick: onCancel }, cancelText),
    confirmText
      ? h(Button, { variant: 'primary', disabled: confirmDisabled || confirmLoading, loading: confirmLoading, onClick: onConfirm }, confirmText)
      : null));
}
