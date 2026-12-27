import React from 'react';
import { ConsequenceDialog } from '../shared/ui';
import { interfaceDate } from '../shared/interfaceLocale';
import { categoryLabel, t } from './taxRateText';

/** `removing` is the `{category, rate}` waiting for confirmation, or null. */
export default function RemoveRateDialog({ removing, onConfirm, onCancel }) {
  return React.createElement(ConsequenceDialog, {
    open: removing !== null,
    title: t('remove_title'),
    consequences: removing === null ? [] : [
      t('remove_consequence', { category: categoryLabel(removing.category), rate: removing.rate.rate, date: interfaceDate(removing.rate.since) }),
      t('remove_alert'),
    ],
    action: t('remove'),
    cancelText: t('cancel'),
    errorText: t('remove_error'),
    onConfirm,
    onCancel,
  });
}
