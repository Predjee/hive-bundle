import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { sendForJson } from '../shared/request';
import ConsequenceDialog from '../shared/ui/ConsequenceDialog';
import { personalDataEndpoint } from './people';

const t = (key) => translate(`yiggle_hive.crm.personal_data.${key}`);

/** Somebody asked to be forgotten. `onDone(message)` runs once nothing is left. */
export default function EraseContactDialog({ contactId, onClose, onDone }) {
  const [errorText, setErrorText] = useState(t('failed'));

  return React.createElement(ConsequenceDialog, {
    open: true,
    title: t('title'),
    consequences: [t('gone'), t('law'), t('forever')],
    action: t('confirm'),
    cancelText: translate('yiggle_hive.crm.choose.cancel'),
    errorText,
    onConfirm: () => sendForJson('DELETE', personalDataEndpoint(contactId)).then(
      (result) => onDone(result?.message ?? null),
      (error) => {
        setErrorText(error.message || t('failed'));
        throw error;
      },
    ),
    onCancel: onClose,
  });
}
