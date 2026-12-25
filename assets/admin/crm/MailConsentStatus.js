import React, { useState } from 'react';
import { translate } from 'sulu-admin-bundle/utils';
import { interfaceLocale } from '../shared/interfaceLocale';
import { sendJson } from '../shared/request';
import { Button } from '../shared/ui';
import styles from './ContactPicker.scss';
import { mailConsentEndpoint } from './people';

const h = React.createElement;
const t = (key, parameters) => translate(`yiggle_hive.crm.mail_consent.${key}`, parameters);

const day = (moment) => new Intl.DateTimeFormat(interfaceLocale(), { dateStyle: 'medium' }).format(new Date(moment));

/** Whether this person may get mailings, with the words they agreed to. Nothing for who was never asked. */
export default function MailConsentStatus({ contactId, consent, editable, onChanged }) {
  const [state, setState] = useState({ busy: false, error: null });
  if (!consent) {
    return null;
  }
  const isWithdrawn = consent.withdrawnAt !== null;
  const withdraw = () => {
    setState({ busy: true, error: null });
    sendJson('DELETE', mailConsentEndpoint(contactId)).then(
      () => {
        setState({ busy: false, error: null });
        onChanged();
      },
      () => setState({ busy: false, error: translate('yiggle_hive.crm.choose.failed') }),
    );
  };

  return h('div', { className: styles.merging },
    h('p', null, isWithdrawn ? t('withdrawn', { date: day(consent.withdrawnAt) }) : t('given', { date: day(consent.givenAt), words: consent.words })),
    editable && !isWithdrawn ? h(Button, { small: true, disabled: state.busy, onClick: withdraw }, t('withdraw')) : null,
    state.error ? h('p', { role: 'alert' }, state.error) : null);
}
