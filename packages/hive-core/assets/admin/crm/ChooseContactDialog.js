import React from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { sendForJson } from '../shared/request';
import ContactPicker from './ContactPicker';

const t = (key) => translate(`yiggle_hive.crm.choose.${key}`);

/** Whose submission it is, chosen by an editor. */
export default function ChooseContactDialog({ endpoint, onClose, onDone }) {
  return React.createElement(ContactPicker, {
    title: t('title'),
    confirmText: t('confirm'),
    onClose,
    onChoose: (person) => sendForJson('POST', endpoint, { contactId: person.id }).then((result) => onDone(result?.message ?? null)),
  });
}
