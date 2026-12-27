import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { sendForJson } from '../shared/request';
import ConsequenceDialog from '../shared/ui/ConsequenceDialog';

const h = React.createElement;

export const words = (dialog) => (key, parameters) => translate(`yiggle_hive.returns.dialog.${dialog}.${key}`, parameters);

/** What the dialogs about a return share: it posts `request()`, and shows the server's words when that is refused. */
export default function ReturnDialog({ title, outcome, action, endpoint, request, onClose, onDone, children }) {
  const failed = translate('yiggle_hive.returns.dialog.failed');
  const [errorText, setErrorText] = useState(failed);
  const confirm = () => sendForJson('POST', endpoint, request()).then(
    (result) => onDone(result?.message ?? null),
    (error) => {
      setErrorText(error.message || failed);
      throw error;
    },
  );

  return h(ConsequenceDialog, {
    open: true,
    title,
    consequences: [outcome],
    action,
    cancelText: translate('yiggle_hive.returns.dialog.cancel'),
    errorText,
    onConfirm: confirm,
    onCancel: onClose,
  }, ...React.Children.toArray(children));
}
