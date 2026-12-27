import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { ConsequenceDialog } from '../../shared/ui';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.submission.inbox.${key}`, parameters);

/** Asks before several submissions are gone for good. */
export default function InboxBatchDialog({ open, count, onConfirm, onCancel }) {
  return h(ConsequenceDialog, {
    open,
    title: t('batch.delete_title', { count }),
    consequences: [t('batch.delete_consequence', { count })],
    irreversibleText: t('delete.irreversible'),
    action: t('delete.confirm'),
    cancelText: translate('sulu_admin.cancel'),
    errorText: t('delete.error'),
    onConfirm,
    onCancel,
  });
}
